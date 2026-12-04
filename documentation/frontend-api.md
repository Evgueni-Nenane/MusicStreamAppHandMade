# Frontend e contrato AJAX

O frontend é HTML + Bootstrap 5 + jQuery. As páginas não têm dados embutidos:
tudo o que é dinâmico chega por AJAX a `/api/v1`. A referência completa dos
recursos está em [Módulos da API](modulos.md).

## Estrutura

```text
view/
  pages/
    login.html
    discos.html
    artistas.html
    producao.html
    generos.html
    instrumentos.html
    logs.html
    administracao.html
    conta.html
    mudar-senha.html
  js/
    api.js             cliente AJAX (endereço base e métodos)
    ajax_handler.js    tratamento global de 401/403/500
    auth.js            /auth/me, utilizador atual e permissões
    comum.js           alertas, erros, selects e formatação
    nav.js             navbar comum filtrada por permissões
    login.js           submit do login
    discos.js          lista, detalhe e CRUD de discos e faixas
    artistas.js        músicos, cantores e compositores
    producao.js        produtores, gravadoras e editoras
    generos.js         CRUD de géneros
    instrumentos.js    CRUD de instrumentos
    logs.js            auditoria com filtros e paginação
    administracao.js   utilizadores, perfis e matriz de permissões
    conta.js           dados pessoais do utilizador autenticado
    mudar-senha.js     alteração da própria palavra-passe
  css/
    app.css            pequenos ajustes sobre o Bootstrap
```

As páginas `.php` antigas continuam no projeto como legado, mas a navegação
nova usa apenas as páginas `.html`.

## Páginas

| Página | Funcionalidades |
|---|---|
| `login.html` | Login por email; em caso de sucesso segue para `discos.html`. |
| `discos.html` | Pesquisa, detalhe, CRUD de discos e CRUD de faixas. |
| `artistas.html` | Abas de músicos, cantores e compositores; CRUD. |
| `producao.html` | Abas de produtores, gravadoras e editoras; CRUD. |
| `generos.html` | Pesquisa e CRUD de géneros. |
| `instrumentos.html` | Pesquisa e CRUD de instrumentos. |
| `logs.html` | Filtros por texto e datas, paginação e total. |
| `administracao.html` | Abas de utilizadores e de perfis/permissões. |
| `conta.html` | Dados pessoais do próprio utilizador. |
| `mudar-senha.html` | Confirmação da palavra-passe atual e definição da nova. |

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

Todas as páginas protegidas seguem esta ordem:

```html
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/api.js"></script>
<script src="../js/ajax_handler.js"></script>
<script src="../js/auth.js"></script>
<script src="../js/comum.js"></script>
<script src="../js/nav.js"></script>
<script src="../js/nome-da-pagina.js"></script>
```

`api.js` tem de vir antes de `auth.js`, `comum.js` e das páginas.
`ajax_handler.js` tem de vir depois do jQuery. `nav.js` depende de `Auth`.

## Cliente `Api`

```js
Api.get('/discos', { q: 'blues' });        // GET /api/v1/discos?q=blues
Api.post('/discos', { titulo: 'Novo' });   // POST com corpo JSON
Api.put('/discos', { codigo: 1, titulo: 'Atualizado' });
Api.delete('/discos', { codigo: 1 });      // DELETE com query string
```

Os pedidos com corpo enviam `Content-Type: application/json`. Os pedidos de
leitura e remoção usam query string. O resultado é sempre uma promessa do
jQuery (`.done()`, `.fail()`, `.always()`).

## Sessão e permissões

`auth.js` expõe:

```js
Auth.exigirSessao();       // chama /auth/me; se 401, vai para login.html
Auth.pode('discos.criar');
Auth.utilizador();
Auth.permissoes();
```

O fluxo de uma página protegida é:

```js
Auth.exigirSessao().done(function () {
    Nav.render();
    aplicarPermissoes();
    ligarEventos();
    carregar();
});
```

`Auth.pode()` serve apenas para esconder botões e colunas. A decisão real é
feita pelo `AuthMiddleware` e pelo `PermissionMiddleware` no servidor. Quem
chamar o endpoint diretamente continua a receber `401` ou `403`.

## Utilitários partilhados

`comum.js` concentra o que várias páginas repetiam:

```js
Comum.alerta('success', 'Guardado.');
Comum.mensagemErro(xhr, 'Não foi possível guardar.');
Comum.detalhesErro(xhr);          // objeto campo -> mensagem
Comum.preencherSelect($select, itens, valor, 'Escolha uma opção');
Comum.preencherMultiplos($select, itens, valores);
Comum.valoresMultiplos($select);  // devolve códigos como inteiros
Comum.formatarPreco(valor);
Comum.formatarData('2024-02-20');
Comum.formatarHora('2024-02-20 10:30:00');
Comum.textoOuTraco(valor);
```

`nav.js` desenha a navbar em `#app-nav` e filtra os links pelas permissões
efetivas. A página ativa é detetada pelo nome do ficheiro. O botão de saída
chama `POST /auth/logout` e volta para `login.html`.

## Tratamento de erros

`ajax_handler.js` trata `401`, `403` e `500` em qualquer página:

- `401`: termina a sessão local e redireciona para `login.html`.
- `403`: mostra um alerta de permissão.
- `500`: mostra uma mensagem genérica.

O `422` é tratado pela própria página, porque só ela conhece os campos do
formulário. O padrão é juntar as mensagens de `detalhes` e mostrá-las no
formulário, sem fechar o modal:

```js
var detalhes = Comum.detalhesErro(xhr);
var mensagem = Comum.mensagemErro(xhr, 'Não foi possível guardar.');

if (detalhes && Object.keys(detalhes).length > 0) {
    mensagem = $.map(detalhes, function (valor) { return valor; }).join(' ');
}

$('#erro-formulario').removeClass('d-none').text(mensagem);
```

## Tabelas, abas e modais

- As listas são construídas com elementos jQuery e `.text()`, não com
  concatenação de HTML vindo do servidor.
- As páginas com vários tipos usam abas e um único recurso com `tipo`:
  `artistas.html` e `producao.html`.
- `administracao.html` usa abas para utilizadores e perfis/permissões.
- Os formulários de criação e edição vivem em modais do Bootstrap. O campo
  `codigo` escondido decide entre `POST` e `PUT`.
- A matriz de permissões é uma lista de checkboxes por módulo, com uma caixa
  “Todos” por módulo.

## Segurança na renderização

Nunca inserir dados vindos do servidor com `.html()` ou `.append(string)`.
Usar `.text()`:

```js
$('<td>').text(disco.titulo);
```

Assim um título como `<img src=x onerror=...>` aparece como texto e não
executa. As únicas exceções são fragmentos HTML estáticos criados pela própria
página (ícones e cartões).

## Endpoints

O resumo das rotas e permissões:

| Recurso | Endpoints |
|---|---|
| Autenticação | `/auth/login`, `/auth/me`, `/auth/logout` |
| Instrumentos | `/instrumentos` |
| Géneros | `/generos` |
| Artistas | `/artistas`, `/artistas/opcoes` |
| Produção | `/producao`, `/producao/opcoes` |
| Discos | `/discos`, `/discos/detalhe` |
| Faixas | `/faixas`, `/faixas/detalhe` |
| Utilizadores | `/utilizadores`, `/utilizadores/senha` |
| Perfis | `/perfis`, `/perfis/permissoes`, `/permissoes` |
| Auditoria | `/logs` |
| Conta | `/conta`, `/conta/senha` |

O contrato detalhado, os corpos JSON e as regras de negócio estão em
[Módulos da API](modulos.md).

## Limitações conhecidas

- O `Router` não suporta parâmetros dinâmicos no caminho. Por isso os códigos
  vão na query string ou no corpo, e não em `/discos/{codigo}`.
- Não há CSRF. A sessão é protegida pelo cookie `PHPSESSID` e pela política de
  mesma origem; um pedido cross-site com credenciais continua fora do âmbito
  atual.
- Não há página de erro dedicada para pedidos que não são AJAX.
