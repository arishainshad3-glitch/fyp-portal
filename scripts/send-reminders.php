<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$pdo = db();

// Deadlines in the next 48 hours, for groups that have not uploaded that document yet.
$stmt = $pdo->prepare(
    'SELECT d.kind, d.title, d.due_at, g.id AS group_id
     FROM deadlines d
     JOIN project_groups g ON g.batch_id = d.batch_id
     WHERE d.due_at > NOW()
       AND d.due_at <= DATE_ADD(NOW(), INTERVAL 48 HOUR)
       AND NOT EXISTS (
           SELECT 1 FROM documents x WHERE x.group_id = g.id AND x.kind = d.kind
       )'
);
$stmt->execute();
$due = $stmt->fetchAll();

$queued = 0;

foreach ($due as $row) {
    $members = $pdo->prepare(
        'SELECT u.id, u.email
         FROM group_members m
         JOIN users u ON u.id = m.student_id
         WHERE m.group_id = ? AND u.is_active = 1'
    );
    $members->execute([$row['group_id']]);

    $subject = mb_substr('Deadline reminder: ' . $row['title'] . ' is due ' . $row['due_at'], 0, 200);

    foreach ($members->fetchAll() as $member) {
        // Do not send the same reminder twice.
        $check = $pdo->prepare('SELECT COUNT(*) FROM email_outbox WHERE to_email = ? AND subject = ?');
        $check->execute([$member['email'], $subject]);
        if ((int) $check->fetchColumn() > 0) {
            continue;
        }

        queue_email(
            $member['email'],
            $subject,
            'Your group has not uploaded "' . $row['title'] . '" yet, and it is due on '
                . $row['due_at'] . ".\n\nUpload it here: "
                . (string) env('APP_URL', 'http://localhost:8000') . '/student/documents.php'
        );
        notify((int) $member['id'], 'Reminder: ' . $row['title'] . ' is due ' . $row['due_at'], '/student/documents.php', false);
        $queued++;
    }
}

echo 'Queued ' . $queued . ' reminder(s).' . PHP_EOL;