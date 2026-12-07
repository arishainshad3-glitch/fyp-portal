<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = current_user();
redirect($user !== null ? dashboard_path($user['role']) : '/login.php');