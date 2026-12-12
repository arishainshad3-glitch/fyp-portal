<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

use PHPMailer\PHPMailer\PHPMailer;

$pdo = db();
$maxAttempts = 3;

$stmt = $pdo->prepare(
    'SELECT id, to_email, subject, body, attempts
     FROM email_outbox
     WHERE status = ? AND attempts < ?
     ORDER BY id
     LIMIT 50'
);
$stmt->execute(['queued', $maxAttempts]);
$rows = $stmt->fetchAll();

$sent = 0;
$failed = 0;

foreach ($rows as $row) {
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = (string) env('MAIL_HOST', '');
        $mail->Port = (int) env('MAIL_PORT', '587');
        $mail->Username = (string) env('MAIL_USERNAME', '');
        $mail->Password = (string) env('MAIL_PASSWORD', '');
        $mail->SMTPAuth = $mail->Username !== '';
        $mail->SMTPSecure = env('MAIL_ENCRYPTION', 'tls') === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 15;
        $mail->setFrom(
            (string) env('MAIL_FROM', 'no-reply@example.test'),
            (string) env('MAIL_FROM_NAME', 'FYP Portal')
        );
        $mail->addAddress($row['to_email']);
        $mail->Subject = $row['subject'];
        $mail->Body = $row['body'];
        $mail->send();

        $update = $pdo->prepare(
            'UPDATE email_outbox
             SET status = ?, attempts = attempts + 1, last_error = NULL, sent_at = NOW()
             WHERE id = ?'
        );
        $update->execute(['sent', $row['id']]);
        $sent++;
    } catch (Throwable $ex) {
        // Record the failure and keep going. After three tries the email is marked failed.
        $attempts = (int) $row['attempts'] + 1;
        $update = $pdo->prepare(
            'UPDATE email_outbox SET status = ?, attempts = ?, last_error = ? WHERE id = ?'
        );
        $update->execute([
            $attempts >= $maxAttempts ? 'failed' : 'queued',
            $attempts,
            mb_substr($ex->getMessage(), 0, 255),
            $row['id'],
        ]);
        $failed++;
    }
}

echo 'Sent: ' . $sent . ', failed this run: ' . $failed . PHP_EOL;