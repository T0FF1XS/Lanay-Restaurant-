<?php
declare(strict_types=1);

namespace App\Core;

use App\Controllers\AuthController;
use App\Controllers\BootstrapController;
use App\Controllers\CashierController;
use App\Controllers\CustomerController;
use App\Controllers\DriverController;
use App\Controllers\KitchenController;
use App\Controllers\OrderController;
use App\Controllers\OwnerController;
use App\Controllers\StockController;
use PDO;

final class Router
{
    /** @var array<string, array{0: class-string, 1: string, 2: bool}> */
    private const ROUTES = [
        'GET session' => [AuthController::class, 'session', true],
        'POST login' => [AuthController::class, 'login', true],
        'POST login-pin' => [AuthController::class, 'loginPin', true],
        'POST logout' => [AuthController::class, 'logout', false],

        'GET bootstrap' => [BootstrapController::class, 'bootstrap', true],

        'POST order' => [OrderController::class, 'order', true],
        'POST cancel-order' => [OrderController::class, 'cancelPublic', true],
        'POST status' => [OrderController::class, 'status', false],
        'POST move' => [OrderController::class, 'move', false],
        'POST close-calls' => [OrderController::class, 'closeCalls', false],

        'POST call' => [CustomerController::class, 'call', true],
        'POST bill' => [CustomerController::class, 'bill', true],
        'POST feedback' => [CustomerController::class, 'feedback', true],
        'POST customer-delivery' => [CustomerController::class, 'customerDelivery', true],
        'POST catering-inquiry' => [CustomerController::class, 'cateringInquiry', true],
        'POST delivery-request-status' => [CustomerController::class, 'deliveryRequestStatus', false],
        'POST customer-request-data' => [CustomerController::class, 'requestData', true],
        'POST customer-request-reply' => [CustomerController::class, 'requestReply', true],
        'POST customer-request-message' => [OwnerController::class, 'requestMessage', false],
        'POST catering-inquiry-update' => [OwnerController::class, 'cateringUpdate', false],

        'POST menu-update' => [KitchenController::class, 'menuUpdate', false],
        'POST menu-create' => [OwnerController::class, 'menuCreate', false],

        'POST payment' => [CashierController::class, 'payment', false],
        'POST refund' => [CashierController::class, 'refund', false],
        'POST void' => [CashierController::class, 'voidOrder', false],
        'POST shift-close' => [CashierController::class, 'shiftClose', false],

        'POST stock-add' => [StockController::class, 'stockAdd', false],
        'POST waste' => [StockController::class, 'waste', false],
        'POST stock-minimum' => [StockController::class, 'stockMinimum', false],
        'POST recipe-set' => [StockController::class, 'recipeSet', false],

        'POST setting' => [OwnerController::class, 'setting', false],
        'POST staff-create' => [OwnerController::class, 'staffCreate', false],
        'POST staff-pin' => [OwnerController::class, 'staffPin', false],
        'POST delivery-status' => [OwnerController::class, 'deliveryStatus', false],
        'POST delivery-create' => [OwnerController::class, 'deliveryCreate', false],

        'POST driver-board' => [DriverController::class, 'board', false],
        'POST driver-pickup' => [DriverController::class, 'pickUp', false],
        'POST driver-deliver' => [DriverController::class, 'deliver', false],
        'POST driver-release' => [DriverController::class, 'release', false],
        'POST driver-destination' => [DriverController::class, 'destination', false],
        'POST driver-location' => [DriverController::class, 'location', false],
        'POST delivery-track' => [DriverController::class, 'track', false],
        'POST catering-create' => [OwnerController::class, 'cateringCreate', false],
    ];

    public function dispatch(PDO $db): void
    {
        $method = Request::method();
        $action = Request::action();
        $key = $method . ' ' . $action;

        if (!isset(self::ROUTES[$key])) {
            if ($method === 'GET' && isset(self::ROUTES['POST ' . $action])) {
                Response::fail('Method not allowed.', 405);
            }
            if ($method === 'POST' && isset(self::ROUTES['GET ' . $action])) {
                // Matches the original front controller: staff-only actions fail
                // authentication first, then report an unknown action.
                Session::requireRole('waiter', 'kitchen', 'cashier', 'owner', 'driver');
                Session::requireCsrf();
            }
            Response::fail('Unknown API action.', 404);
        }

        [$class, $methodName, $isPublic] = self::ROUTES[$key];
        if (!$isPublic) {
            Session::requireRole('waiter', 'kitchen', 'cashier', 'owner', 'driver');
            Session::requireCsrf();
        }

        /** @var \App\Controllers\Controller $controller */
        $controller = new $class($db);
        $controller->{$methodName}();
    }
}
