<?php
declare(strict_types=1);

class SharedRouteService
{
    public static function expireStaleSeatHolds(): void
    {
        db()->exec('UPDATE seat_inventory SET status = "available", held_by_user_id = NULL, hold_expires_at = NULL WHERE status = "held" AND hold_expires_at < NOW()');
    }

    /**
     * Atomically hold & book selected seats for a shared-route trip.
     */
    public static function reserveSeats(int $tripId, int $userId, array $seatNumbers, int $boardingStopId, int $dropoffStopId, string $passengerName, string $passengerPhone, ?string $passengerNic = null): array
    {
        $pdo = db();
        $seatNumbers = array_values(array_unique(array_filter(array_map('trim', $seatNumbers))));
        if (empty($seatNumbers)) {
            throw new RuntimeException('Please select at least one seat.');
        }

        $pdo->beginTransaction();
        try {
            self::expireStaleSeatHolds();

            $ts = $pdo->prepare('SELECT * FROM route_trips WHERE id = ? AND status IN ("approved","boarding") FOR UPDATE');
            $ts->execute([$tripId]);
            $trip = $ts->fetch();
            if (!$trip) {
                throw new RuntimeException('Shared route trip is unavailable.');
            }

            $placeholders = implode(',', array_fill(0, count($seatNumbers), '?'));
            $ss = $pdo->prepare("SELECT * FROM seat_inventory WHERE route_trip_id = ? AND seat_number IN ($placeholders) FOR UPDATE");
            $ss->execute(array_merge([$tripId], $seatNumbers));
            $seats = $ss->fetchAll();

            if (count($seats) !== count($seatNumbers)) {
                throw new RuntimeException('One or more selected seats do not exist on this trip.');
            }
            foreach ($seats as $seat) {
                $isOwnHold = ($seat['status'] === 'held' && (int)$seat['held_by_user_id'] === $userId);
                if ($seat['status'] !== 'available' && !$isOwnHold) {
                    throw new RuntimeException('Seat ' . $seat['seat_number'] . ' was just taken by another passenger. Please choose another seat.');
                }
            }

            $count = count($seats);
            $supplierTotal = round((float)$trip['supplier_seat_fare'] * $count, 2);
            $platformFeeTotal = round((float)$trip['platform_service_fee'] * $count, 2);
            $grandTotal = round($supplierTotal + $platformFeeTotal, 2);
            $bookingRef = generate_ref('TL-SR');

            $ins = $pdo->prepare(
                'INSERT INTO passenger_bookings (booking_ref, route_trip_id, customer_user_id, boarding_stop_id, dropoff_stop_id, seat_count, seat_numbers_csv, passenger_name, passenger_phone, passenger_nic, supplier_fare_total, platform_fee_total, total_paid, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending_payment")'
            );
            $ins->execute([
                $bookingRef, $tripId, $userId, $boardingStopId, $dropoffStopId, $count,
                implode(',', $seatNumbers), trim($passengerName), trim($passengerPhone), $passengerNic,
                $supplierTotal, $platformFeeTotal, $grandTotal
            ]);
            $pbId = (int)$pdo->lastInsertId();

            // Hold seats for 15 minutes until payment verification
            $upd = $pdo->prepare("UPDATE seat_inventory SET status = 'held', held_by_user_id = ?, hold_expires_at = DATE_ADD(NOW(), INTERVAL 15 MINUTE), passenger_booking_id = ? WHERE route_trip_id = ? AND seat_number IN ($placeholders)");
            $upd->execute(array_merge([$userId, $pbId, $tripId], $seatNumbers));

            $pdo->commit();
            return ['passenger_booking_id' => $pbId, 'booking_ref' => $bookingRef, 'total_amount' => $grandTotal];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function confirmPaymentInTx(PDO $pdo, int $pbId, int $intentId, int $userId, float $amount): void
    {
        $ps = $pdo->prepare('SELECT * FROM passenger_bookings WHERE id = ? FOR UPDATE');
        $ps->execute([$pbId]);
        $pb = $ps->fetch();
        if (!$pb) {
            throw new RuntimeException('Passenger booking not found.');
        }

        $pdo->prepare('UPDATE passenger_bookings SET status = "confirmed" WHERE id = ?')->execute([$pbId]);
        $pdo->prepare('UPDATE seat_inventory SET status = "booked", hold_expires_at = NULL WHERE passenger_booking_id = ?')->execute([$pbId]);

        // Generate per-seat or booking QR ticket
        $seats = explode(',', $pb['seat_numbers_csv']);
        foreach ($seats as $seatNo) {
            $seatNo = trim($seatNo);
            $tktCode = 'TKT-' . substr($pb['booking_ref'], -6) . '-' . $seatNo . '-' . strtoupper(bin2hex(random_bytes(2)));
            $qrPayload = 'TLQR|' . $tktCode . '|TRIP:' . $pb['route_trip_id'] . '|SEAT:' . $seatNo . '|HASH:' . substr(hash_hmac('sha256', $tktCode, APP_SECRET_KEY), 0, 10);
            $pdo->prepare('INSERT INTO tickets (passenger_booking_id, ticket_code, qr_payload, boarding_status) VALUES (?, ?, ?, "valid")')
                ->execute([$pbId, $tktCode, $qrPayload]);
        }

        // Invoice & Receipt
        $invNo = generate_ref('INV');
        $pdo->prepare('INSERT INTO invoices (invoice_no, user_id, source_type, source_id, subtotal, total_amount, paid_amount, status) VALUES (?, ?, "passenger_booking", ?, ?, ?, ?, "paid")')
            ->execute([$invNo, $userId, $pbId, $amount, $amount, $amount]);
        $invId = (int)$pdo->lastInsertId();

        $recNo = generate_ref('REC');
        $pdo->prepare('INSERT INTO receipts (receipt_no, payment_intent_id, invoice_id, user_id, amount) VALUES (?, ?, ?, ?, ?)')
            ->execute([$recNo, $intentId, $invId, $userId, $amount]);

        // Ledger: Cash Debit = Supplier Payable + Platform Fee Revenue
        $grp = generate_uuid();
        FinanceService::postLedger($pdo, $grp, 1, 'debit', $amount, 'passenger_booking', $pbId, 'Shared route ticket ' . $pb['booking_ref']);
        FinanceService::postLedger($pdo, $grp, 3, 'credit', (float)$pb['supplier_fare_total'], 'passenger_booking', $pbId, 'Supplier fare payable ' . $pb['booking_ref']);
        FinanceService::postLedger($pdo, $grp, 5, 'credit', (float)$pb['platform_fee_total'], 'passenger_booking', $pbId, 'Platform service fee ' . $pb['booking_ref']);

        NotificationService::send($userId, 'qr_ticket_issued', 'QR Ticket Ready: ' . $pb['booking_ref'], 'Seats ' . $pb['seat_numbers_csv'] . ' confirmed. View your QR boarding pass in Shared Route Tickets.', 'customer/tickets/', ['in_app', 'email']);
    }

    /**
     * Driver scans/verifies a QR ticket code and prevents duplicate boarding.
     */
    public static function verifyAndBoardTicket(string $ticketOrPayload, int $tripId, int $driverUserId): array
    {
        $pdo = db();
        $code = trim($ticketOrPayload);
        if (str_starts_with($code, 'TLQR|')) {
            $parts = explode('|', $code);
            $code = $parts[1] ?? $code;
        }

        $pdo->beginTransaction();
        try {
            $ts = $pdo->prepare(
                'SELECT t.*, pb.route_trip_id, pb.passenger_name, pb.seat_numbers_csv, pb.booking_ref
                 FROM tickets t
                 INNER JOIN passenger_bookings pb ON pb.id = t.passenger_booking_id
                 WHERE (t.ticket_code = ? OR t.qr_payload = ?) FOR UPDATE'
            );
            $ts->execute([$code, $ticketOrPayload]);
            $ticket = $ts->fetch();
            if (!$ticket) {
                throw new RuntimeException('Ticket not found.');
            }
            if ((int)$ticket['route_trip_id'] !== $tripId) {
                throw new RuntimeException('Ticket belongs to a different trip.');
            }
            if ($ticket['boarding_status'] === 'boarded') {
                $pdo->prepare('INSERT INTO boarding_events (ticket_id, route_trip_id, driver_user_id, event_type) VALUES (?, ?, ?, "duplicate_blocked")')
                    ->execute([$ticket['id'], $tripId, $driverUserId]);
                $pdo->commit();
                return ['ok' => false, 'duplicate' => true, 'message' => 'DUPLICATE BLOCKED: Ticket ' . $ticket['ticket_code'] . ' was already boarded at ' . format_dt($ticket['boarded_at'])];
            }
            if ($ticket['boarding_status'] !== 'valid') {
                throw new RuntimeException('Ticket status is ' . $ticket['boarding_status'] . ' and cannot board.');
            }

            $pdo->prepare('UPDATE tickets SET boarding_status = "boarded", boarded_at = NOW() WHERE id = ?')->execute([$ticket['id']]);
            $pdo->prepare('UPDATE passenger_bookings SET status = "boarded" WHERE id = ?')->execute([$ticket['passenger_booking_id']]);
            $pdo->prepare('INSERT INTO boarding_events (ticket_id, route_trip_id, driver_user_id, event_type) VALUES (?, ?, ?, "boarded")')
                ->execute([$ticket['id'], $tripId, $driverUserId]);

            $pdo->commit();
            return ['ok' => true, 'duplicate' => false, 'message' => 'Boarded: ' . $ticket['passenger_name'] . ' (' . $ticket['ticket_code'] . ')'];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Generate all seat rows for a newly approved/created shared route trip.
     */
    public static function generateSeatsForTrip(int $tripId, int $capacity, string $layoutType): void
    {
        $pdo = db();
        $cols = match ($layoutType) {
            '2x1' => 3,
            'van_3x4' => 3,
            'sedan_1x3' => 3,
            default => 4,
        };
        $ins = $pdo->prepare('INSERT INTO seat_inventory (route_trip_id, seat_number, row_no, col_no, seat_type, status) VALUES (?, ?, ?, ?, ?, "available")');
        $created = 0;
        $row = 1;
        while ($created < $capacity) {
            for ($c = 1; $c <= $cols && $created < $capacity; $c++) {
                $letter = chr(64 + $c);
                $seatNo = $row . $letter;
                $seatType = ($c === 1 || $c === $cols) ? 'window' : 'aisle';
                $ins->execute([$tripId, $seatNo, $row, $c, $seatType]);
                $created++;
            }
            $row++;
        }
    }
}
