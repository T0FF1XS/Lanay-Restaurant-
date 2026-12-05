<?php
$title = 'Lanay Owner';
$station = 'owner';
$qr = true;
$extraHead = '<link rel="stylesheet" href="' . App\Core\View::asset('assets/vendor/leaflet/leaflet.css') . '" />'
    . '<link rel="stylesheet" href="' . App\Core\View::asset('assets/css/driver.css') . '" />'
    . '<script src="' . App\Core\View::asset('assets/vendor/leaflet/leaflet.js') . '"></script>';
$beforeStation = '<script src="' . App\Core\View::asset('assets/js/deliverymap.js') . '"></script>';
require __DIR__ . '/layout/head.php';
require __DIR__ . '/layout/staff-scripts.php';
