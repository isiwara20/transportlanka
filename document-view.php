<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$u = require_login();
$docId = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM documents WHERE id = ? LIMIT 1');
$stmt->execute([$docId]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    die('Document not found.');
}

$isOwner = ((int)$doc['user_id'] === (int)$u['id']);
$isReviewer = has_permission('kyc.review') || has_permission('fleet.manage');
if (!$isOwner && !$isReviewer) {
    http_response_code(403);
    die('Unauthorized access to private document.');
}

$baseDir = realpath(PRIVATE_STORAGE_PATH);
$target = realpath(PRIVATE_STORAGE_PATH . DIRECTORY_SEPARATOR . $doc['stored_path']);
if (!$baseDir || !$target || !str_starts_with($target, $baseDir) || !is_file($target)) {
    http_response_code(404);
    die('File not found on disk.');
}

audit_log('document.viewed', 'document', $docId);
header('Content-Type: ' . $doc['mime_type']);
header('Content-Disposition: inline; filename="' . basename($doc['original_filename']) . '"');
header('Content-Length: ' . filesize($target));
readfile($target);
exit;
