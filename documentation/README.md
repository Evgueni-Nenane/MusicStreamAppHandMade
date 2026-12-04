# Documentação

Esta pasta explica a camada HTTP e o frontend AJAX do projeto.

- [Middlewares](middlewares.md) — pipeline, ordem, erros e como acrescentar um middleware.
- [Frontend e contrato AJAX](frontend-api.md) — páginas HTML, cliente `Api`, sessão, permissões e endpoints.
- [Seed de teste](seed-teste.md) — utilizadores, vocabulário e catálogo de demonstração.

## Estado atual

| Parte | Estado |
|---|---|
| Modelos, DAOs e seed RBAC | Feito |
| `AutorizacaoService` e `AuthService` | Feito |
| `Request`, `Response`, `HttpException` e `Router` | Feito |
| Pipeline e middlewares | Feito |
| Frontend de login e instrumentos em HTML + AJAX | Feito |
| Rotas e controllers de auth e instrumentos | Feito |
| Serviço de instrumentos e auditoria em `Logs` | Feito |
| Router de desenvolvimento (`router.php`) | Feito |
| Seed de teste completo | Feito |

## Como correr

A partir da raiz do projeto:

```bash
php -S 127.0.0.1:8080 router.php
```

Depois abrir `http://127.0.0.1:8080/view/pages/login.html`.

O `router.php` serve os estáticos de `view/` e encaminha `/api/v1/...` para
`public/index.php`. Sem ele, o servidor embutido do PHP não encontra as rotas
da API.

## Seed de teste

Depois de aplicar o schema, o RBAC e o administrador inicial:

```bash
php database/seed_teste.php
```

O seed é idempotente e aditivo: pode correr várias vezes sem duplicar registos
e não apaga dados existentes. Cria três utilizadores de teste, 12 instrumentos,
8 géneros e um catálogo com músicos, cantores, compositores, produtores,
editoras, gravadoras, discos, faixas e relações.

| Utilizador | Email | Perfil | Password |
|---|---|---|---|
| `operador` | `operador@local.test` | Operador | `Teste123!` |
| `super` | `super@local.test` | SuperOperador | `Teste123!` |
| `auditor` | `auditor@local.test` | Auditor | `Teste123!` |

O administrador existente não é alterado. A password `Teste123!` é exclusiva
de desenvolvimento; não usar este seed em produção.

O detalhe dos dados criados, pré-requisitos e verificações está em
[Seed de teste](seed-teste.md).
