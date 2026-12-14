<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$basePath = dirname(__DIR__);

// cPanel's public_html is the web root while the Git checkout stays private
// under ~/repositories/gosmart. On local installs, use the normal project root.
if (! is_file($basePath.'/vendor/autoload.php')) {
    $basePath = dirname($basePath).'/repositories/gosmart';
}

require $basePath.'/vendor/autoload.php';

$app = require_once $basePath.'/bootstrap/app.php';

$app->handleRequest(Request::capture());
