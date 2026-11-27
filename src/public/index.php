<?php

declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../core/Autoloader.php';

use Core\Autoloader;

echo __DIR__ . '/..';

Autoloader::register(__DIR__ . '/..');

use App\Models\Model;

$p = new Model();