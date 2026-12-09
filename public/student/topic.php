<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('student');
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT g.id, g.name
     FROM group_members m
     JOIN project_groups g ON g.id = m.group_id
     WHERE m.student_id = ?'
);
$stmt->execute([$user['id']]);
$group = $stmt->fetch();

if (!$group) {
    flash('warning', 'Join or create a group before submitting a topic.');
    redirect('/student/group.php');
}

$stmt = $pdo->prepare(
    'SELECT id, title, abstract, status, decision_reason, decided_at
     FROM topics WHERE group_id = ?'
);
$stmt->execute([$group['id']]);
$topic = $stmt->fetch();

// Only a new topic, a draft, or one returned for changes can be submitted.
$editable = !$topic || in_array($topic['status'], ['draft', 'changes_requested'], true);

$form = [
    'title'    => $topic['title'] ?? '',
    'abstract' => $topic['abstract'] ?? '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['title'] = trim((string) ($_POST['title'] ?? ''));
    $form['abstract'] = trim((string) ($_POST['abstract'] ?? ''));

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if (!$editable) {
        $errors[] = 'This topic can no longer be changed.';
    }
    if ($form['title'] === '') {
        $errors[] = 'Title is required.';
    } elseif (mb_strlen($form['title']) > 200) {
        $errors[] = 'Title must be 200 characters or fewer.';
    }
    if (mb_strlen($form['abstract']) < 30) {
        $errors[] = 'Please write an abstract of at least 30 characters.';
    } elseif (mb_strlen($form['abstract']) > 5000) {
        $errors[] = 'The abstract must be 5000 characters or fewer.';
    }

    if (!$errors) {
        try {
            if ($topic) {
                $stmt = $pdo->prepare(
                    'UPDATE topics
                     SET title = ?, abstract = ?, status = ?, submitted_at = NOW()
                     WHERE id = ? AND status IN (?, ?)'
                );
                $stmt->execute([
                    $form['title'], $form['abstract'], 'pending',
                    $topic['id'], 'draft', 'changes_requested',
                ]);
                if ($stmt->rowCount() !== 1) {
                    $errors[] = 'This topic can no longer be changed.';
                }
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO topics (group_id, title, abstract, status, submitted_at)
                     VALUES (?, ?, ?, ?, NOW())'
                );
                $stmt->execute([$group['id'], $form['title'], $form['abstract'], 'pending']);
            }

            if (!$errors) {
                flash('success', 'Topic submitted. The committee will review it.');
                redirect('/student/topic.php');
            }
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $errors[] = 'Your group has already submitted a topic.';
            } else {
                throw $ex;
            }
        }
    }
}

$statusLabel = $topic ? ucfirst(str_replace('_', ' ', $topic['status'])) : 'Not submitted';

page_top('My topic');
?>
<h1 class="h3">My topic</h1>
<p class="text-muted">Group: <?= e($group['name']) ?></p>

<?php if ($topic): ?>
  <p>Status: <span class="badge text-bg-secondary"><?= e($statusLabel) ?></span></p>
  <?php if (in_array($topic['status'], ['changes_requested', 'rejected'], true) && $topic['decision_reason']): ?>
    <div class="alert alert-warning">
      <strong>Committee feedback:</strong> <?= e($topic['decision_reason']) ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <ul class="mb-0">
      <?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<?php if ($editable): ?>
  <form method="post" novalidate style="max-width: 720px;">
    <?= csrf_field() ?>
    <div class="mb-3">
      <label class="form-label" for="title">Title</label>
      <input class="form-control" id="title" name="title" maxlength="200" value="<?= e($form['title']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label" for="abstract">Abstract</label>
      <textarea class="form-control" id="abstract" name="abstract" rows="7"><?= e($form['abstract']) ?></textarea>
    </div>
    <button class="btn btn-primary" type="submit">
      <?= $topic ? 'Resubmit topic' : 'Submit topic' ?>
    </button>
  </form>
<?php else: ?>
  <div class="card" style="max-width: 720px;"><div class="card-body">
    <h2 class="h5"><?= e($topic['title']) ?></h2>
    <p class="mb-0" style="white-space: pre-wrap;"><?= e($topic['abstract']) ?></p>
  </div></div>
<?php endif; ?>
<?php page_bottom(); ?>