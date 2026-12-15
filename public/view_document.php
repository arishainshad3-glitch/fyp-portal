<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = require_login();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    abort(404, 'Document not found.');
}

$doc = find_document_for_user(db(), $user, $id);
if ($doc === null) {
    abort(404, 'Document not found.');
}

$isPdf = $doc['mime_type'] === 'application/pdf';
$backLink = $user['role'] === 'student' ? '/student/documents.php' : '/documents.php';

page_top('View document');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 mb-0"><?= e($doc['original_name']) ?></h1>
    <span class="text-muted small">
      <?= e($doc['group_name']) ?> &middot;
      <?= e(ucfirst(str_replace('_', ' ', $doc['kind']))) ?> &middot;
      Version <?= (int) $doc['version'] ?> &middot;
      <?= e((string) $doc['uploaded_at']) ?>
    </span>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= e($backLink) ?>"><i class="bi bi-arrow-left"></i> Back</a>
    <a class="btn btn-outline-primary" href="/download.php?id=<?= (int) $doc['id'] ?>"><i class="bi bi-download"></i> Download</a>
  </div>
</div>

<?php if ($isPdf): ?>
  <iframe class="doc-frame" title="<?= e($doc['original_name']) ?>"
          src="/download.php?id=<?= (int) $doc['id'] ?>&amp;inline=1"></iframe>
<?php else: ?>
  <div class="alert alert-info">
    A browser cannot display this type of file. Use <strong>Download</strong> to open it in Word, PowerPoint or an archive program.
  </div>
<?php endif; ?>
<?php page_bottom(); ?>