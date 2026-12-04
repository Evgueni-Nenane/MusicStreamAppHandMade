# Frontend e contrato AJAX

O frontend deixou de ser PHP. As páginas são HTML + Bootstrap + jQuery e não
têm dados embutidos: tudo o que é dinâmico chega por AJAX.

As rotas `/api/v1/...` descritas aqui já estão implementadas em
`public/index.php`.

## Estrutura

```text
view/
  pages/
    login.html
    instrumentos.html
  js/
    api.js            cliente AJAX (endereço base e métodos)
    ajax_handler.js   tratamento global de 401/403/500
    auth.js           /auth/me, utilizador atual e permissões
    login.js          submit do login
    instrumentos.js   listar, criar e remover instrumentos
  css/
    app.css           pequenos ajustes sobre o Bootstrap
```

Os ficheiros antigos `login.php` e `instrumentos.php` foram substituídos pelas
versões `.html`.

## Como servir

O cliente usa o endereço absoluto `/api/v1`. Por isso o frontend e a API têm de
estar na mesma origem. Em desenvolvimento, a partir da raiz do projeto:

```bash
php -S 127.0.0.1:8080 router.php
```

O `router.php` serve os ficheiros estáticos de `view/` e encaminha tudo o resto
para o front controller `public/index.php`. Também bloqueia ficheiros `.php` e
pastas fora de `view/` e `public/`.

Depois abrir:

```text
http://127.0.0.1:8080/view/pages/login.html
```

## Ordem dos scripts

```html
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/api.js"></script>
<script src="../js/ajax_handler.js"></script>
<script src="../js/auth.js"></script>
<script src="../js/instrumentos.js"></script>
```

`api.js` tem de vir antes de `auth.js` e das páginas. `ajax_handler.js` tem de
vir depois do jQuery.

## Cliente `Api`

```js
Api.get('/instrumentos', { q: 'viol' });   // GET /api/v1/instrumentos?q=viol
Api.post('/instrumentos', { nome: 'Violino' });
Api.put('/instrumentos', { codigo: 8, nome: 'Viola' });
Api.delete('/instrumentos', { codigo: 8 });
```

Os pedidos com corpo enviam `Content-Type: application/json`. Os pedidos de
leitura e remoção usam query string. O resultado é sempre uma promessa do
jQuery (`.done()`, `.fail()`, `.always()`).

## Sessão e permissões

`auth.js` expõe:

```js
Auth.exigirSessao();       // chama /auth/me; se 401, vai para login.html
Auth.pode('instrumentos.criar');
Auth.utilizador();
Auth.permissoes();
```

O fluxo de uma página protegida é:

```js
Auth.exigirSessao().done(function () {
    // esconder botões e carregar dados
});
```

`Auth.pode()` serve apenas para esconder botões. A decisão real é feita pelo
`AuthMiddleware` e pelo `PermissionMiddleware` no servidor. Quem chamar o
endpoint diretamente continua a receber 401 ou 403.

## Endpoints de autenticação

### `POST /api/v1/auth/login`

Público.

```json
{
  "email": "admin@local.test",
  "password": "a-palavra-passe"
}
```

Resposta `200`:

```json
{
  "ok": true,
  "dados": {
    "utilizador": {
      "codigo": 1,
      "nome": "Admin",
      "apelido": "Local",
      "username": "admin",
      "email": "admin@local.test",
      "perfil": { "codigo": 3, "nome": "Administrador" }
    },
    "permissoes": [
      "instrumentos.ler",
      "instrumentos.criar",
      "instrumentos.remover"
    ]
  }
}
```

Resposta `401`:

```json
{
  "ok": false,
  "erro": "CREDENCIAIS_INVALIDAS",
  "mensagem": "Email ou palavra-passe inválidos.",
  "detalhes": {}
}
```

O contrato usa **email** porque `AuthService::login()` procura por email. Se
mais tarde quiseres aceitar o `username`, é preciso alterar o serviço/DAO e
este contrato.

### `GET /api/v1/auth/me`

Exige sessão. Devolve o mesmo objeto `dados` do login.

- `200` com `utilizador` e `permissoes`.
- `401 NAO_AUTENTICADO` sem sessão.

### `POST /api/v1/auth/logout`

Exige sessão. Termina a sessão e devolve `204` sem corpo.

## Endpoints de instrumentos

| Método | Endpoint | Permissão |
|---|---|---|
| `GET` | `/api/v1/instrumentos?q=` | `instrumentos.ler` |
| `POST` | `/api/v1/instrumentos` | `instrumentos.criar` |
| `PUT` | `/api/v1/instrumentos` | `instrumentos.editar` |
| `DELETE` | `/api/v1/instrumentos?codigo=` | `instrumentos.remover` |

### `GET /api/v1/instrumentos`

```json
{
  "ok": true,
  "dados": [
    { "codigo": 1, "nome": "Violino" },
    { "codigo": 2, "nome": "Piano" }
  ]
}
```

O parâmetro `q` é opcional e filtra por nome, sem distinguir maiúsculas.

### `POST /api/v1/instrumentos`

```json
{ "nome": "Violino" }
```

Resposta `201`:

```json
{
  "ok": true,
  "dados": { "codigo": 8, "nome": "Violino" }
}
```

Resposta `422`:

```json
{
  "ok": false,
  "erro": "DADOS_INVALIDOS",
  "mensagem": "Corrija os campos indicados.",
  "detalhes": { "nome": "O nome deve ter pelo menos 2 caracteres." }
}
```

Resposta `409` quando o nome já existe:

```json
{
  "ok": false,
  "erro": "JA_EXISTE",
  "mensagem": "Já existe um instrumento com este nome.",
  "detalhes": { "nome": "Já existe um instrumento com este nome." }
}
```

### `PUT /api/v1/instrumentos`

Atualiza o nome de um instrumento existente. O código vai no corpo, porque o
`Router` compara caminhos exatos e não suporta `/instrumentos/{codigo}`.

```json
{ "codigo": 8, "nome": "Viola" }
```

Resposta `200`:

```json
{
  "ok": true,
  "dados": { "codigo": 8, "nome": "Viola" }
}
```

- `404 NAO_ENCONTRADO` se o instrumento não existir.
- `409 JA_EXISTE` se o novo nome colidir com outro instrumento.
- `422 DADOS_INVALIDOS` se o código ou o nome forem inválidos.

### `DELETE /api/v1/instrumentos?codigo=8`

- `204` sem corpo em caso de sucesso.
- `404 NAO_ENCONTRADO` se o instrumento não existir.
- `409 EM_USO` se o instrumento estiver associado a músicos.

## Códigos de estado

| Código | Significado | O que o frontend faz |
|---|---|---|
| `200` | Leitura com sucesso | Renderiza |
| `201` | Criado | Limpa o formulário e recarrega |
| `204` | Sucesso sem corpo | Recarrega |
| `400` | JSON inválido | Mostra a mensagem |
| `401` | Sem sessão | Vai para `login.html` |
| `403` | Sem permissão | Alerta e não insiste |
| `404` | Rota ou recurso não encontrado | Mostra a mensagem |
| `405` | Método errado | Mostra a mensagem |
| `409` | Conflito (nome duplicado ou registo em uso) | Mostra a mensagem |
| `422` | Validação | Mostra os erros do formulário |
| `500` | Erro interno | Mensagem genérica |

O `ajax_handler.js` trata `401`, `403` e `500` em qualquer página. O `422` é
tratado pela página, porque só ela conhece os campos do formulário.

## Segurança na renderização

Nunca inserir dados vindos do servidor com `.html()` ou `.append(string)`.
Usar `.text()`:

```js
$('<td>').text(instrumento.nome);
```

Assim um nome como `<img src=x onerror=...>` aparece como texto e não executa.

## Como converter outra página

1. Copiar o HTML e remover todo o PHP.
2. Manter o Bootstrap e o CSS comum (`../css/app.css`).
3. Dar `id` aos elementos que o JavaScript vai manipular.
4. Incluir os scripts pela ordem indicada acima.
5. Começar por `Auth.exigirSessao().done(...)`.
6. Carregar a lista com `Api.get(...)` e renderizar com `.text()`.
7. Esconder ações com `Auth.pode('recurso.acao')`.
8. Tratar `422` no formulário e recarregar a lista em caso de sucesso.
9. Acrescentar o contrato dos novos endpoints a este documento.

## O que ainda não existe

- Endpoints das restantes páginas (discos, artistas, géneros, produção, logs).
- Página de erro para pedidos que não são AJAX.
- Parâmetros dinâmicos no `Router`; por isso a atualização usa o código no
  corpo e a remoção usa `?codigo=`.
