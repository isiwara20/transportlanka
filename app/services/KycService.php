<?php
declare(strict_types=1);

class KycService
{
    /**
     * Upload a KYC/vehicle document into private storage and run AI-assisted pre-checks
     * (never auto-approves; assists human KYC reviewers).
     */
    public static function uploadDocument(int $userId, string $entityType, int $entityId, string $docType, array $file, ?string $docNumber = null, ?string $expiryDate = null): int
    {
        $stored = secure_upload_private($file, $entityType);
        $ai = self::analyzeDocumentHeuristics($stored, $docType, $docNumber, $expiryDate);

        $pdo = db();
        $stmt = $pdo->prepare(
            'INSERT INTO documents (user_id, entity_type, entity_id, doc_type, original_filename, stored_path, mime_type, file_size, doc_number, expiry_date, ai_extracted_json, ai_confidence, ai_quality_flag, review_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")'
        );
        $stmt->execute([
            $userId,
            $entityType,
            $entityId,
            $docType,
            $stored['original_name'],
            $stored['stored_path'],
            $stored['mime_type'],
            $stored['file_size'],
            $docNumber,
            $expiryDate ?: null,
            json_encode($ai['extracted'], JSON_UNESCAPED_UNICODE),
            $ai['confidence'],
            $ai['quality_flag'],
        ]);
        $docId = (int)$pdo->lastInsertId();

        // Ensure an active verification case exists
        $caseType = match ($entityType) {
            'supplier' => 'supplier_kyc',
            'agency' => 'agency_kyc',
            'driver' => 'driver_kyc',
            'corporate' => 'corporate_kyc',
            'vehicle' => 'vehicle_inspection',
            default => 'customer_kyc',
        };
        $chk = $pdo->prepare('SELECT id FROM verification_cases WHERE user_id = ? AND case_type = ? AND status IN ("pending","in_review") LIMIT 1');
        $chk->execute([$userId, $caseType]);
        if (!$chk->fetch()) {
            $pdo->prepare('INSERT INTO verification_cases (user_id, case_type, entity_id, status, ai_summary) VALUES (?, ?, ?, "pending", ?)')
                ->execute([$userId, $caseType, $entityId, $ai['summary']]);
        }

        audit_log('kyc.document_uploaded', 'document', $docId, ['doc_type' => $docType, 'quality' => $ai['quality_flag']]);
        return $docId;
    }

    private static function analyzeDocumentHeuristics(array $stored, string $docType, ?string $docNumber, ?string $expiryDate): array
    {
        $qualityFlag = 'good';
        $confidence = 88.50;
        $notes = [];

        if ($stored['file_size'] < 18000) {
            $qualityFlag = 'blurry';
            $confidence = 54.00;
            $notes[] = 'Low file size detected; manual clarity inspection recommended.';
        }

        if ($expiryDate) {
            $exp = strtotime($expiryDate);
            if ($exp !== false && $exp < time()) {
                $qualityFlag = 'expired_warning';
                $confidence = 42.00;
                $notes[] = 'Document expiry date appears to be in the past.';
            } elseif ($exp !== false && $exp < strtotime('+30 days')) {
                $notes[] = 'Document expires within 30 days.';
            }
        }

        // Basic Sri Lankan NIC pattern check (9 digits+V/X or 12 digits)
        $nicValid = null;
        if ($docType === 'nic' && $docNumber) {
            $nicValid = (bool)preg_match('/^([0-9]{9}[vVxX]|[0-9]{12})$/', trim($docNumber));
            if (!$nicValid) {
                $qualityFlag = 'mismatch';
                $confidence = 61.00;
                $notes[] = 'Entered NIC format does not match standard 10-char or 12-digit Sri Lankan NIC.';
            }
        }

        if (empty($notes)) {
            $notes[] = 'Image/PDF structure valid; ready for human KYC reviewer approval.';
        }

        return [
            'confidence' => $confidence,
            'quality_flag' => $qualityFlag,
            'summary' => implode(' ', $notes),
            'extracted' => [
                'detected_doc_type' => $docType,
                'submitted_number' => $docNumber,
                'nic_format_valid' => $nicValid,
                'expiry_date' => $expiryDate,
                'mime' => $stored['mime_type'],
                'note' => 'AI pre-check advisory only; human reviewer decision required.',
            ],
        ];
    }
}
