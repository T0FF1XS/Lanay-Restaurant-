<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    \App\Core\Session::start();
    (new \App\Core\Router())->dispatch(database());
} catch (PDOException $error) {
    error_log('Lanay API database failure: ' . $error->getMessage());
    fail('The database request could not be completed.', 500);
} catch (Throwable $error) {
    error_log('Lanay API failure: ' . $error->getMessage());
    fail('The request could not be completed.', 500);
}
