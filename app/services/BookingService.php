<?php
declare(strict_types=1);

class BookingService
{
    /**
     * Check if a vehicle has any overlapping booking, active hold, agency job, or shared route trip.
     */
    public static function isVehicleAvailable(int $vehicleId, string $startDatetime, string $endDatetime, ?int $ignoreUserId = null): bool
    {
        $pdo = db();

        // Expire stale holds first
        $pdo->exec('UPDATE inventory_holds SET status = "expired" WHERE status = "active" AND expires_at < NOW()');

        // 1. Check availability_blocks (maintenance, blackout, etc.)
        $s1 = $pdo->prepare('SELECT COUNT(*) FROM availability_blocks WHERE vehicle_id = ? AND NOT (end_datetime <= ? OR start_datetime >= ?)');
        $s1->execute([$vehicleId, $startDatetime, $endDatetime]);
        if ((int)$s1->fetchColumn() > 0) {
            return false;
        }

        // 2. Check active bookings
        $s2 = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE vehicle_id = ? AND status NOT IN ("cancelled","completed","returned") AND NOT (end_datetime <= ? OR start_datetime >= ?)');
        $s2->execute([$vehicleId, $startDatetime, $endDatetime]);
        if ((int)$s2->fetchColumn() > 0) {
            return false;
        }

        // 3. Check active inventory holds by other users
        $sqlHold = 'SELECT COUNT(*) FROM inventory_holds WHERE vehicle_id = ? AND status = "active" AND expires_at >= NOW() AND NOT (end_datetime <= ? OR start_datetime >= ?)';
        $params = [$vehicleId, $startDatetime, $endDatetime];
        if ($ignoreUserId !== null) {
            $sqlHold .= ' AND user_id != ?';
            $params[] = $ignoreUserId;
        }
        $s3 = $pdo->prepare($sqlHold);
        $s3->execute($params);
        if ((int)$s3->fetchColumn() > 0) {
            return false;
        }

        // 4. Check active agency job claims
        $s4 = $pdo->prepare(
            'SELECT COUNT(*) FROM job_claims jc
             INNER JOIN agency_jobs aj ON aj.id = jc.agency_job_id
             WHERE jc.vehicle_id = ? AND jc.status IN ("pending_commission","active")
             AND NOT (aj.end_datetime <= ? OR aj.start_datetime >= ?)'
        );
        $s4->execute([$vehicleId, $startDatetime, $endDatetime]);
        if ((int)$s4->fetchColumn() > 0) {
            return false;
        }

        // 5. Check approved/boarding shared route trips
        $s5 = $pdo->prepare(
            'SELECT COUNT(*) FROM route_trips
             WHERE vehicle_id = ? AND status IN ("approved","boarding","departed")
             AND NOT (estimated_arrival_datetime <= ? OR departure_datetime >= ?)'
        );
        $s5->execute([$vehicleId, $startDatetime, $endDatetime]);
        return (int)$s5->fetchColumn() === 0;
    }

    /**
     * Create an atomic instant booking + temporary hold lock + initial payment intent.
     */
    public static function createInstantBooking(int $userId, array $input): array
    {
        $pdo = db();
        $vehicleId = (int)$input['vehicle_id'];
        $startDt = $input['start_datetime'];
        $endDt = $input['end_datetime'];
        $serviceMode = $input['service_mode'] ?? 'self_drive';

        // Recompute pricing strictly on server
        $pricing = PricingService::calculateRental([
            'vehicle_id' => $vehicleId,
            'service_mode' => $serviceMode,
            'start_datetime' => $startDt,
            'end_datetime' => $endDt,
            'estimated_km' => (int)($input['estimated_km'] ?? 100),
            'extra_ids' => $input['extra_ids'] ?? [],
            'promo_code' => $input['promo_code'] ?? '',
            'delivery_required' => !empty($input['delivery_required']),
            'collection_required' => !empty($input['collection_required']),
        ]);

        $pdo->beginTransaction();
        try {
            $vs = $pdo->prepare('SELECT * FROM vehicles WHERE id = ? AND admin_approved = 1 AND availability_status = "available" FOR UPDATE');
            $vs->execute([$vehicleId]);
            $vehicle = $vs->fetch();
            if (!$vehicle) {
                throw new RuntimeException('Selected vehicle is unavailable or not approved.');
            }

            if (!self::isVehicleAvailable($vehicleId, $startDt, $endDt, $userId)) {
                throw new RuntimeException('Vehicle already reserved or blocked for the selected dates.');
            }

            $bookingRef = generate_ref('TL-BK');
            $payOption = ($input['payment_option'] ?? 'full') === 'advance' ? 'advance' : 'full';
            $payableNow = $payOption === 'advance' ? $pricing['advance_required'] : $pricing['total_amount'];

            $stmt = $pdo->prepare(
                'INSERT INTO bookings (booking_ref, booking_model, customer_user_id, corporate_id, cost_center, vehicle_id, supplier_id, service_mode, pickup_location, dropoff_location, start_datetime, end_datetime, passenger_count, rate_version_id, base_rental_amount, extras_amount, delivery_collection_fee, fuel_driver_amount, discount_amount, security_deposit, total_amount, advance_required, pricing_snapshot_json, promo_code, terms_accepted, status, corporate_approval_status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, "pending_payment", ?, ?)'
            );
            $stmt->execute([
                $bookingRef,
                !empty($input['corporate_id']) ? 'corporate' : 'instant',
                $userId,
                $input['corporate_id'] ?? null,
                $input['cost_center'] ?? null,
                $vehicleId,
                (int)$vehicle['supplier_id'],
                $serviceMode,
                trim((string)($input['pickup_location'] ?? $vehicle['base_location'])),
                trim((string)($input['dropoff_location'] ?? $vehicle['base_location'])),
                $startDt,
                $endDt,
                max(1, (int)($input['passenger_count'] ?? 2)),
                $pricing['rate_version_id'],
                $pricing['base_rental_amount'],
                $pricing['extras_amount'],
                $pricing['delivery_collection_fee'],
                $pricing['fuel_driver_amount'],
                $pricing['discount_amount'],
                $pricing['security_deposit'],
                $pricing['total_amount'],
                $pricing['advance_required'],
                json_encode($pricing, JSON_UNESCAPED_UNICODE),
                $pricing['promo_applied'],
                !empty($input['corporate_id']) ? 'pending' : 'not_required',
                trim((string)($input['notes'] ?? '')),
            ]);
            $bookingId = (int)$pdo->lastInsertId();

            // Record rental agreement consent
            $pdo->prepare('INSERT INTO rental_agreements (booking_id, agreement_no, signed_by_customer_at, ip_address) VALUES (?, ?, NOW(), ?)')
                ->execute([$bookingId, 'AGR-' . $bookingRef, client_ip()]);

            if ($pricing['promo_applied']) {
                $pdo->prepare('UPDATE promotions SET used_count = used_count + 1 WHERE promo_code = ?')->execute([$pricing['promo_applied']]);
            }

            $pdo->commit();
            audit_log('booking.created', 'booking', $bookingId, ['ref' => $bookingRef, 'total' => $pricing['total_amount']]);

            return [
                'booking_id' => $bookingId,
                'booking_ref' => $bookingRef,
                'payable_now' => $payableNow,
                'pricing' => $pricing,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
