<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$appName = env('APP_NAME', 'FYP Portal') ?? 'FYP Portal';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-5">
        <h1 class="h3"><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="text-muted">Final Year Project management system.</p>
    </main>
</body>
</html>