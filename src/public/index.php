<?php

declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../core/Autoloader.php';

use Core\Autoloader;
use Core\Router;
use App\Controllers\ContohController;

Autoloader::register(__DIR__ . '/..');

$router = new Router();
$router->get('/', [ContohController::class, 'index']);
$router->get('/produk/{id}', [ContohController::class, 'detail']);
$router->get('/produk/create', [ProdukController::class, 'create']);


$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);
