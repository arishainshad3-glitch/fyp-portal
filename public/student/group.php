<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('student');
$pdo = db();

// The student's current group, if any.
$stmt = $pdo->prepare(
    'SELECT g.id, g.name
     FROM group_members m
     JOIN project_groups g ON g.id = m.group_id
     WHERE m.student_id = ?'
);
$stmt->execute([$user['id']]);
$group = $stmt->fetch();

// The group size limit comes from the student's batch.
$stmt = $pdo->prepare('SELECT max_group_size FROM batches WHERE id = ?');
$stmt->execute([$user['batch_id'] ?? 0]);
$maxSize = (int) ($stmt->fetchColumn() ?: 0);

$errors = [];
$groupName = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } elseif ($group) {
        $errors[] = 'You are already in a group.';
    } elseif ($user['batch_id'] === null || $user['campus_id'] === null || $maxSize < 1) {
        $errors[] = 'Your account needs a campus and a batch. Please ask the admin.';
    } elseif ($action === 'create') {
        $groupName = trim((string) ($_POST['name'] ?? ''));

        if ($groupName === '') {
            $errors[] = 'Group name is required.';
        } elseif (mb_strlen($groupName) > 80) {
            $errors[] = 'Group name must be 80 characters or fewer.';
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    'INSERT INTO project_groups (batch_id, campus_id, name) VALUES (?, ?, ?)'
                );
                $stmt->execute([$user['batch_id'], $user['campus_id'], $groupName]);
                $newGroupId = (int) $pdo->lastInsertId();

                $stmt = $pdo->prepare('INSERT INTO group_members (group_id, student_id) VALUES (?, ?)');
                $stmt->execute([$newGroupId, $user['id']]);

                $pdo->commit();
                flash('success', 'Group created. You are its first member.');
                redirect('/student/group.php');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($ex->getCode() === '23000') {
                    $errors[] = 'That group name is already taken in your batch.';
                } else {
                    throw $ex;
                }
            }
        }
    } elseif ($action === 'join') {
        $targetId = filter_var($_POST['group_id'] ?? '', FILTER_VALIDATE_INT);

        if ($targetId === false || $targetId < 1) {
            $errors[] = 'Choose a group to join.';
        } else {
            try {
                $pdo->beginTransaction();

                // Lock the group row so two students cannot take the last place together.
                $stmt = $pdo->prepare(
                    'SELECT id, batch_id, campus_id FROM project_groups WHERE id = ? FOR UPDATE'
                );
                $stmt->execute([$targetId]);
                $target = $stmt->fetch();

                if (!$target
                    || (int) $target['batch_id'] !== (int) $user['batch_id']
                    || (int) $target['campus_id'] !== (int) $user['campus_id']) {
                    throw new RuntimeException('That group was not found.');
                }

                $stmt = $pdo->prepare('SELECT COUNT(*) FROM group_members WHERE group_id = ?');
                $stmt->execute([$targetId]);
                if ((int) $stmt->fetchColumn() >= $maxSize) {
                    throw new RuntimeException('This group is already full.');
                }

                $stmt = $pdo->prepare('INSERT INTO group_members (group_id, student_id) VALUES (?, ?)');
                $stmt->execute([$targetId, $user['id']]);

                $pdo->commit();
                flash('success', 'You joined the group.');
                redirect('/student/group.php');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($ex->getCode() === '23000') {
                    $errors[] = 'You are already in a group.';
                } else {
                    throw $ex;
                }
            } catch (RuntimeException $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = $ex->getMessage();
            }
        }
    }
}

// Reload the page data after any change.
$members = [];
$openGroups = [];

if ($group) {
    $stmt = $pdo->prepare(
        'SELECT u.name
         FROM group_members m
         JOIN users u ON u.id = m.student_id
         WHERE m.group_id = ?
         ORDER BY m.joined_at'
    );
    $stmt->execute([$group['id']]);
    $members = $stmt->fetchAll();
} elseif ($user['batch_id'] !== null && $user['campus_id'] !== null && $maxSize > 0) {
    $stmt = $pdo->prepare(
        'SELECT g.id, g.name, COUNT(m.student_id) AS members
         FROM project_groups g
         LEFT JOIN group_members m ON m.group_id = g.id
         WHERE g.batch_id = ? AND g.campus_id = ?
         GROUP BY g.id, g.name
         HAVING COUNT(m.student_id) < ?
         ORDER BY g.name'
    );
    $stmt->execute([$user['batch_id'], $user['campus_id'], $maxSize]);
    $openGroups = $stmt->fetchAll();
}

page_top('My group');
?>
<h1 class="h3">My group</h1>

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <ul class="mb-0">
      <?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<?php if ($group): ?>
  <div class="card" style="max-width: 520px;"><div class="card-body">
    <h2 class="h5"><?= e($group['name']) ?></h2>
    <p class="text-muted">Members (<?= count($members) ?> of <?= $maxSize ?>)</p>
    <ul class="mb-0">
      <?php foreach ($members as $member): ?>
        <li><?= e($member['name']) ?></li>
      <?php endforeach; ?>
    </ul>
  </div></div>
<?php else: ?>
  <div class="row g-4">
    <div class="col-lg-5">
      <div class="card h-100"><div class="card-body">
        <h2 class="h5 mb-3">Create a group</h2>
        <form method="post" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create">
          <div class="mb-3">
            <label class="form-label" for="name">Group name</label>
            <input class="form-control" id="name" name="name" maxlength="80" value="<?= e($groupName) ?>">
          </div>
          <button class="btn btn-primary" type="submit">Create group</button>
        </form>
      </div></div>
    </div>
    <div class="col-lg-7">
      <div class="card h-100"><div class="card-body">
        <h2 class="h5 mb-3">Or join an open group</h2>
        <?php if ($openGroups): ?>
          <table class="table align-middle mb-0">
            <thead><tr><th>Group</th><th>Members</th><th class="text-end"></th></tr></thead>
            <tbody>
            <?php foreach ($openGroups as $row): ?>
              <tr>
                <td><?= e($row['name']) ?></td>
                <td><?= (int) $row['members'] ?> of <?= $maxSize ?></td>
                <td class="text-end">
                  <form method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="join">
                    <input type="hidden" name="group_id" value="<?= (int) $row['id'] ?>">
                    <button class="btn btn-sm btn-outline-primary" type="submit">Join</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <p class="text-muted mb-0">No open groups right now. You can create one.</p>
        <?php endif; ?>
      </div></div>
    </div>
  </div>
<?php endif; ?>
<?php page_bottom(); ?>