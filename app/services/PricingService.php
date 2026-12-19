<?php
declare(strict_types=1);

class PricingService
{
    /**
     * Calculate itemized server-side pricing for Instant Booking / Quotation preview.
     */
    public static function calculateRental(array $params): array
    {
        $pdo = db();
        $vehicleId = (int)($params['vehicle_id'] ?? 0);
        $categoryId = (int)($params['category_id'] ?? 0);
        $serviceMode = $params['service_mode'] ?? 'self_drive';
        $startStr = $params['start_datetime'] ?? date('Y-m-d H:i:s', strtotime('+1 day'));
        $endStr = $params['end_datetime'] ?? date('Y-m-d H:i:s', strtotime('+3 days'));
        $estimatedKm = max(0, (int)($params['estimated_km'] ?? 100));
        $extraIds = array_map('intval', (array)($params['extra_ids'] ?? []));
        $promoCode = trim((string)($params['promo_code'] ?? ''));
        $deliveryRequired = !empty($params['delivery_required']);
        $collectionRequired = !empty($params['collection_required']);
        $nightOuts = max(0, (int)($params['night_outs'] ?? 0));
        $overtimeHours = max(0, (float)($params['overtime_hours'] ?? 0));

        $start = new DateTime($startStr, new DateTimeZone(APP_TIMEZONE));
        $end = new DateTime($endStr, new DateTimeZone(APP_TIMEZONE));
        $hours = max(1, ($end->getTimestamp() - $start->getTimestamp()) / 3600);
        $days = max(1, (int)ceil($hours / 24));

        $vehicle = null;
        if ($vehicleId > 0) {
            $vs = $pdo->prepare('SELECT v.*, c.base_daily_rate FROM vehicles v INNER JOIN vehicle_categories c ON c.id = v.category_id WHERE v.id = ?');
            $vs->execute([$vehicleId]);
            $vehicle = $vs->fetch();
            if ($vehicle) {
                $categoryId = (int)$vehicle['category_id'];
            }
        }

        // Load active rate_version for category + mode
        $rvStmt = $pdo->prepare('SELECT * FROM rate_versions WHERE category_id = ? AND service_mode = ? AND is_active = 1 ORDER BY effective_from DESC LIMIT 1');
        $rvStmt->execute([$categoryId, $serviceMode === 'airport_transfer' ? 'with_driver' : $serviceMode]);
        $rate = $rvStmt->fetch();

        $dailyRate = $vehicle && $vehicle['daily_rate_override'] !== null
            ? (float)$vehicle['daily_rate_override']
            : ($rate ? (float)$rate['daily_rate'] : (float)($vehicle['base_daily_rate'] ?? 12000.00));

        // Tiered duration pricing (Daily / Weekly / Monthly / Yearly)
        if ($days >= 365 && $rate) {
            $baseRental = ((float)$rate['yearly_rate'] / 365) * $days;
        } elseif ($days >= 30) {
            $monthlyRate = $rate ? (float)$rate['monthly_rate'] : $dailyRate * 30 * 0.78;
            $baseRental = ($monthlyRate / 30) * $days;
        } elseif ($days >= 7) {
            $weeklyRate = $rate ? (float)$rate['weekly_rate'] : $dailyRate * 7 * 0.88;
            $baseRental = ($weeklyRate / 7) * $days;
        } else {
            $baseRental = $dailyRate * $days;
        }
        $baseRental = round($baseRental, 2);

        // Fuel + Driver expenses for with_driver / airport_transfer
        $fuelCost = 0.00;
        $driverAllowance = 0.00;
        if (in_array($serviceMode, ['with_driver', 'airport_transfer'], true)) {
            $fuelType = $vehicle['fuel_type'] ?? 'petrol';
            $efficiency = (float)($vehicle['fuel_efficiency_km_l'] ?? 12.00);
            $fpStmt = $pdo->prepare('SELECT price_per_unit FROM fuel_prices WHERE fuel_type = ? AND is_active = 1 ORDER BY effective_from DESC LIMIT 1');
            $fpStmt->execute([$fuelType]);
            $fuelPrice = (float)($fpStmt->fetchColumn() ?: 332.00);

            // Fuel formula: Distance / Fuel Efficiency * Fuel Price
            $fuelCost = round(($estimatedKm / max(1.0, $efficiency)) * $fuelPrice, 2);

            $salStmt = $pdo->query('SELECT * FROM salary_rules WHERE is_active = 1 ORDER BY id ASC LIMIT 1');
            $sal = $salStmt->fetch() ?: ['daily_salary' => 3500, 'bata_meal_allowance' => 1500, 'night_out_allowance' => 2500, 'overtime_hourly_rate' => 500];
            $driverAllowance = round(
                ($days * (float)$sal['daily_salary']) +
                ($days * (float)$sal['bata_meal_allowance']) +
                ($nightOuts * (float)$sal['night_out_allowance']) +
                ($overtimeHours * (float)$sal['overtime_hourly_rate']),
                2
            );
        }

        // Extras calculation
        $extrasTotal = 0.00;
        $extrasBreakdown = [];
        if (!empty($extraIds)) {
            $placeholders = implode(',', array_fill(0, count($extraIds), '?'));
            $exStmt = $pdo->prepare("SELECT * FROM extras WHERE id IN ($placeholders) AND is_active = 1");
            $exStmt->execute($extraIds);
            foreach ($exStmt->fetchAll() as $ex) {
                $cost = $ex['pricing_unit'] === 'per_day' ? (float)$ex['price'] * $days : (float)$ex['price'];
                $extrasTotal += $cost;
                $extrasBreakdown[] = ['id' => (int)$ex['id'], 'name' => $ex['name'], 'cost' => round($cost, 2)];
            }
        }

        $deliveryFee = $deliveryRequired ? (float)($rate['delivery_fee'] ?? 2000.00) : 0.00;
        $collectionFee = $collectionRequired ? (float)($rate['collection_fee'] ?? 2000.00) : 0.00;
        $deliveryCollectionTotal = round($deliveryFee + $collectionFee, 2);

        // Apply configured Pricing Method (Markup vs Gross Margin) on operating cost
        $rawTotalCost = $baseRental + $fuelCost + $driverAllowance;
        $method = $rate['pricing_method'] ?? 'markup';
        $pct = (float)($rate['markup_or_margin_pct'] ?? 0.0);
        // Apply markup/margin only when not overridden by fixed vehicle daily rate
        $commercialRental = $rawTotalCost;
        if (!$vehicle || $vehicle['daily_rate_override'] === null) {
            if ($method === 'gross_margin' && $pct > 0 && $pct < 90) {
                $commercialRental = round($rawTotalCost / (1 - ($pct / 100)), 2);
            } elseif ($method === 'markup' && $pct > 0) {
                $commercialRental = round($rawTotalCost * (1 + ($pct / 100)), 2);
            }
        }

        $subtotalBeforePromo = $commercialRental + $extrasTotal + $deliveryCollectionTotal;

        // Promo Code Evaluation
        $discountAmount = 0.00;
        $promoApplied = null;
        if ($promoCode !== '') {
            $prStmt = $pdo->prepare("SELECT * FROM promotions WHERE promo_code = ? AND is_active = 1 AND CURDATE() BETWEEN valid_from AND valid_until AND used_count < usage_limit LIMIT 1");
            $prStmt->execute([strtoupper($promoCode)]);
            $promo = $prStmt->fetch();
            if ($promo && $subtotalBeforePromo >= (float)$promo['min_booking_amount']) {
                $discountAmount = $promo['discount_type'] === 'percentage'
                    ? round($subtotalBeforePromo * ((float)$promo['discount_value'] / 100), 2)
                    : min($subtotalBeforePromo, (float)$promo['discount_value']);
                $promoApplied = $promo['promo_code'];
            }
        }

        $securityDeposit = ($serviceMode === 'self_drive')
            ? (float)($vehicle['security_deposit'] ?? ($rate['security_deposit'] ?? 25000.00))
            : 0.00;

        $rentalPayable = max(0, round($subtotalBeforePromo - $discountAmount, 2));
        $grandTotal = round($rentalPayable + $securityDeposit, 2);
        $advanceRequired = round(max($securityDeposit, $grandTotal * 0.35), 2);

        return [
            'days' => $days,
            'daily_rate' => $dailyRate,
            'rate_version_id' => $rate ? (int)$rate['id'] : null,
            'pricing_method' => $method,
            'base_rental_amount' => $baseRental,
            'fuel_cost' => $fuelCost,
            'driver_allowance' => $driverAllowance,
            'fuel_driver_amount' => round($fuelCost + $driverAllowance, 2),
            'extras_amount' => round($extrasTotal, 2),
            'extras_breakdown' => $extrasBreakdown,
            'delivery_collection_fee' => $deliveryCollectionTotal,
            'discount_amount' => $discountAmount,
            'promo_applied' => $promoApplied,
            'security_deposit' => $securityDeposit,
            'rental_payable' => $rentalPayable,
            'total_amount' => $grandTotal,
            'advance_required' => $advanceRequired,
            'included_km' => $days * (int)($vehicle['included_km_per_day'] ?? ($rate['included_km_daily'] ?? 100)),
            'excess_km_rate' => (float)($vehicle['excess_km_rate'] ?? ($rate['excess_km_charge'] ?? 95.00)),
        ];
    }
}
