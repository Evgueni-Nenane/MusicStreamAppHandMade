# Middlewares

Um middleware é uma função que fica entre o pedido HTTP e o controller. Pode
ler o pedido, decidir continuar, acrescentar informação ou interromper com uma
resposta. A autorização é feita aqui, antes de qualquer controller ou escrita.

## Ficheiros

```text
http/
  Request.php        pedido normalizado (método, caminho, query, body, user)
  Response.php       resposta JSON e códigos HTTP
  HttpException.php  exceção com status, código e detalhes
  Router.php         rotas e despacho

middleware/
  Middleware.php          contrato handle(Request, callable): Response
  Pipeline.php            executa a cadeia
  ErrorMiddleware.php     transforma exceções em JSON
  JsonBodyMiddleware.php  lê JSON ou formulário para Request::input()
  AuthMiddleware.php      exige sessão (401)
  PermissionMiddleware.php exige uma chave RBAC (403)
```

## Como o pedido atravessa a pipeline

```text
Request
  │
  ▼
ErrorMiddleware        apanha exceções e devolve JSON
  │
  ▼
JsonBodyMiddleware     preenche o body
  │
  ▼
AuthMiddleware         sem sessão? 401
  │
  ▼
PermissionMiddleware   sem permissão? 403
  │
  ▼
Controller             executa a ação
  │
  ▼
Response               status + JSON
```

## A ordem importa

O primeiro middleware da lista é o mais externo. Se a lista for:

```php
[new ErrorMiddleware(), new AuthMiddleware()]
```

o `ErrorMiddleware` envolve o `AuthMiddleware`. É por isso que ele consegue
apanhar o 401 lançado pelo `AuthMiddleware` e convertê-lo em JSON.

O `AuthMiddleware` tem de vir antes do `PermissionMiddleware`. Sem sessão, a
resposta correta é **401**; com sessão mas sem a chave, é **403**.

## Middlewares disponíveis

| Middleware | O que faz | Quando falha |
|---|---|---|
| `ErrorMiddleware` | Converte `HttpException` e erros inesperados em JSON | Nunca interrompe; devolve 4xx/500 |
| `JsonBodyMiddleware` | Lê `application/json` ou formulário para `Request` | 400 se o JSON for inválido |
| `AuthMiddleware` | Confirma que há utilizador na sessão | 401 `NAO_AUTENTICADO` |
| `PermissionMiddleware` | Confirma uma chave em `AutorizacaoService::pode()` | 403 `SEM_PERMISSAO` |

## Como registar

O `Router` recebe os middlewares globais no construtor. Cada rota pode
acrescentar os seus.

```php
<?php

require_once __DIR__ . '/http/Router.php';
require_once __DIR__ . '/middleware/ErrorMiddleware.php';
require_once __DIR__ . '/middleware/JsonBodyMiddleware.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/middleware/PermissionMiddleware.php';

$router = new Router([
    new ErrorMiddleware(),
    new JsonBodyMiddleware(),
]);

// Pública: o login não pode exigir sessão.
$router->post('/api/v1/auth/login', [AuthController::class, 'login']);

// Só precisa de sessão.
$router->get('/api/v1/auth/me', [AuthController::class, 'me'], [
    new AuthMiddleware(),
]);

// Sessão + permissão.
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

$resposta = $router->dispatch(Request::fromGlobals());
$resposta->send();
```

O `Router` compara caminhos exatos. Por isso a atualização envia o código no
corpo do `PUT` e a remoção usa `DELETE /api/v1/instrumentos?codigo=8` em vez de
`/instrumentos/8`. O controller lê o valor com `$request->input('codigo')`.

Em desenvolvimento, `public/index.php` é carregado pelo `router.php`; o
`router.php` trata dos estáticos de `view/` e encaminha o resto para o front
controller.

## Contrato de erro

Qualquer middleware pode lançar uma exceção:

```php
throw new HttpException(
    403,
    'SEM_PERMISSAO',
    'Não tem permissão para executar esta ação.',
    ['chave' => 'instrumentos.remover']
);
```

O `ErrorMiddleware` devolve:

```json
{
  "ok": false,
  "erro": "SEM_PERMISSAO",
  "mensagem": "Não tem permissão para executar esta ação.",
  "detalhes": { "chave": "instrumentos.remover" }
}
```

Erros inesperados devolvem `500 ERRO_INTERNO` sem expor detalhes. O detalhe
real vai para `error_log()`.

## Como criar um middleware

1. Criar a classe em `middleware/`.
2. Implementar `Middleware`.
3. Chamar `$next($request)` para continuar ou lançar `HttpException` para parar.

```php
<?php

require_once __DIR__ . '/Middleware.php';
require_once __DIR__ . '/../http/HttpException.php';

class ExemploMiddleware implements Middleware {

    public function handle(Request $request, callable $next): Response {
        if ($request->header('X-Exemplo') !== 'sim') {
            throw new HttpException(400, 'CABECALHO_EM_FALTA', 'Falta o cabeçalho X-Exemplo.');
        }

        return $next($request);
    }
}
```

4. Registar na lista global ou na rota.

## Autorização: middleware ou `exigir()`?

- **API nova**: usar `PermissionMiddleware`, porque o erro sai em JSON e o
  controller fica limpo.
- **Código antigo**: `AutorizacaoService::exigir()` continua a existir, mas faz
  `exit('Acesso negado.')` com HTML. Não é adequado para uma API.

Os dois usam a mesma decisão (`AutorizacaoService::pode()`), portanto a matriz
de permissões é a mesma.

## O que ainda não existe

- Página de erro HTML para pedidos que não são AJAX.
- Parâmetros dinâmicos no `Router` (`/instrumentos/{codigo}`).
- Endpoints das restantes páginas (discos, artistas, géneros, produção, logs).
