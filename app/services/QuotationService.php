<?php
declare(strict_types=1);

class QuotationService
{
    public static function submitInquiry(int $userId, array $input): array
    {
        $pdo = db();
        $ref = generate_ref('TL-INQ');
        $stmt = $pdo->prepare(
            'INSERT INTO inquiries (inquiry_ref, customer_user_id, category_id, preferred_vehicle_id, service_type, pickup_location, dropoff_location, start_datetime, end_datetime, estimated_km, passenger_count, special_requirements, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "submitted")'
        );
        $stmt->execute([
            $ref,
            $userId,
            (int)$input['category_id'],
            !empty($input['preferred_vehicle_id']) ? (int)$input['preferred_vehicle_id'] : null,
            $input['service_type'] ?? 'with_driver',
            trim((string)$input['pickup_location']),
            trim((string)$input['dropoff_location']),
            $input['start_datetime'],
            $input['end_datetime'],
            max(10, (int)($input['estimated_km'] ?? 150)),
            max(1, (int)($input['passenger_count'] ?? 4)),
            trim((string)($input['special_requirements'] ?? '')),
        ]);
        $id = (int)$pdo->lastInsertId();
        NotificationService::send($userId, 'inquiry_submitted', 'Inquiry ' . $ref . ' Received', 'Our operations team is preparing your tailored quotation.', 'customer/quotations/');
        audit_log('inquiry.submitted', 'inquiry', $id, ['ref' => $ref]);
        return ['id' => $id, 'inquiry_ref' => $ref];
    }

    public static function createQuoteVersion(int $inquiryId, int $staffUserId, array $data): array
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $inqStmt = $pdo->prepare('SELECT * FROM inquiries WHERE id = ? FOR UPDATE');
            $inqStmt->execute([$inquiryId]);
            $inq = $inqStmt->fetch();
            if (!$inq) {
                throw new RuntimeException('Inquiry not found.');
            }

            // Supersede prior quote versions so old links cannot be paid
            $pdo->prepare('UPDATE quote_versions SET is_current = 0, status = IF(status="sent","superseded",status) WHERE inquiry_id = ?')->execute([$inquiryId]);
            $verStmt = $pdo->prepare('SELECT COALESCE(MAX(version_no), 0) + 1 FROM quote_versions WHERE inquiry_id = ?');
            $verStmt->execute([$inquiryId]);
            $versionNo = (int)$verStmt->fetchColumn();

            $baseCost = (float)$data['base_cost'];
            $fuelCost = (float)($data['fuel_cost'] ?? 0);
            $driverAllow = (float)($data['driver_allowance'] ?? 0);
            $extraCharges = (float)($data['additional_charges'] ?? 0);
            $discount = (float)($data['discount_amount'] ?? 0);
            $tax = (float)($data['tax_amount'] ?? 0);
            $total = max(0, round($baseCost + $fuelCost + $driverAllow + $extraCharges - $discount + $tax, 2));
            $deposit = (float)($data['deposit_required'] ?? round($total * 0.30, 2));
            $quoteRef = 'TL-QT-' . date('ymd') . '-' . $inquiryId . '-V' . $versionNo;

            $ins = $pdo->prepare(
                'INSERT INTO quote_versions (inquiry_id, version_no, quote_ref, base_cost, fuel_cost, driver_allowance, additional_charges, discount_amount, tax_amount, total_amount, deposit_required, notes, valid_until, is_current, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, "sent", ?)'
            );
            $ins->execute([
                $inquiryId, $versionNo, $quoteRef, $baseCost, $fuelCost, $driverAllow, $extraCharges,
                $discount, $tax, $total, $deposit, trim((string)($data['notes'] ?? '')),
                $data['valid_until'], $staffUserId
            ]);
            $quoteId = (int)$pdo->lastInsertId();

            $pdo->prepare('UPDATE inquiries SET status = "quoted", assigned_staff_id = ? WHERE id = ?')->execute([$staffUserId, $inquiryId]);
            $pdo->commit();

            NotificationService::send((int)$inq['customer_user_id'], 'quotation_created', 'Quotation ' . $quoteRef . ' Ready', 'Total quoted amount: ' . format_lkr($total) . '. Valid until ' . format_dt($data['valid_until']), 'customer/quotations/', ['in_app', 'email']);
            return ['quote_id' => $quoteId, 'quote_ref' => $quoteRef, 'total_amount' => $total];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Accept current valid quotation and convert into a payable booking.
     */
    public static function acceptAndConvert(int $quoteId, int $customerUserId): int
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $qs = $pdo->prepare(
                'SELECT qv.*, i.customer_user_id, i.category_id, i.preferred_vehicle_id, i.service_type, i.pickup_location, i.dropoff_location, i.start_datetime, i.end_datetime, i.passenger_count
                 FROM quote_versions qv INNER JOIN inquiries i ON i.id = qv.inquiry_id
                 WHERE qv.id = ? AND i.customer_user_id = ? FOR UPDATE'
            );
            $qs->execute([$quoteId, $customerUserId]);
            $q = $qs->fetch();
            if (!$q) {
                throw new RuntimeException('Quotation not found.');
            }
            if ((int)$q['is_current'] !== 1 || $q['status'] !== 'sent') {
                throw new RuntimeException('This quotation version is no longer active.');
            }
            if (strtotime($q['valid_until']) < time()) {
                $pdo->prepare('UPDATE quote_versions SET status = "expired" WHERE id = ?')->execute([$quoteId]);
                $pdo->prepare('UPDATE inquiries SET status = "expired" WHERE id = ?')->execute([$q['inquiry_id']]);
                $pdo->commit();
                throw new RuntimeException('This quotation has expired. Please request a revised quote.');
            }

            // Pick preferred vehicle or an approved vehicle in category
            $vehId = (int)($q['preferred_vehicle_id'] ?? 0);
            if ($vehId > 0) {
                $vs = $pdo->prepare('SELECT id, supplier_id FROM vehicles WHERE id = ?');
                $vs->execute([$vehId]);
                $veh = $vs->fetch();
            } else {
                $vs = $pdo->prepare('SELECT id, supplier_id FROM vehicles WHERE category_id = ? AND admin_approved = 1 LIMIT 1');
                $vs->execute([$q['category_id']]);
                $veh = $vs->fetch();
            }
            if (!$veh) {
                throw new RuntimeException('No vehicle currently assignable in that category.');
            }

            $bookingRef = generate_ref('TL-QB');
            $mode = $q['service_type'] === 'self_drive' ? 'self_drive' : 'with_driver';
            $ins = $pdo->prepare(
                'INSERT INTO bookings (booking_ref, booking_model, customer_user_id, quote_version_id, vehicle_id, supplier_id, service_mode, pickup_location, dropoff_location, start_datetime, end_datetime, passenger_count, base_rental_amount, fuel_driver_amount, discount_amount, tax_amount, total_amount, advance_required, status)
                 VALUES (?, "quotation", ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending_payment")'
            );
            $ins->execute([
                $bookingRef, $customerUserId, $quoteId, (int)$veh['id'], (int)$veh['supplier_id'], $mode,
                $q['pickup_location'], $q['dropoff_location'], $q['start_datetime'], $q['end_datetime'],
                $q['passenger_count'], $q['base_cost'], (float)$q['fuel_cost'] + (float)$q['driver_allowance'],
                $q['discount_amount'], $q['tax_amount'], $q['total_amount'], $q['deposit_required']
            ]);
            $bookingId = (int)$pdo->lastInsertId();

            $pdo->prepare('UPDATE quote_versions SET status = "accepted" WHERE id = ?')->execute([$quoteId]);
            $pdo->prepare('UPDATE inquiries SET status = "converted" WHERE id = ?')->execute([$q['inquiry_id']]);
            $pdo->commit();

            return $bookingId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
