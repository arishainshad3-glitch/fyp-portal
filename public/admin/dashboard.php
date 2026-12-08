<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('admin');

$stmt = db()->prepare(
    'SELECT role, COUNT(*) AS total, SUM(is_active) AS active
     FROM users GROUP BY role ORDER BY role'
);
$stmt->execute();
$counts = $stmt->fetchAll();

page_top('Admin dashboard');
?>
<h1 class="h3 mb-4">Welcome, <?= e($user['name']) ?></h1>

<div class="mb-4 d-flex flex-wrap gap-2">
  <a class="btn btn-primary" href="/admin/users.php">Manage accounts</a>
  <a class="btn btn-outline-primary" href="/campuses.php">Campuses</a>
  <a class="btn btn-outline-primary" href="/batches.php">Batches</a>
</div>

<h2 class="h5">Accounts by role</h2>
<table class="table table-striped" style="max-width: 480px;">
  <thead><tr><th>Role</th><th>Total</th><th>Active</th></tr></thead>
  <tbody>
  <?php foreach ($counts as $row): ?>
    <tr>
      <td><?= e(ucfirst($row['role'])) ?></td>
      <td><?= (int) $row['total'] ?></td>
      <td><?= (int) $row['active'] ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php page_bottom(); ?>