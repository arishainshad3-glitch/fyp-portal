<?php
declare(strict_types=1);

// Returns the document if this user may see it, otherwise null.
function find_document_for_user(PDO $pdo, array $user, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT d.id, d.group_id, d.kind, d.version, d.original_name, d.stored_name,
                d.mime_type, d.uploaded_at, g.name AS group_name, g.supervisor_id
         FROM documents d
         JOIN project_groups g ON g.id = d.group_id
         WHERE d.id = ?'
    );
    $stmt->execute([$id]);
    $doc = $stmt->fetch();
    if (!$doc) {
        return null;
    }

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

    return $allowed ? $doc : null;
}