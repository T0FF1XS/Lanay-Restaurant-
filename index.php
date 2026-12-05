<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'bootstrap.php';

$page = (string)($_GET['page'] ?? 'home');
\App\Core\View::page($page);
