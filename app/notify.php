<?php
declare(strict_types=1);

// Add one in-app notification for one user.
function notify(int $userId, string $message, string $link): void
{
    $stmt = db()->prepare('INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)');
    $stmt->execute([$userId, mb_substr($message, 0, 255), $link]);
}

// Notify every student in a group.
function notify_group(int $groupId, string $message, string $link): void
{
    $stmt = db()->prepare('SELECT student_id FROM group_members WHERE group_id = ?');
    $stmt->execute([$groupId]);
    foreach ($stmt->fetchAll() as $row) {
        notify((int) $row['student_id'], $message, $link);
    }
}

function unread_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}