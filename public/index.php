<?php

    require_once __DIR__ . '/../http/Router.php';
    require_once __DIR__ . '/../middleware/ErrorMiddleware.php';
    require_once __DIR__ . '/../middleware/JsonBodyMiddleware.php';
    require_once __DIR__ . '/../middleware/AuthMiddleware.php';
    require_once __DIR__ . '/../middleware/PermissionMiddleware.php';
    require_once __DIR__ . '/../controller/AuthController.php';
    require_once __DIR__ . '/../controller/InstrumentoController.php';

    $router = new Router([
        new ErrorMiddleware(),
        new JsonBodyMiddleware(),
    ]);

    // Autenticação
    $router->post('/api/v1/auth/login', [AuthController::class, 'login']);
    $router->post('/api/v1/auth/logout', [AuthController::class, 'logout'], [
        new AuthMiddleware(),
    ]);
    $router->get('/api/v1/auth/me', [AuthController::class, 'me'], [
        new AuthMiddleware(),
    ]);

    // Instrumentos
    $router->get('/api/v1/instrumentos', [InstrumentoController::class, 'listar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('instrumentos.ler'),
    ]);

    $router->post('/api/v1/instrumentos', [InstrumentoController::class, 'criar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('instrumentos.criar'),
    ]);

    $router->put('/api/v1/instrumentos', [InstrumentoController::class, 'atualizar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('instrumentos.editar'),
    ]);

    $router->delete('/api/v1/instrumentos', [InstrumentoController::class, 'remover'], [
        new AuthMiddleware(),
        new PermissionMiddleware('instrumentos.remover'),
    ]);

    $router->dispatch(Request::fromGlobals())->send();
