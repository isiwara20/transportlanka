<?php
declare(strict_types=1);

class MarketplaceService
{
    /**
     * Atomic job claim preventing race conditions between two suppliers.
     */
    public static function claimJob(int $jobId, int $supplierId, int $vehicleId): array
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $js = $pdo->prepare('SELECT * FROM agency_jobs WHERE id = ? FOR UPDATE');
            $js->execute([$jobId]);
            $job = $js->fetch();
            if (!$job) {
                throw new RuntimeException('Agency hire job not found.');
            }
            if ($job['status'] !== 'published') {
                throw new RuntimeException('This hire job is no longer available for claiming.');
            }

            // Verify vehicle belongs to supplier & is approved & free
            $vs = $pdo->prepare('SELECT * FROM vehicles WHERE id = ? AND supplier_id = ? AND admin_approved = 1');
            $vs->execute([$vehicleId, $supplierId]);
            $vehicle = $vs->fetch();
            if (!$vehicle) {
                throw new RuntimeException('Selected vehicle does not belong to your approved fleet.');
            }
            if (!BookingService::isVehicleAvailable($vehicleId, $job['start_datetime'], $job['end_datetime'])) {
                throw new RuntimeException('This vehicle has a conflicting booking during the job window.');
            }

            $commissionDue = (float)$job['total_supplier_commission'];
            $pdo->prepare('INSERT INTO job_claims (agency_job_id, supplier_id, vehicle_id, commission_due, commission_paid, contacts_unlocked, status) VALUES (?, ?, ?, ?, 0, 0, "pending_commission")')
                ->execute([$jobId, $supplierId, $vehicleId, $commissionDue]);
            $claimId = (int)$pdo->lastInsertId();

            $pdo->prepare('UPDATE agency_jobs SET status = "claimed_pending_payment" WHERE id = ?')->execute([$jobId]);
            $pdo->commit();

            audit_log('marketplace.job_claimed', 'agency_job', $jobId, ['supplier_id' => $supplierId, 'claim_id' => $claimId]);
            return ['claim_id' => $claimId, 'commission_due' => $commissionDue, 'job_ref' => $job['job_ref']];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Called inside FinanceService::verifyAndSettlePayment transaction.
     * Unlocks private customer contact ONLY after verified commission payment!
     */
    public static function confirmCommissionPaymentInTx(PDO $pdo, int $claimId, int $intentId, float $amount): void
    {
        $cs = $pdo->prepare('SELECT jc.*, aj.agency_id, aj.job_ref, aj.agency_commission_amount, aj.platform_commission_amount, aj.start_datetime, aj.end_datetime, sp.user_id AS supplier_user_id, ap.user_id AS agency_user_id
                             FROM job_claims jc
                             INNER JOIN agency_jobs aj ON aj.id = jc.agency_job_id
                             INNER JOIN supplier_profiles sp ON sp.id = jc.supplier_id
                             INNER JOIN agency_profiles ap ON ap.id = aj.agency_id
                             WHERE jc.id = ? FOR UPDATE');
        $cs->execute([$claimId]);
        $claim = $cs->fetch();
        if (!$claim) {
            throw new RuntimeException('Job claim record not found.');
        }

        $pdo->prepare('UPDATE job_claims SET commission_paid = 1, contacts_unlocked = 1, payment_verified_at = NOW(), status = "active" WHERE id = ?')
            ->execute([$claimId]);
        $pdo->prepare('UPDATE agency_jobs SET status = "assigned" WHERE id = ?')
            ->execute([$claim['agency_job_id']]);

        // Block vehicle calendar for this job
        $pdo->prepare('INSERT INTO availability_blocks (vehicle_id, block_type, reference_id, start_datetime, end_datetime, notes) VALUES (?, "agency_job", ?, ?, ?, ?)')
            ->execute([$claim['vehicle_id'], $claim['agency_job_id'], $claim['start_datetime'], $claim['end_datetime'], 'Agency job ' . $claim['job_ref']]);

        // Double-entry ledger split: Cash Debit = Agency Commission Liability + Platform Revenue
        $grp = generate_uuid();
        $agencyComm = (float)$claim['agency_commission_amount'];
        $platformComm = round($amount - $agencyComm, 2);
        FinanceService::postLedger($pdo, $grp, 1, 'debit', $amount, 'job_claim', $claimId, 'Supplier commission payment for ' . $claim['job_ref']);
        FinanceService::postLedger($pdo, $grp, 4, 'credit', $agencyComm, 'job_claim', $claimId, 'Agency commission payable for ' . $claim['job_ref']);
        FinanceService::postLedger($pdo, $grp, 5, 'credit', $platformComm, 'job_claim', $claimId, 'Platform marketplace commission for ' . $claim['job_ref']);

        NotificationService::send((int)$claim['supplier_user_id'], 'commission_paid', 'Job ' . $claim['job_ref'] . ' Assigned & Contacts Unlocked', 'Commission verified. Customer contact details are now unlocked in My Jobs.', 'supplier/jobs/');
        NotificationService::send((int)$claim['agency_user_id'], 'supplier_assigned', 'Supplier Assigned to ' . $claim['job_ref'], 'A verified supplier has paid commissions and is assigned to your hire.', 'agency/jobs.php');
    }
}
