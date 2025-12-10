<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Router;
use App\Controllers\ContactController;

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$router = new Router();

$router->get('/contacts', [ContactController::class, 'index']);
$router->get('/contacts/{id}', [ContactController::class, 'show']);
$router->post('/contacts', [ContactController::class, 'store']);
$router->put('/contacts/{id}', [ContactController::class, 'update']);
$router->delete('/contacts/{id}', [ContactController::class, 'destroy']);
$router->delete('/contacts/{id}/field/{field}', [ContactController::class, 'deleteField']);
$router->delete('/contacts/{id}/phones/{phoneId}', [ContactController::class, 'deletePhone']);

$router->dispatch();
