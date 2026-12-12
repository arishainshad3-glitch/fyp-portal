<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

require_role('admin', 'committee');

page_top('Reports');
?>
<h1 class="h3">Reports</h1>
<div class="list-group" style="max-width: 520px;">
  <a class="list-group-item list-group-item-action" href="/reports/progress.php" target="_blank">
    Batch progress (PDF)
    <span class="d-block text-muted small">Every group with its supervisor, topic, logs and documents.</span>
  </a>
  <a class="list-group-item list-group-item-action" href="/reports/results.php" target="_blank">
    Result sheet (PDF)
    <span class="d-block text-muted small">Totals and grades, with publication status.</span>
  </a>
</div>
<?php page_bottom(); ?>