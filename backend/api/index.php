<?php
declare(strict_types=1);
use DK\Api;
use DK\AuthController;
use DK\ContentController;
use DK\InteractionController;
use DK\UploadController;
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/src/AuthController.php';
require_once __DIR__ . '/src/ContentController.php';
require_once __DIR__ . '/src/InteractionController.php';
require_once __DIR__ . '/src/UploadController.php';
try {
    $method = Api::method();
    $parts = Api::requestPath() === '' ? [] : explode('/', Api::requestPath());
    if (($parts[0] ?? '') === 'auth') {
        $action = $parts[1] ?? '';
        if ($method === 'GET' && $action === 'csrf') AuthController::csrf();
        if ($method === 'GET' && $action === 'me') AuthController::me();
        if ($method === 'POST' && $action === 'login') AuthController::login(Api::body());
        if ($method === 'POST' && $action === 'logout') AuthController::logout();
        Api::fail('Endpoint not found.', 404);
    }
    if (($parts[0] ?? '') === 'admin') {
        Api::requireAdmin();
        // Require CSRF for every state-changing admin endpoint.
        if ($method !== 'GET') Api::requireCsrf();
        $resource = $parts[1] ?? '';
        $id = isset($parts[2]) && ctype_digit($parts[2]) ? (int)$parts[2] : null;
        if ($resource === 'projects') {
            if ($method === 'GET' && $id === null) ContentController::listAdmin('projects');
            if ($method === 'GET' && $id !== null) ContentController::readAdmin('projects', $id);
            if ($method === 'POST' && $id === null) ContentController::save('projects', null, Api::body());
            if (in_array($method, ['PUT','PATCH'], true) && $id !== null) ContentController::save('projects', $id, Api::body());
            if ($method === 'DELETE' && $id !== null) ContentController::delete('projects', $id);
        }
        if ($resource === 'posts') {
            if ($method === 'GET' && $id === null) ContentController::listAdmin('posts');
            if ($method === 'GET' && $id !== null) ContentController::readAdmin('posts', $id);
            if ($method === 'POST' && $id === null) ContentController::save('posts', null, Api::body());
            if (in_array($method, ['PUT','PATCH'], true) && $id !== null) ContentController::save('posts', $id, Api::body());
            if ($method === 'DELETE' && $id !== null) ContentController::delete('posts', $id);
        }
        if ($resource === 'comments') {
            if ($method === 'GET' && $id === null) InteractionController::adminComments();
            if (in_array($method, ['PATCH','PUT'], true) && $id !== null) InteractionController::moderate($id, Api::body());
            if ($method === 'DELETE' && $id !== null) InteractionController::deleteComment($id);
        }
        if ($resource === 'uploads' && $method === 'POST' && !isset($parts[2])) UploadController::upload();
        Api::fail('Endpoint not found.', 404);
    }
    if (($parts[0] ?? '') === 'projects') {
        if ($method === 'GET' && count($parts) === 1) ContentController::listPublic('projects');
        if ($method === 'GET' && count($parts) === 2) ContentController::readPublic('projects', $parts[1]);
    }
    if (($parts[0] ?? '') === 'posts') {
        if ($method === 'GET' && count($parts) === 1) ContentController::listPublic('posts');
        if ($method === 'GET' && count($parts) === 2) ContentController::readPublic('posts', $parts[1]);
        if (count($parts) === 3 && $parts[2] === 'likes') {
            if ($method === 'GET') InteractionController::likes($parts[1], false);
            if ($method === 'POST') InteractionController::likes($parts[1], true);
        }
        if (count($parts) === 3 && $parts[2] === 'comments') {
            if ($method === 'GET') InteractionController::comments($parts[1], false);
            if ($method === 'POST') InteractionController::comments($parts[1], true, Api::body());
        }
    }
    Api::fail('Endpoint not found.', 404);
} catch (Throwable $error) {
    Api::error($error);
}
