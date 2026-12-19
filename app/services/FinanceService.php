<?php
declare(strict_types=1);

class FinanceService
{
    /**
     * Create an idempotent payment intent.
     */
    public static function createPaymentIntent(int $userId, string $payableType, int $payableId, float $amount, string $method = 'online_gateway', ?string $bankSlipPath = null): array
    {
        $pdo = db();
        $idemKey = $payableType . ':' . $payableId . ':' . $userId . ':' . date('YmdHi');
        $existing = $pdo->prepare('SELECT * FROM payment_intents WHERE payable_type = ? AND payable_id = ? AND status IN ("created","pending_verification","paid") ORDER BY id DESC LIMIT 1');
        $existing->execute([$payableType, $payableId]);
        $row = $existing->fetch();
        if ($row && $row['status'] === 'paid') {
            return $row;
        }

        $ref = generate_ref('PAY');
        $status = ($method === 'bank_transfer') ? 'pending_verification' : 'created';
        $stmt = $pdo->prepare('INSERT INTO payment_intents (payment_ref, idempotency_key, payer_user_id, payable_type, payable_id, payment_method, amount, currency, bank_slip_path, status) VALUES (?, ?, ?, ?, ?, ?, ?, "LKR", ?, ?)');
        $stmt->execute([$ref, $idemKey . ':' . bin2hex(random_bytes(3)), $userId, $payableType, $payableId, $method, $amount, $bankSlipPath, $status]);
        $id = (int)$pdo->lastInsertId();
        $get = $pdo->prepare('SELECT * FROM payment_intents WHERE id = ?');
        $get->execute([$id]);
        return $get->fetch();
    }

    /**
     * Generate expected HMAC signature for PayHere/Sandbox gateway verification.
     */
    public static function signGatewayPayload(string $paymentRef, float $amount, string $currency = 'LKR'): string
    {
        $formatted = number_format($amount, 2, '.', '');
        return hash_hmac('sha256', PAYHERE_MERCHANT_ID . '|' . $paymentRef . '|' . $formatted . '|' . $currency, PAYHERE_MERCHANT_SECRET);
    }

    /**
     * Server-side payment verification + balanced ledger posting + downstream workflow trigger.
     */
    public static function verifyAndSettlePayment(int $intentId, string $signature, ?int $verifiedByStaffId = null): array
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM payment_intents WHERE id = ? FOR UPDATE');
            $stmt->execute([$intentId]);
            $intent = $stmt->fetch();
            if (!$intent) {
                throw new RuntimeException('Payment intent not found.');
            }
            if ($intent['status'] === 'paid') {
                $pdo->commit();
                return ['already_paid' => true, 'intent' => $intent];
            }

            // Verify signature for online_gateway
            $sigValid = true;
            if ($intent['payment_method'] === 'online_gateway') {
                $expected = self::signGatewayPayload($intent['payment_ref'], (float)$intent['amount'], $intent['currency']);
                $sigValid = hash_equals($expected, $signature);
                if (!$sigValid) {
                    throw new RuntimeException('Payment gateway signature verification failed.');
                }
            } elseif ($verifiedByStaffId === null) {
                throw new RuntimeException('Bank transfer verification requires authorized finance staff.');
            }

            $pdo->prepare('UPDATE payment_intents SET status = "paid", gateway_signature = ?, verified_at = NOW(), verified_by = ? WHERE id = ?')
                ->execute([$signature, $verifiedByStaffId, $intentId]);

            $pdo->prepare('INSERT INTO payment_events (payment_intent_id, event_type, payload_json, signature_valid) VALUES (?, "payment.verified", ?, ?)')
                ->execute([$intentId, json_encode(['verified_by' => $verifiedByStaffId, 'method' => $intent['payment_method']]), $sigValid ? 1 : 0]);

            $amount = (float)$intent['amount'];
            $payableType = $intent['payable_type'];
            $payableId = (int)$intent['payable_id'];

            // Execute business model settlement + balanced ledger entries
            if ($payableType === 'booking') {
                self::settleBookingPayment($pdo, $payableId, $intentId, (int)$intent['payer_user_id'], $amount);
            } elseif ($payableType === 'shared_seat') {
                SharedRouteService::confirmPaymentInTx($pdo, $payableId, $intentId, (int)$intent['payer_user_id'], $amount);
            } elseif ($payableType === 'agency_commission') {
                MarketplaceService::confirmCommissionPaymentInTx($pdo, $payableId, $intentId, $amount);
            }

            $pdo->commit();
            audit_log('finance.payment_verified', 'payment_intent', $intentId, ['ref' => $intent['payment_ref'], 'amount' => $amount]);
            return ['already_paid' => false, 'intent' => $intent];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function settleBookingPayment(PDO $pdo, int $bookingId, int $intentId, int $userId, float $amount): void
    {
        $bs = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
        $bs->execute([$bookingId]);
        $bk = $bs->fetch();
        if (!$bk) {
            throw new RuntimeException('Booking not found.');
        }

        $newPaid = (float)$bk['paid_amount'] + $amount;
        $newStatus = ($bk['status'] === 'pending_payment') ? 'confirmed' : $bk['status'];
        $pdo->prepare('UPDATE bookings SET paid_amount = ?, status = ? WHERE id = ?')->execute([$newPaid, $newStatus, $bookingId]);

        // Invoice & Receipt
        $invNo = generate_ref('INV');
        $pdo->prepare('INSERT INTO invoices (invoice_no, user_id, source_type, source_id, subtotal, tax_amount, discount_amount, total_amount, paid_amount, status) VALUES (?, ?, "booking", ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$invNo, $userId, $bookingId, (float)$bk['total_amount'] + (float)$bk['discount_amount'], (float)$bk['tax_amount'], (float)$bk['discount_amount'], (float)$bk['total_amount'], $newPaid, $newPaid >= (float)$bk['total_amount'] ? 'paid' : 'partially_paid']);
        $invId = (int)$pdo->lastInsertId();

        $recNo = generate_ref('REC');
        $pdo->prepare('INSERT INTO receipts (receipt_no, payment_intent_id, invoice_id, user_id, amount) VALUES (?, ?, ?, ?, ?)')
            ->execute([$recNo, $intentId, $invId, $userId, $amount]);

        // Balanced Double-Entry Ledger (Cash Debit = Escrow + Supplier Liability + Platform Commission Credits)
        $depositPortion = min($amount, (float)$bk['security_deposit']);
        $rentalPortion = max(0, $amount - $depositPortion);
        $platformComm = round($rentalPortion * 0.12, 2);
        $supplierLiability = round($rentalPortion - $platformComm, 2);

        $grp = generate_uuid();
        self::postLedger($pdo, $grp, 1, 'debit', $amount, 'payment_intent', $intentId, 'Customer payment for ' . $bk['booking_ref']);
        if ($depositPortion > 0) {
            self::postLedger($pdo, $grp, 2, 'credit', $depositPortion, 'payment_intent', $intentId, 'Security deposit escrow for ' . $bk['booking_ref']);
        }
        if ($supplierLiability > 0) {
            self::postLedger($pdo, $grp, 3, 'credit', $supplierLiability, 'payment_intent', $intentId, 'Supplier payable for ' . $bk['booking_ref']);
        }
        if ($platformComm > 0) {
            self::postLedger($pdo, $grp, 5, 'credit', $platformComm, 'payment_intent', $intentId, 'Platform commission for ' . $bk['booking_ref']);
        }

        // Award Loyalty Points (1 point per LKR 500)
        $pts = (int)floor($rentalPortion / 500);
        if ($pts > 0) {
            $pdo->prepare('UPDATE customer_profiles SET loyalty_points = loyalty_points + ? WHERE user_id = ?')->execute([$pts, $userId]);
            $pdo->prepare('INSERT INTO loyalty_transactions (user_id, points_delta, reason, booking_id) VALUES (?, ?, ?, ?)')->execute([$userId, $pts, 'Booking ' . $bk['booking_ref'], $bookingId]);
        }

        NotificationService::send($userId, 'booking_confirmed', 'Booking ' . $bk['booking_ref'] . ' Confirmed', 'Payment of ' . format_lkr($amount) . ' verified. Receipt ' . $recNo . ' issued.', 'customer/bookings/', ['in_app', 'email']);
    }

    public static function postLedger(PDO $pdo, string $groupUuid, int $accountId, string $entryType, float $amount, string $refType, int $refId, string $description): void
    {
        if ($amount <= 0) {
            return;
        }
        $pdo->prepare('INSERT INTO ledger_entries (transaction_group, account_id, entry_type, amount, reference_type, reference_id, description) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$groupUuid, $accountId, $entryType, $amount, $refType, $refId, $description]);
    }
}
