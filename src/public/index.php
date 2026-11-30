<?php

declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../core/Autoloader.php';

use App\Controllers\AsprakController;
use App\Controllers\PublicController;
use Core\Autoloader;
use Core\Env;
use Core\Router;

Autoloader::register(__DIR__ . '/..');
Env::load(__DIR__ . '/../.env');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$router = new Router();

// Rute Publik / Praktikan
$router->get('/', [PublicController::class, 'index']);
$router->get('/ajukan', [PublicController::class, 'form']);
$router->post('/ajukan', [PublicController::class, 'submit']);

// Rute Autentikasi Asprak
$router->get('/asprak/login', [AsprakController::class, 'loginForm']);
$router->post('/asprak/login', [AsprakController::class, 'login']);
$router->post('/asprak/logout', [AsprakController::class, 'logout']);

// Rute Panel Asprak
$router->get('/asprak', [AsprakController::class, 'dashboard']);
$router->post('/asprak/sesi/buka', [AsprakController::class, 'bukaSesi']);
$router->post('/asprak/sesi/tutup', [AsprakController::class, 'tutupSesi']);
$router->post('/asprak/sesi/reset', [AsprakController::class, 'resetSesi']);
$router->post('/asprak/pengajuan/{id}/review', [AsprakController::class, 'reviewPengajuan']);
$router->post('/asprak/antrean/konfirmasi', [AsprakController::class, 'konfirmasiJadwal']);
$router->post('/asprak/antrean/next', [AsprakController::class, 'panggilBerikutnya']);
$router->post('/asprak/antrean/selesai', [AsprakController::class, 'tandaiSelesai']);
$router->post('/asprak/antrean/batal', [AsprakController::class, 'tandaiBatal']);

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);
