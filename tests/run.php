<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$passed = 0;
$failed = 0;

function check(string $name, bool $ok): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
    } else {
        $failed++;
    }
    echo ($ok ? 'PASS' : 'FAIL') . '  ' . $name . PHP_EOL;
}

$pdo = db();

// Output escaping
check('e() escapes a script tag', e('<script>alert("x")</script>') === '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;');
check('e() escapes a single quote', e("O'Neil") === 'O&#039;Neil');

// Grades
check('grade_for(85) is A', grade_for(85.0) === 'A');
check('grade_for(84.99) is B', grade_for(84.99) === 'B');
check('grade_for(65) is C', grade_for(65.0) === 'C');
check('grade_for(50) is D', grade_for(50.0) === 'D');
check('grade_for(49.99) is F', grade_for(49.99) === 'F');

// Passwords
$hash = password_hash('Password123!', PASSWORD_DEFAULT);
check('password_verify accepts the right password', password_verify('Password123!', $hash));
check('password_verify rejects a wrong password', !password_verify('wrong-password', $hash));

// CSRF tokens
$_SESSION = [];
$token = csrf_token();
$_POST['csrf'] = $token;
check('csrf_valid accepts the session token', csrf_valid());
$_POST['csrf'] = 'not-the-token';
check('csrf_valid rejects a wrong token', !csrf_valid());
unset($_POST['csrf']);
check('csrf_valid rejects a missing token', !csrf_valid());
check('csrf_field contains the token', strpos(csrf_field(), $token) !== false);

// Schema
$stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = ?');
$stmt->execute(['BASE TABLE']);
check('The schema has at least 12 tables', (int) $stmt->fetchColumn() >= 12);

$stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = ?');
$stmt->execute(['FOREIGN KEY']);
check('The schema has at least 10 foreign keys', (int) $stmt->fetchColumn() >= 10);

$column = $pdo->query("SHOW COLUMNS FROM topics LIKE 'status'")->fetch();
$type = (string) ($column['Type'] ?? '');
check(
    'topics.status allows pending, approved and rejected',
    strpos($type, "'pending'") !== false && strpos($type, "'approved'") !== false && strpos($type, "'rejected'") !== false
);

// Demo data has all five roles
foreach (['student', 'supervisor', 'committee', 'admin', 'examiner'] as $role) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role = ?');
    $stmt->execute([$role]);
    check('There is a ' . $role . ' account', (int) $stmt->fetchColumn() >= 1);
}

// One group per student
$member = $pdo->query('SELECT group_id, student_id FROM group_members LIMIT 1')->fetch();
$refused = false;
if ($member) {
    $stmt = $pdo->prepare('SELECT id FROM project_groups WHERE id <> ? LIMIT 1');
    $stmt->execute([$member['group_id']]);
    $otherGroup = $stmt->fetchColumn();
    if ($otherGroup !== false) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO group_members (group_id, student_id) VALUES (?, ?)');
            $stmt->execute([$otherGroup, $member['student_id']]);
        } catch (PDOException $ex) {
            $refused = $ex->getCode() === '23000';
        }
        $pdo->rollBack();
    }
}
check('A student cannot join a second group (unique key)', $refused);

// One mark per evaluator per evaluation
$evaluationId = $pdo->query('SELECT id FROM evaluations LIMIT 1')->fetchColumn();
$stmt = $pdo->prepare('SELECT id FROM users WHERE role = ? LIMIT 1');
$stmt->execute(['supervisor']);
$supervisorId = $stmt->fetchColumn();
$refused = false;
if ($evaluationId !== false && $supervisorId !== false) {
    $pdo->beginTransaction();
    $insert = $pdo->prepare(
        'INSERT INTO marks (evaluation_id, evaluator_id, evaluator_role, score) VALUES (?, ?, ?, ?)'
    );
    try {
        $insert->execute([$evaluationId, $supervisorId, 'supervisor', '50.00']);
    } catch (PDOException $ex) {
        // The seed data may already hold this mark.
    }
    try {
        $insert->execute([$evaluationId, $supervisorId, 'supervisor', '60.00']);
    } catch (PDOException $ex) {
        $refused = $ex->getCode() === '23000';
    }
    $pdo->rollBack();
}
check('An evaluator cannot enter two marks for one evaluation (unique key)', $refused);

// Email goes through the outbox
$count = static function () use ($pdo): int {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM email_outbox');
    $stmt->execute();
    return (int) $stmt->fetchColumn();
};
$before = $count();
$pdo->beginTransaction();
queue_email('tests@example.test', 'Test subject', 'Test body');
$during = $count();
$pdo->rollBack();
check('queue_email adds one row to email_outbox', $during === $before + 1 && $count() === $before);

// Results
check('A missing group has no publishable result', result_summary($pdo, 999999)['ready'] === false);

echo PHP_EOL . 'Passed: ' . $passed . '  Failed: ' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);