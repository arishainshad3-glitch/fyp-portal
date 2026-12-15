<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = require_login();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    abort(404, 'Document not found.');
}

$doc = find_document_for_user(db(), $user, $id);
if ($doc === null) {
    abort(404, 'Document not found.');
}

$path = dirname(__DIR__) . '/storage/uploads/' . basename((string) $doc['stored_name']);
if (!is_file($path)) {
    abort(404, 'The file is missing.');
}

$safeName = preg_replace('/[^\w.\- ]+/u', '_', (string) $doc['original_name']);
if ($safeName === null || $safeName === '') {
    $safeName = 'document';
}

// Only PDFs can be shown in the browser. Everything else is always a download.
$inline = isset($_GET['inline']) && $doc['mime_type'] === 'application/pdf';

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: ' . $doc['mime_type']);
header('Content-Length: ' . (string) filesize($path));
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $safeName . '"');
header('X-Content-Type-Options: nosniff');
if ($inline) {
    header('X-Frame-Options: SAMEORIGIN');
}
readfile($path);
exit;