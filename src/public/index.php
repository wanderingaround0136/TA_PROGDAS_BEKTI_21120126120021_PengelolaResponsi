<?php

declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../core/Autoloader.php';

use App\Controllers\AntreanController;
use Core\Autoloader;
use Core\Router;

Autoloader::register(__DIR__ . '/..');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$router = new Router();

$router->get('/', [AntreanController::class, 'index']);
$router->get('/rescheduele', [AntreanController::class, 'rescheduele']);
$router->post('/rescheduele', [AntreanController::class, 'rescheduelePost']);
$router->get('/reschedule', [AntreanController::class, 'rescheduele']);
$router->post('/reschedule', [AntreanController::class, 'rescheduelePost']);
$router->post('/tambah', [AntreanController::class, 'tambah']);
$router->post('/next', [AntreanController::class, 'next']);
$router->post('/selesai', [AntreanController::class, 'selesai']);
$router->post('/batal', [AntreanController::class, 'batal']);
$router->post('/reset', [AntreanController::class, 'reset']);

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);
