# Módulos da API

Referência dos recursos `/api/v1` implementados em `public/index.php`. Para a
estrutura do frontend e o fluxo das páginas, ver
[Frontend e contrato AJAX](frontend-api.md).

## Convenções

Todas as respostas de sucesso usam o envelope:

```json
{ "ok": true, "dados": {} }
```

Os erros usam sempre a mesma forma:

```json
{
  "ok": false,
  "erro": "DADOS_INVALIDOS",
  "mensagem": "Corrija os campos indicados.",
  "detalhes": { "nome": "O nome deve ter pelo menos 2 caracteres." }
}
```

- `detalhes` é um objeto campo → mensagem. Pode vir vazio.
- `401 NAO_AUTENTICADO` quando não há sessão.
- `403 SEM_PERMISSAO` quando a sessão existe mas o perfil não tem a permissão.
- O `Router` compara caminhos exatos. Os identificadores vão na query string
  (`GET`/`DELETE`) ou no corpo JSON (`POST`/`PUT`), nunca no caminho.
- Todas as escritas registam uma linha em `Logs`. A auditoria nunca reverte a
  operação de negócio.

## Autenticação

| Método | Endpoint | Acesso |
|---|---|---|
| `POST` | `/auth/login` | Público |
| `GET` | `/auth/me` | Sessão |
| `POST` | `/auth/logout` | Sessão |

`POST /auth/login` recebe `{ "email", "password" }`. Devolve `200` com
`dados.utilizador` e `dados.permissoes`; devolve `401 CREDENCIAIS_INVALIDAS` se
o email ou a palavra-passe não coincidirem. `GET /auth/me` devolve o mesmo
objeto. `POST /auth/logout` devolve `204`.

O utilizador serializado tem `codigo`, `nome`, `apelido`, `nomeCompleto`,
`username`, `genero`, `email`, `contacto`, `primeiroAcesso` e
`perfil: { codigo, nome, descricao }`.

## Instrumentos

| Método | Endpoint | Permissão |
|---|---|---|
| `GET` | `/instrumentos?q=` | `instrumentos.ler` |
| `POST` | `/instrumentos` | `instrumentos.criar` |
| `PUT` | `/instrumentos` | `instrumentos.editar` |
| `DELETE` | `/instrumentos?codigo=` | `instrumentos.remover` |

Corpo de criação/atualização: `{ "nome" }` (a atualização acrescenta
`"codigo"`). Resposta: `{ "codigo", "nome" }`.

- `422 DADOS_INVALIDOS` se o nome tiver menos de 2 ou mais de 50 caracteres.
- `409 JA_EXISTE` se o nome já existir.
- `404 NAO_ENCONTRADO` ao atualizar/remover um código inexistente.
- `409 EM_USO` ao remover um instrumento associado a músicos.

## Géneros

| Método | Endpoint | Permissão |
|---|---|---|
| `GET` | `/generos?q=` | `generos.ler` |
| `POST` | `/generos` | `generos.criar` |
| `PUT` | `/generos` | `generos.editar` |
| `DELETE` | `/generos?codigo=` | `generos.remover` |

Corpo: `{ "nome" }` (atualização com `"codigo"`). Resposta:
`{ "codigo", "nome" }`.

- `409 JA_EXISTE` para nomes duplicados.
- `409 EM_USO` ao remover um género associado a discos.

## Artistas

Músicos, cantores e compositores partilham o recurso. O tipo vai sempre na
query string (`GET`/`DELETE`) ou no corpo (`POST`/`PUT`) com um de
`musico`, `cantor` ou `compositor`.

| Método | Endpoint | Permissão |
|---|---|---|
| `GET` | `/artistas?tipo=&q=` | `artistas.ler` |
| `GET` | `/artistas/opcoes` | `artistas.ler` |
| `POST` | `/artistas` | `artistas.criar` |
| `PUT` | `/artistas` | `artistas.editar` |
| `DELETE` | `/artistas?tipo=&codigo=` | `artistas.remover` |

Corpo:

```json
{
  "tipo": "musico",
  "nome": "Ana",
  "apelido": "Silva",
  "nomeArtistico": "Ana S.",
  "contacto": "910000000",
  "email": "ana@example.test",
  "instrumentos": [1, 2]
}
```

`nomeArtistico` e `instrumentos` só se aplicam ao músico. Os restantes tipos
ignoram esses campos. A resposta inclui `codigo`, `tipo`, `nome`, `apelido`,
`nomeArtistico`, `nomeCompleto`, `contacto`, `email` e `instrumentos` (lista de
códigos).

`GET /artistas/opcoes` devolve os três tipos de uma vez:

```json
{
  "ok": true,
  "dados": {
    "musico": [],
    "cantor": [],
    "compositor": []
  }
}
```

- `422 DADOS_INVALIDOS` para um `tipo` desconhecido.
- `409 JA_EXISTE` se já existir um artista com o mesmo nome e apelido.
- `422` se algum instrumento indicado não existir.
- `409 EM_USO` ao remover um artista associado a discos ou faixas.

## Produção

Produtores, gravadoras e editoras partilham o recurso. O tipo é `produtor`,
`gravadora` ou `editora` e vai na query string ou no corpo.

| Método | Endpoint | Permissão |
|---|---|---|
| `GET` | `/producao?tipo=&q=` | `producao.ler` |
| `GET` | `/producao/opcoes` | `producao.ler` |
| `POST` | `/producao` | `producao.criar` |
| `PUT` | `/producao` | `producao.editar` |
| `DELETE` | `/producao?tipo=&codigo=` | `producao.remover` |

Corpo:

```json
{
  "tipo": "produtor",
  "nome": "Editora Norte",
  "apelido": "Só no produtor",
  "nomeArtistico": "Só no produtor",
  "contacto": "220000000",
  "email": "geral@example.test",
  "endereco": "Só em gravadora/editora"
}
```

A resposta inclui `codigo`, `tipo`, `nome`, `apelido`, `nomeArtistico`,
`nomeCompleto`, `contacto`, `email` e `endereco`. `GET /producao/opcoes`
devolve os três tipos num objeto indexado por `produtor`, `gravadora` e
`editora`.

- `422 DADOS_INVALIDOS` para um `tipo` desconhecido.
- `409 JA_EXISTE` para nomes duplicados.
- `409 EM_USO` ao remover uma entidade associada a discos ou faixas.

## Discos

| Método | Endpoint | Permissão |
|---|---|---|
| `GET` | `/discos?q=` | `discos.ler` |
| `GET` | `/discos/detalhe?codigo=` | `discos.ler` |
| `POST` | `/discos` | `discos.criar` |
| `PUT` | `/discos` | `discos.editar` |
| `DELETE` | `/discos?codigo=` | `discos.remover` |

Corpo de criação/atualização:

```json
{
  "titulo": "Novo Disco",
  "genero": "Rock",
  "preco": 12.5,
  "anoEdicao": 2024,
  "dataEdicao": "2024-02-20",
  "editora": 1,
  "generos": [1, 2],
  "gravadoras": [1],
  "cantores": [1],
  "compositores": [1],
  "musicos": [1],
  "produtores": [1]
}
```

A lista (`GET /discos`) devolve, por disco: `codigo`, `titulo`, `genero`,
`preco`, `anoEdicao`, `dataEdicao`, `editora`, `editoraNome`, `generos`
(códigos), `generosNomes`, `gravadoras` (códigos), `gravadorasNomes`,
`cantores`, `compositores`, `musicos`, `produtores` e `totalFaixas`.

`GET /discos/detalhe` devolve `disco` (o mesmo objeto), `editora`
(`{ codigo, nome }` ou `null`), as listas enriquecidas `generos`,
`gravadoras`, `cantores`, `compositores`, `musicos` e `produtores` (cada item
com `codigo` e `nome`) e `faixas` já serializadas.

- `422 DADOS_INVALIDOS` para título, preço, ano, data ou relações inválidas.
- `404 NAO_ENCONTRADO` no detalhe de um disco inexistente.
- A remoção elimina também as relações e as faixas do disco.

## Faixas

| Método | Endpoint | Permissão |
|---|---|---|
| `GET` | `/faixas?disco=` | `faixas.ler` |
| `GET` | `/faixas/detalhe?codigo=` | `faixas.ler` |
| `POST` | `/faixas` | `faixas.criar` |
| `PUT` | `/faixas` | `faixas.editar` |
| `DELETE` | `/faixas?codigo=` | `faixas.remover` |

Corpo:

```json
{
  "idDisco": 1,
  "numero": 1,
  "nome": "Primeira Faixa",
  "artistaPrincipal": "Ana",
  "duracao": "00:03:15",
  "cantores": [1],
  "compositores": [1],
  "musicos": [1],
  "produtores": [1]
}
```

A resposta inclui `codigo`, `idDisco`, `numero`, `nome`, `artistaPrincipal`,
`duracao` e as listas `cantores`, `compositores`, `musicos` e `produtores`
enriquecidas com `{ codigo, nome }`.

- `422 DADOS_INVALIDOS` para número não positivo, duração fora de `HH:MM:SS`,
  disco inexistente ou relações inexistentes.
- `409 JA_EXISTE` se já houver uma faixa com o mesmo número no disco.
- `404 NAO_ENCONTRADO` no detalhe ou na listagem de um disco inexistente.

## Utilizadores

| Método | Endpoint | Permissão |
|---|---|---|
| `GET` | `/utilizadores?q=` | `utilizadores.ler` |
| `POST` | `/utilizadores` | `utilizadores.criar` |
| `PUT` | `/utilizadores` | `utilizadores.editar` |
| `PUT` | `/utilizadores/senha` | `utilizadores.resetar_senha` |
| `DELETE` | `/utilizadores?codigo=` | `utilizadores.remover` |

Corpo de criação:

```json
{
  "nome": "Ana",
  "apelido": "Silva",
  "username": "ana.silva",
  "genero": "Feminino",
  "email": "ana@example.test",
  "contacto": "910000000",
  "perfil": 1,
  "password": "Teste123!"
}
```

A atualização aceita os mesmos campos sem `password` e com `"codigo"`. A
resposta é o utilizador serializado (sem palavra-passe).

`PUT /utilizadores/senha` recebe `{ "codigo", "password" }` e devolve
`{ "ok": true, "dados": { "mensagem": "Palavra-passe redefinida." } }`.

- `422 DADOS_INVALIDOS` para nome, username, email, perfil ou palavra-passe
  inválidos, e para username/email duplicados.
- `409 OPERACAO_PROIBIDA` ao tentar alterar o próprio perfil ou remover a
  própria conta.
- `409 OPERACAO_PROIBIDA` quando a operação deixaria o sistema sem
  administrador.

## Perfis e permissões

| Método | Endpoint | Permissão |
|---|---|---|
| `GET` | `/perfis` | `perfis.ler` |
| `GET` | `/permissoes` | `perfis.ler` |
| `POST` | `/perfis` | `perfis.criar` |
| `PUT` | `/perfis` | `perfis.editar` |
| `DELETE` | `/perfis?codigo=` | `perfis.remover` |
| `PUT` | `/perfis/permissoes` | `perfis.gerir_permissoes` |

`GET /perfis` devolve uma lista com `codigo`, `nome`, `descricao`, `sistema`,
`permissoes` (códigos) e `chaves` (chaves textuais). `GET /permissoes` devolve
`codigo`, `chave`, `modulo`, `descricao` e `sistema` de cada permissão.

Corpo de criação/atualização de perfil: `{ "nome", "descricao" }` (a
atualização acrescenta `"codigo"`). `PUT /perfis/permissoes` recebe:

```json
{ "codigo": 4, "permissoes": [1, 2, 3] }
```

Regras:

- Perfis de sistema não podem ser renomeados nem removidos
  (`409 OPERACAO_PROIBIDA`).
- Um perfil com utilizadores associados não pode ser removido
  (`409 EM_USO`).
- Não é possível alterar as permissões do próprio perfil
  (`409 OPERACAO_PROIBIDA`).
- Uma alteração de permissões que deixe o sistema sem ninguém com
  `perfis.gerir_permissoes` é rejeitada (`409 OPERACAO_PROIBIDA`).

## Auditoria

| Método | Endpoint | Permissão |
|---|---|---|
| `GET` | `/logs?q=&de=&ate=&limite=&offset=` | `logs.ler` |

Parâmetros opcionais:

- `q`: procura em nome, apelido, email e ação.
- `de` / `ate`: datas `AAAA-MM-DD`, inclusive.
- `limite`: 1 a 200 (por omissão 50).
- `offset`: a partir de 0 (por omissão 0).

Resposta:

```json
{
  "ok": true,
  "dados": [
    {
      "codigo": 10,
      "nome": "Ana",
      "apelido": "Silva",
      "perfil": "Administrador",
      "email": "ana@example.test",
      "accao": "Criou o disco: Novo Disco",
      "hora": "2026-12-04 20:00:00"
    }
  ],
  "total": 42,
  "limite": 50,
  "offset": 0
}
```

A ordenação é por `Hora` descendente e depois por `Codigo` descendente.

## Conta

| Método | Endpoint | Permissão |
|---|---|---|
| `GET` | `/conta` | Sessão |
| `PUT` | `/conta` | `conta.editar` |
| `PUT` | `/conta/senha` | `conta.mudar_senha` |

`GET /conta` devolve o utilizador autenticado. `PUT /conta` recebe
`{ "nome", "apelido", "genero", "contacto", "email" }` e devolve o utilizador
atualizado.

`PUT /conta/senha` recebe `{ "atual", "nova" }`. A nova palavra-passe tem de
ter pelo menos 8 caracteres e conter letras e números. Devolve `422` se a
palavra-passe atual não coincidir ou a nova for inválida.

## Códigos de erro usados

| `erro` | Estado | Significado |
|---|---|---|
| `DADOS_INVALIDOS` | `422` | Validação de campos |
| `CREDENCIAIS_INVALIDAS` | `401` | Login recusado |
| `NAO_AUTENTICADO` | `401` | Sem sessão |
| `SEM_PERMISSAO` | `403` | Perfil sem a permissão exigida |
| `NAO_ENCONTRADO` | `404` | Recurso inexistente |
| `JA_EXISTE` | `409` | Nome, número ou chave duplicada |
| `EM_USO` | `409` | Registo associado a outros |
| `OPERACAO_PROIBIDA` | `409` | Invariante de negócio |
| `ERRO_INTERNO` | `500` | Falha inesperada |
