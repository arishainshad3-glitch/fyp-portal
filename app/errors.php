<?php
declare(strict_types=1);

// One place for error settings. APP_ENV=local shows details, anything else hides them.
$isLocal = (string) env('APP_ENV', 'production') === 'local';
$logDir = dirname(__DIR__) . '/storage/logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}

ini_set('display_errors', $isLocal ? '1' : '0');
ini_set('display_startup_errors', $isLocal ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', $logDir . '/php-error.log');
error_reporting(E_ALL);

set_exception_handler(static function (Throwable $ex) use ($isLocal): void {
    error_log(sprintf('Uncaught %s: %s in %s:%d', get_class($ex), $ex->getMessage(), $ex->getFile(), $ex->getLine()));

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $ex->getMessage() . PHP_EOL);
        exit(1);
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Something went wrong</title></head>'
        . '<body style="font-family:sans-serif;max-width:560px;margin:15vh auto;padding:0 1rem">'
        . '<h1>Something went wrong</h1>'
        . '<p>The problem has been recorded. Please try again in a moment.</p>'
        . '<p><a href="/">Back to the portal</a></p>';
    if ($isLocal) {
        echo '<pre style="white-space:pre-wrap">'
            . htmlspecialchars($ex->getMessage() . "\n" . $ex->getTraceAsString(), ENT_QUOTES, 'UTF-8')
            . '</pre>';
    }
    echo '</body></html>';
    exit;
});