<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('student');
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT g.id, g.name, g.batch_id
     FROM group_members m
     JOIN project_groups g ON g.id = m.group_id
     WHERE m.student_id = ?'
);
$stmt->execute([$user['id']]);
$group = $stmt->fetch();

if (!$group) {
    flash('warning', 'Join or create a group before uploading documents.');
    redirect('/student/group.php');
}

$kinds = [
    'proposal' => 'Proposal', 'srs' => 'SRS', 'mid_report' => 'Mid report',
    'final_report' => 'Final report', 'slides' => 'Slides', 'code' => 'Source code',
];

// Allowed extensions and the real content types finfo may report for them.
$allowed = [
    'pdf'  => ['application/pdf'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
    'zip'  => ['application/zip', 'application/x-zip-compressed'],
];
$maxBytes = 10 * 1024 * 1024;
$uploadDir = dirname(__DIR__, 2) . '/storage/uploads';

$uploadErrors = [
    UPLOAD_ERR_INI_SIZE   => 'The file is larger than the server allows.',
    UPLOAD_ERR_FORM_SIZE  => 'The file is too large.',
    UPLOAD_ERR_PARTIAL    => 'The upload was interrupted. Please try again.',
    UPLOAD_ERR_NO_FILE    => 'Choose a file to upload.',
    UPLOAD_ERR_NO_TMP_DIR => 'The server has no temporary folder for uploads.',
    UPLOAD_ERR_CANT_WRITE => 'The server could not write the file.',
    UPLOAD_ERR_EXTENSION  => 'A server extension stopped the upload.',
];

$errors = [];
$kind = 'proposal';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kind = (string) ($_POST['kind'] ?? '');
    $file = $_FILES['document'] ?? null;
    $original = '';
    $ext = '';
    $mime = '';

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if (!isset($kinds[$kind])) {
        $errors[] = 'Choose what you are uploading.';
    }

    if (!is_array($file)) {
        $errors[] = 'Choose a file to upload.';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = $uploadErrors[$file['error']] ?? 'The upload failed.';
    } elseif (!is_uploaded_file($file['tmp_name'])) {
        $errors[] = 'The upload failed.';
    } elseif ($file['size'] < 1 || $file['size'] > $maxBytes) {
        $errors[] = 'The file must be between 1 byte and 10 MB.';
    } else {
        $original = basename(str_replace('\\', '/', (string) $file['name']));
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));

        if (!isset($allowed[$ext])) {
            $errors[] = 'Only PDF, DOCX, PPTX and ZIP files are accepted.';
        } else {
            // Check the real content, not the name the browser sent.
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file($file['tmp_name']);
            if (!in_array($mime, $allowed[$ext], true)) {
                $errors[] = 'The file content does not match its extension.';
            }
        }
    }

    if (!$errors) {
        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $target = $uploadDir . '/' . $storedName;
        $moved = false;

        try {
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
                throw new RuntimeException('The upload folder could not be created.');
            }

            $pdo->beginTransaction();

            // Every upload is a new version; older versions are kept.
            $stmt = $pdo->prepare(
                'SELECT COALESCE(MAX(version), 0) FROM documents WHERE group_id = ? AND kind = ? FOR UPDATE'
            );
            $stmt->execute([$group['id'], $kind]);
            $version = (int) $stmt->fetchColumn() + 1;

            // Late means after the batch deadline for this kind of document.
            $stmt = $pdo->prepare('SELECT NOW() > due_at FROM deadlines WHERE batch_id = ? AND kind = ?');
            $stmt->execute([$group['batch_id'], $kind]);
            $isLate = (int) $stmt->fetchColumn();

            $stmt = $pdo->prepare(
                'INSERT INTO documents
                    (group_id, kind, version, original_name, stored_name, mime_type, size_bytes, is_late, uploaded_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $group['id'], $kind, $version, mb_substr($original, 0, 255), $storedName,
                $mime, (int) $file['size'], $isLate, $user['id'],
            ]);

            if (!move_uploaded_file($file['tmp_name'], $target)) {
                throw new RuntimeException('The file could not be saved.');
            }
            $moved = true;

            $pdo->commit();
            flash('success', $isLate === 1
                ? 'Uploaded as version ' . $version . '. It arrived after the deadline, so it is marked late.'
                : 'Uploaded as version ' . $version . '.');
            redirect('/student/documents.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($moved && is_file($target)) {
                unlink($target);
            }
            $errors[] = 'The document could not be saved. Please try again.';
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($moved && is_file($target)) {
                unlink($target);
            }
            $errors[] = $ex->getMessage();
        }
    }
}

$stmt = $pdo->prepare(
    'SELECT d.id, d.kind, d.version, d.original_name, d.size_bytes, d.is_late, d.uploaded_at, u.name AS uploader
     FROM documents d
     JOIN users u ON u.id = d.uploaded_by
     WHERE d.group_id = ?
     ORDER BY d.kind, d.version DESC'
);
$stmt->execute([$group['id']]);
$documents = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT kind, title, due_at FROM deadlines WHERE batch_id = ? ORDER BY due_at');
$stmt->execute([$group['batch_id']]);
$deadlines = $stmt->fetchAll();

page_top('Documents');
?>
<h1 class="h3">Documents</h1>
<p class="text-muted">Group: <?= e($group['name']) ?></p>

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <ul class="mb-0">
      <?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="row g-4 mb-4">
  <div class="col-lg-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h5 mb-3">Upload a document</h2>
      <form method="post" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label" for="kind">What is it?</label>
          <select class="form-select" id="kind" name="kind">
            <?php foreach ($kinds as $key => $label): ?>
              <option value="<?= e($key) ?>" <?= $kind === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label" for="document">File (PDF, DOCX, PPTX or ZIP, up to 10 MB)</label>
          <input class="form-control" type="file" id="document" name="document"
                 accept=".pdf,.docx,.pptx,.zip">
        </div>
        <button class="btn btn-primary" type="submit">Upload</button>
      </form>
    </div></div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h5 mb-3">Deadlines</h2>
      <table class="table mb-0">
        <thead><tr><th>What</th><th>Due</th></tr></thead>
        <tbody>
        <?php foreach ($deadlines as $row): ?>
          <tr>
            <td><?= e($row['title']) ?></td>
            <td><?= e((string) $row['due_at']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$deadlines): ?>
          <tr><td colspan="2" class="text-muted">No deadlines set yet.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div></div>
  </div>
</div>

<h2 class="h5">Uploaded documents</h2>
<div class="table-responsive">
<table class="table align-middle">
  <thead><tr><th>Type</th><th>Version</th><th>File</th><th>Size</th><th>Uploaded</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($documents as $row): ?>
    <tr>
      <td><?= e($kinds[$row['kind']] ?? $row['kind']) ?></td>
      <td>v<?= (int) $row['version'] ?>
        <?php if ((int) $row['is_late'] === 1): ?><span class="badge text-bg-warning">Late</span><?php endif; ?>
      </td>
      <td><?= e($row['original_name']) ?></td>
      <td><?= number_format($row['size_bytes'] / 1024, 0) ?> KB</td>
      <td><?= e($row['uploader']) ?> &middot; <?= e((string) $row['uploaded_at']) ?></td>
      <td class="text-end">
        <a class="btn btn-sm btn-primary" href="/view_document.php?id=<?= (int) $row['id'] ?>">View</a>
        <a class="btn btn-sm btn-outline-primary" href="/download.php?id=<?= (int) $row['id'] ?>">Download</a>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$documents): ?>
    <tr><td colspan="6" class="text-muted">Nothing uploaded yet.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
<?php page_bottom(); ?>