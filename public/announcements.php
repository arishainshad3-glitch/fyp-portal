<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = require_login();
$pdo = db();
$isCommittee = $user['role'] === 'committee';

$stmt = $pdo->prepare('SELECT id, name FROM batches ORDER BY starts_on DESC');
$stmt->execute();
$batches = array_column($stmt->fetchAll(), 'name', 'id');

$form = ['title' => '', 'body' => '', 'batch_id' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isCommittee) {
        abort(403, 'Only the committee can post announcements.');
    }

    foreach (array_keys($form) as $field) {
        $form[$field] = trim((string) ($_POST[$field] ?? ''));
    }

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if ($form['title'] === '') {
        $errors[] = 'Title is required.';
    } elseif (mb_strlen($form['title']) > 160) {
        $errors[] = 'Title must be 160 characters or fewer.';
    }
    if ($form['body'] === '') {
        $errors[] = 'Message is required.';
    } elseif (mb_strlen($form['body']) > 5000) {
        $errors[] = 'Message must be 5000 characters or fewer.';
    }

    $batchId = null;
    if ($form['batch_id'] !== '') {
        $value = filter_var($form['batch_id'], FILTER_VALIDATE_INT);
        if ($value === false || !isset($batches[$value])) {
            $errors[] = 'Choose a valid batch.';
        } else {
            $batchId = $value;
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO announcements (batch_id, title, body, created_by) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$batchId, $form['title'], $form['body'], $user['id']]);

            // Tell the students who can see it: one batch, or everyone.
            $message = 'New announcement: ' . $form['title'];
            if ($batchId === null) {
                $stmt = $pdo->prepare(
                    'INSERT INTO notifications (user_id, message, link)
                     SELECT id, ?, ? FROM users WHERE role = ? AND is_active = 1'
                );
                $stmt->execute([mb_substr($message, 0, 255), '/announcements.php', 'student']);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO notifications (user_id, message, link)
                     SELECT id, ?, ? FROM users WHERE role = ? AND is_active = 1 AND batch_id = ?'
                );
                $stmt->execute([mb_substr($message, 0, 255), '/announcements.php', 'student', $batchId]);
            }

            $pdo->commit();
            flash('success', 'Announcement posted.');
            redirect('/announcements.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }
}

// Students see their batch and general announcements; staff see everything.
if ($user['batch_id'] !== null) {
    $stmt = $pdo->prepare(
        'SELECT a.title, a.body, a.created_at, b.name AS batch, u.name AS author
         FROM announcements a
         LEFT JOIN batches b ON b.id = a.batch_id
         JOIN users u ON u.id = a.created_by
         WHERE a.batch_id IS NULL OR a.batch_id = ?
         ORDER BY a.created_at DESC
         LIMIT 50'
    );
    $stmt->execute([$user['batch_id']]);
} else {
    $stmt = $pdo->prepare(
        'SELECT a.title, a.body, a.created_at, b.name AS batch, u.name AS author
         FROM announcements a
         LEFT JOIN batches b ON b.id = a.batch_id
         JOIN users u ON u.id = a.created_by
         ORDER BY a.created_at DESC
         LIMIT 50'
    );
    $stmt->execute();
}
$announcements = $stmt->fetchAll();

page_top('Announcements');
?>
<h1 class="h3">Announcements</h1>

<?php if ($isCommittee): ?>
  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <ul class="mb-0">
        <?php foreach ($errors as $error): ?>
          <li><?= e($error) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="card mb-4"><div class="card-body">
    <h2 class="h5 mb-3">Post an announcement</h2>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="title">Title</label>
        <input class="form-control" id="title" name="title" maxlength="160" value="<?= e($form['title']) ?>">
      </div>
      <div class="mb-3">
        <label class="form-label" for="body">Message</label>
        <textarea class="form-control" id="body" name="body" rows="4"><?= e($form['body']) ?></textarea>
      </div>
      <div class="mb-3" style="max-width: 320px;">
        <label class="form-label" for="batch_id">Send to</label>
        <select class="form-select" id="batch_id" name="batch_id">
          <option value="">Everyone</option>
          <?php foreach ($batches as $id => $name): ?>
            <option value="<?= (int) $id ?>" <?= $form['batch_id'] === (string) $id ? 'selected' : '' ?>><?= e($name) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn btn-primary" type="submit">Post</button>
    </form>
  </div></div>
<?php endif; ?>

<?php foreach ($announcements as $row): ?>
  <div class="card mb-3"><div class="card-body">
    <h2 class="h5 mb-1"><?= e($row['title']) ?></h2>
    <p class="text-muted small mb-2">
      <?= e($row['author']) ?> &middot; <?= e((string) $row['created_at']) ?> &middot;
      <?= e($row['batch'] ?? 'Everyone') ?>
    </p>
    <p class="mb-0" style="white-space: pre-wrap;"><?= e($row['body']) ?></p>
  </div></div>
<?php endforeach; ?>
<?php if (!$announcements): ?>
  <p class="text-muted">No announcements yet.</p>
<?php endif; ?>
<?php page_bottom(); ?>