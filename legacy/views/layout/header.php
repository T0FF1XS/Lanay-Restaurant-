<?php

$user = current_user();
$role = $user['role'] ?? null;
$current = $_GET['page'] ?? 'home';

$menu = [
    ['tables', 'Tables', ['Waiter', 'Cashier', 'Owner']],
    ['kitchen', 'Kitchen', ['Kitchen', 'Owner']],
    ['menu', 'Menu', ['Kitchen', 'Owner']],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | Lanay</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Great+Vibes&display=swap">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
</head>
<body>

<div class="bgart" aria-hidden="true">
    <span class="ring"></span>
    <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="">
    <span class="wave"></span>
</div>

<?php include __DIR__ . '/symbols.php'; ?>

<main class="container position-relative pt-4 pb-5 mb-5">

<?php if ($staffPage && $user): ?>
<header class="d-flex flex-wrap align-items-center gap-3 mb-4">
    <img class="logo" src="<?= BASE_URL ?>/assets/images/logo.png" alt="Lanay Restaurant">
    <h1 class="page-title m-0"><?= e($pageTitle) ?></h1>
    <span class="badge rounded-pill bg-white text-dark fs-6 fw-semibold ms-auto px-3 py-2"><?= e($user['name']) ?></span>
    <a class="btn btn-outline-dark btn-sm" href="<?= url('logout') ?>">Sign out</a>
</header>
<?php endif; ?>

<?php if ($msg = get_flash()): ?>
    <div class="alert alert-dark rounded-4 fw-semibold"><?= e($msg) ?></div>
<?php endif; ?>
