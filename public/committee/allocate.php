<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('committee');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $groupId = filter_var($_POST['group_id'] ?? '', FILTER_VALIDATE_INT);
    $supervisorId = filter_var($_POST['supervisor_id'] ?? '', FILTER_VALIDATE_INT);

    if (!csrf_valid() || $groupId === false || $groupId < 1 || $supervisorId === false || $supervisorId < 1) {
        flash('danger', 'Choose a supervisor and try again.');
        redirect('/committee/allocate.php');
    }

    try {
        $pdo->beginTransaction();

        // Lock the supervisor so two allocations cannot both take the last place.
        $stmt = $pdo->prepare(
            'SELECT id, name, max_groups FROM users
             WHERE id = ? AND role = ? AND is_active = 1 FOR UPDATE'
        );
        $stmt->execute([$supervisorId, 'supervisor']);
        $supervisor = $stmt->fetch();
        if (!$supervisor) {
            throw new RuntimeException('That supervisor was not found.');
        }

        $stmt = $pdo->prepare('SELECT id FROM project_groups WHERE id = ? FOR UPDATE');
        $stmt->execute([$groupId]);
        if (!$stmt->fetch()) {
            throw new RuntimeException('That group was not found.');
        }

        // Groups the supervisor already has, not counting this one.
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM project_groups WHERE supervisor_id = ? AND id <> ?');
        $stmt->execute([$supervisorId, $groupId]);
        $current = (int) $stmt->fetchColumn();
        $limit = (int) ($supervisor['max_groups'] ?? 0);

        if ($current >= $limit) {
            throw new RuntimeException(
                $supervisor['name'] . ' already supervises the maximum of ' . $limit . ' groups.'
            );
        }

        $stmt = $pdo->prepare(
            'UPDATE project_groups
             SET supervisor_id = ?, allocated_by = ?, allocated_at = NOW()
             WHERE id = ?'
        );
         $stmt->execute([$supervisorId, $user['id'], $groupId]);

        notify_group($groupId, 'Your group has been allocated a supervisor: ' . $supervisor['name'] . '.', '/student/group.php');
        notify($supervisorId, 'A group has been allocated to you.', '/supervisor/dashboard.php');

        $pdo->commit();
        flash('success', 'Supervisor allocated.');
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('danger', $ex->getMessage());
    } 

    redirect('/committee/allocate.php');
}

$stmt = $pdo->prepare(
    'SELECT u.id, u.name, u.max_groups, COUNT(g.id) AS load_count
     FROM users u
     LEFT JOIN project_groups g ON g.supervisor_id = u.id
     WHERE u.role = ? AND u.is_active = 1
     GROUP BY u.id, u.name, u.max_groups
     ORDER BY u.name'
);
$stmt->execute(['supervisor']);
$supervisors = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT g.id, g.name, b.name AS batch, g.supervisor_id, s.name AS supervisor
     FROM project_groups g
     JOIN batches b ON b.id = g.batch_id
     LEFT JOIN users s ON s.id = g.supervisor_id
     ORDER BY g.name'
);
$stmt->execute();
$groups = $stmt->fetchAll();

page_top('Supervisor allocation');
?>
<h1 class="h3">Supervisor allocation</h1>

<h2 class="h5">Supervisor workload</h2>
<table class="table mb-4" style="max-width: 520px;">
  <thead><tr><th>Supervisor</th><th>Groups</th></tr></thead>
  <tbody>
  <?php foreach ($supervisors as $row): ?>
    <tr>
      <td><?= e($row['name']) ?></td>
      <td><?= (int) $row['load_count'] ?> of <?= (int) $row['max_groups'] ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$supervisors): ?>
    <tr><td colspan="2" class="text-muted">No active supervisors.</td></tr>
  <?php endif; ?>
  </tbody>
</table>

<h2 class="h5">Groups</h2>
<div class="table-responsive">
<table class="table align-middle">
  <thead><tr><th>Group</th><th>Batch</th><th>Supervisor</th><th>Allocate</th></tr></thead>
  <tbody>
  <?php foreach ($groups as $row): ?>
    <tr>
      <td><?= e($row['name']) ?></td>
      <td><?= e($row['batch']) ?></td>
      <td><?= e($row['supervisor'] ?? 'Not allocated') ?></td>
      <td>
        <form method="post" class="d-flex gap-2">
          <?= csrf_field() ?>
          <input type="hidden" name="group_id" value="<?= (int) $row['id'] ?>">
          <select class="form-select form-select-sm" name="supervisor_id" aria-label="Supervisor">
            <?php foreach ($supervisors as $sup): ?>
              <option value="<?= (int) $sup['id'] ?>"
                <?= (int) $row['supervisor_id'] === (int) $sup['id'] ? 'selected' : '' ?>>
                <?= e($sup['name']) ?> (<?= (int) $sup['load_count'] ?>/<?= (int) $sup['max_groups'] ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn-sm btn-primary" type="submit">
            <?= $row['supervisor'] === null ? 'Allocate' : 'Change' ?>
          </button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$groups): ?>
    <tr><td colspan="4" class="text-muted">No groups yet.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
<?php page_bottom(); ?>