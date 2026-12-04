# Documentação

Esta pasta explica a camada HTTP e o frontend AJAX do projeto.

- [Middlewares](middlewares.md) — pipeline, ordem, erros e como acrescentar um middleware.
- [Frontend e contrato AJAX](frontend-api.md) — páginas HTML, cliente `Api`, sessão, permissões e endpoints.

## Estado atual

| Parte | Estado |
|---|---|
| Modelos, DAOs e seed RBAC | Feito |
| `AutorizacaoService` e `AuthService` | Feito |
| `Request`, `Response`, `HttpException` e `Router` | Feito |
| Pipeline e middlewares | Feito |
| Frontend de login e instrumentos em HTML + AJAX | Feito |
| Rotas e controllers da API | Ainda não implementados |

As páginas chamam `/api/v1/...`, mas essas rotas só existirão na próxima fase.
Até lá, o login mostra um erro e a página de instrumentos avisa que a API não
está disponível.
