<?php
declare(strict_types=1);

// Queue an email. A page never sends mail itself, so a mail failure cannot break a page.
function queue_email(string $to, string $subject, string $body): void
{
    $stmt = db()->prepare('INSERT INTO email_outbox (to_email, subject, body) VALUES (?, ?, ?)');
    $stmt->execute([mb_substr($to, 0, 190), mb_substr($subject, 0, 200), $body]);
}

function queue_email_for_user(int $userId, string $subject, string $body): void
{
    $stmt = db()->prepare('SELECT email FROM users WHERE id = ? AND is_active = 1');
    $stmt->execute([$userId]);
    $email = $stmt->fetchColumn();

    if (is_string($email) && $email !== '') {
        queue_email($email, $subject, $body);
    }
}