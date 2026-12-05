<?php

function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function url($page, $params = [])
{
    $link = BASE_URL . '/index.php?page=' . $page;
    foreach ($params as $key => $value) {
        $link .= '&' . $key . '=' . urlencode($value);
    }
    return $link;
}

function redirect($page, $params = [], $anchor = '')
{
    header('Location: ' . url($page, $params) . $anchor);
    exit;
}

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function current_user()
{
    return $_SESSION['user'] ?? null;
}

function flash($message)
{
    $_SESSION['flash'] = $message;
}

function get_flash()
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function require_role($roles)
{
    $user = current_user();

    if (!$user) {
        redirect('login');
    }

    if (!in_array($user['role'], $roles)) {
        exit('Access denied.');
    }

    return $user;
}

function home_page($role)
{
    $pages = ['Waiter' => 'tables', 'Kitchen' => 'kitchen', 'Cashier' => 'tables', 'Owner' => 'menu'];
    return $pages[$role] ?? 'login';
}

function money($amount)
{
    return '₱' . number_format($amount, 2);
}

function clock($seconds)
{
    return sprintf('%02d:%02d', floor($seconds / 60), $seconds % 60);
}

function ticket_state($seconds)
{
    $minutes = $seconds / 60;
    if ($minutes < 10) {
        return ['On time', 'ok', '#6E9E78'];
    }
    if ($minutes < 20) {
        return ['Hurry', 'warn', '#E9B949'];
    }
    return ['Late', 'late', '#E07A5F'];
}

function art($category)
{
    $looks = [
        'Sushi' => ['nigiri', '#FBDCCF'],
        'Japanese' => ['bowl', '#FBEFC0'],
        'Korean' => ['bowl', '#CFE3D3'],
        'Italian' => ['plate', '#E8E5DE'],
        'Filipino' => ['plate', '#FBEFC0'],
        'Drinks' => ['cup', '#CFE3D3'],
    ];
    [$symbol, $color] = $looks[$category] ?? ['plate', '#E8E5DE'];
    return '<div class="art" style="background:' . $color . '"><svg width="56" height="56" viewBox="0 0 64 64" aria-hidden="true"><use href="#' . $symbol . '"/></svg></div>';
}

function seats_svg($guests)
{
    $dots = '';
    for ($i = 0; $i < 4; $i++) {
        $angle = deg2rad($i * 90 + 45);
        $x = round(32 + 24 * cos($angle), 1);
        $y = round(32 + 24 * sin($angle), 1);
        if ($i < $guests) {
            $dots .= '<circle cx="' . $x . '" cy="' . $y . '" r="6" fill="#1B1D1F"/>';
        } else {
            $dots .= '<circle cx="' . $x . '" cy="' . $y . '" r="6" fill="none" stroke="#1B1D1F" stroke-opacity=".4" stroke-width="2.5"/>';
        }
    }
    return '<svg class="seats" width="52" height="52" viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="14" fill="#fff" fill-opacity=".8" stroke="#1B1D1F" stroke-opacity=".25" stroke-width="2"/>' . $dots . '</svg>';
}

function render($view, $data = [], $layout = 'staff')
{
    extract($data);
    $staffPage = ($layout == 'staff');
    if ($staffPage) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
    $pageTitle = $pageTitle ?? 'Lanay';
    include __DIR__ . '/../views/layout/header.php';
    include __DIR__ . '/../views/' . $view . '.php';
    include __DIR__ . '/../views/layout/footer.php';
}
