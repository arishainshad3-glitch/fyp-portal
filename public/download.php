<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = require_login();
$pdo = db();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    abort(404, 'Document not found.');
}

$stmt = $pdo->prepare(
    'SELECT d.id, d.group_id, d.original_name, d.stored_name, d.mime_type, g.supervisor_id
     FROM documents d
     JOIN project_groups g ON g.id = d.group_id
     WHERE d.id = ?'
);
$stmt->execute([$id]);
$doc = $stmt->fetch();
if (!$doc) {
    abort(404, 'Document not found.');
}

// Who may see this document.
$allowed = false;
if ($user['role'] === 'student') {
    $stmt = $pdo->prepare('SELECT 1 FROM group_members WHERE group_id = ? AND student_id = ?');
    $stmt->execute([$doc['group_id'], $user['id']]);
    $allowed = (bool) $stmt->fetchColumn();
} elseif ($user['role'] === 'supervisor') {
    $allowed = (int) $doc['supervisor_id'] === (int) $user['id'];
} elseif ($user['role'] === 'committee') {
    $allowed = true;
} elseif ($user['role'] === 'examiner') {
    $stmt = $pdo->prepare(
        'SELECT 1 FROM evaluation_panel p
         JOIN evaluations ev ON ev.id = p.evaluation_id
         WHERE ev.group_id = ? AND p.evaluator_id = ?'
    );
    $stmt->execute([$doc['group_id'], $user['id']]);
    $allowed = (bool) $stmt->fetchColumn();
}

if (!$allowed) {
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

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: ' . $doc['mime_type']);
header('Content-Length: ' . (string) filesize($path));
header('Content-Disposition: attachment; filename="' . $safeName . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;