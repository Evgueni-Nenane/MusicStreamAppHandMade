<?php

    require_once __DIR__ . '/../http/Router.php';
    require_once __DIR__ . '/../middleware/ErrorMiddleware.php';
    require_once __DIR__ . '/../middleware/JsonBodyMiddleware.php';
    require_once __DIR__ . '/../middleware/AuthMiddleware.php';
    require_once __DIR__ . '/../middleware/PermissionMiddleware.php';
    require_once __DIR__ . '/../controller/AuthController.php';
    require_once __DIR__ . '/../controller/InstrumentoController.php';
    require_once __DIR__ . '/../controller/GeneroController.php';
    require_once __DIR__ . '/../controller/ArtistaController.php';
    require_once __DIR__ . '/../controller/ProducaoController.php';
    require_once __DIR__ . '/../controller/DiscoController.php';
    require_once __DIR__ . '/../controller/FaixaController.php';
    require_once __DIR__ . '/../controller/UtilizadorController.php';
    require_once __DIR__ . '/../controller/PerfilController.php';
    require_once __DIR__ . '/../controller/LogsController.php';
    require_once __DIR__ . '/../controller/ContaController.php';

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

    // Géneros
    $router->get('/api/v1/generos', [GeneroController::class, 'listar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('generos.ler'),
    ]);
    $router->post('/api/v1/generos', [GeneroController::class, 'criar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('generos.criar'),
    ]);
    $router->put('/api/v1/generos', [GeneroController::class, 'atualizar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('generos.editar'),
    ]);
    $router->delete('/api/v1/generos', [GeneroController::class, 'remover'], [
        new AuthMiddleware(),
        new PermissionMiddleware('generos.remover'),
    ]);

    // Artistas: músicos, cantores e compositores (tipo na query/body)
    $router->get('/api/v1/artistas/opcoes', [ArtistaController::class, 'opcoes'], [
        new AuthMiddleware(),
        new PermissionMiddleware('artistas.ler'),
    ]);
    $router->get('/api/v1/artistas', [ArtistaController::class, 'listar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('artistas.ler'),
    ]);
    $router->post('/api/v1/artistas', [ArtistaController::class, 'criar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('artistas.criar'),
    ]);
    $router->put('/api/v1/artistas', [ArtistaController::class, 'atualizar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('artistas.editar'),
    ]);
    $router->delete('/api/v1/artistas', [ArtistaController::class, 'remover'], [
        new AuthMiddleware(),
        new PermissionMiddleware('artistas.remover'),
    ]);

    // Produção: produtores, gravadoras e editoras (tipo na query/body)
    $router->get('/api/v1/producao/opcoes', [ProducaoController::class, 'opcoes'], [
        new AuthMiddleware(),
        new PermissionMiddleware('producao.ler'),
    ]);
    $router->get('/api/v1/producao', [ProducaoController::class, 'listar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('producao.ler'),
    ]);
    $router->post('/api/v1/producao', [ProducaoController::class, 'criar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('producao.criar'),
    ]);
    $router->put('/api/v1/producao', [ProducaoController::class, 'atualizar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('producao.editar'),
    ]);
    $router->delete('/api/v1/producao', [ProducaoController::class, 'remover'], [
        new AuthMiddleware(),
        new PermissionMiddleware('producao.remover'),
    ]);

    // Discos
    $router->get('/api/v1/discos', [DiscoController::class, 'listar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('discos.ler'),
    ]);
    $router->get('/api/v1/discos/detalhe', [DiscoController::class, 'detalhe'], [
        new AuthMiddleware(),
        new PermissionMiddleware('discos.ler'),
    ]);
    $router->post('/api/v1/discos', [DiscoController::class, 'criar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('discos.criar'),
    ]);
    $router->put('/api/v1/discos', [DiscoController::class, 'atualizar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('discos.editar'),
    ]);
    $router->delete('/api/v1/discos', [DiscoController::class, 'remover'], [
        new AuthMiddleware(),
        new PermissionMiddleware('discos.remover'),
    ]);

    // Faixas
    $router->get('/api/v1/faixas', [FaixaController::class, 'listar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('faixas.ler'),
    ]);
    $router->get('/api/v1/faixas/detalhe', [FaixaController::class, 'detalhe'], [
        new AuthMiddleware(),
        new PermissionMiddleware('faixas.ler'),
    ]);
    $router->post('/api/v1/faixas', [FaixaController::class, 'criar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('faixas.criar'),
    ]);
    $router->put('/api/v1/faixas', [FaixaController::class, 'atualizar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('faixas.editar'),
    ]);
    $router->delete('/api/v1/faixas', [FaixaController::class, 'remover'], [
        new AuthMiddleware(),
        new PermissionMiddleware('faixas.remover'),
    ]);

    // Utilizadores
    $router->get('/api/v1/utilizadores', [UtilizadorController::class, 'listar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('utilizadores.ler'),
    ]);
    $router->post('/api/v1/utilizadores', [UtilizadorController::class, 'criar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('utilizadores.criar'),
    ]);
    $router->put('/api/v1/utilizadores', [UtilizadorController::class, 'atualizar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('utilizadores.editar'),
    ]);
    $router->delete('/api/v1/utilizadores', [UtilizadorController::class, 'remover'], [
        new AuthMiddleware(),
        new PermissionMiddleware('utilizadores.remover'),
    ]);
    $router->put('/api/v1/utilizadores/senha', [UtilizadorController::class, 'resetarSenha'], [
        new AuthMiddleware(),
        new PermissionMiddleware('utilizadores.resetar_senha'),
    ]);

    // Perfis e permissões
    $router->get('/api/v1/perfis', [PerfilController::class, 'listar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('perfis.ler'),
    ]);
    $router->post('/api/v1/perfis', [PerfilController::class, 'criar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('perfis.criar'),
    ]);
    $router->put('/api/v1/perfis', [PerfilController::class, 'atualizar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('perfis.editar'),
    ]);
    $router->delete('/api/v1/perfis', [PerfilController::class, 'remover'], [
        new AuthMiddleware(),
        new PermissionMiddleware('perfis.remover'),
    ]);
    $router->put('/api/v1/perfis/permissoes', [PerfilController::class, 'atualizarPermissoes'], [
        new AuthMiddleware(),
        new PermissionMiddleware('perfis.gerir_permissoes'),
    ]);
    $router->get('/api/v1/permissoes', [PerfilController::class, 'listarPermissoes'], [
        new AuthMiddleware(),
        new PermissionMiddleware('perfis.ler'),
    ]);

    // Auditoria
    $router->get('/api/v1/logs', [LogsController::class, 'listar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('logs.ler'),
    ]);

    // Conta do próprio utilizador
    $router->get('/api/v1/conta', [ContaController::class, 'obter'], [
        new AuthMiddleware(),
    ]);
    $router->put('/api/v1/conta', [ContaController::class, 'atualizar'], [
        new AuthMiddleware(),
        new PermissionMiddleware('conta.editar'),
    ]);
    $router->put('/api/v1/conta/senha', [ContaController::class, 'alterarSenha'], [
        new AuthMiddleware(),
        new PermissionMiddleware('conta.mudar_senha'),
    ]);

    $router->dispatch(Request::fromGlobals())->send();
