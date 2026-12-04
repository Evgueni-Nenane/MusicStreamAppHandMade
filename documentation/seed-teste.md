# Seed de teste

O `database/seed_teste.php` prepara uma base de desenvolvimento com
utilizadores, vocabulário e um catálogo pequeno mas completo. Serve para testar
login, permissões, instrumentos e as páginas que consultam discos, artistas e
produção.

> A password `Teste123!` e os dados deste seed são exclusivos de
> desenvolvimento. Não usar em produção.

## Pré-requisitos

O seed assume que o schema base, o schema RBAC, as permissões e o
administrador inicial já existem.

### Base nova

```bash
mysql -u root -p < database/Database_Script.sql
mysql -u root -p discocompacto < database/schema_rbac.sql
mysql -u root -p discocompacto < database/seed_permissoes.sql
php database/seed_admin.php
php database/seed_teste.php
```

`Database_Script.sql` apaga e recria a base `discocompacto`. Só deve ser usado
numa base de desenvolvimento que possa ser destruída.

### Base já preparada

Se o schema, o RBAC e o administrador já estiverem aplicados:

```bash
php database/seed_teste.php
```

## O que é criado

### Utilizadores

| Utilizador | Email | Perfil | Password |
|---|---|---|---|
| `operador` | `operador@local.test` | Operador | `Teste123!` |
| `super` | `super@local.test` | SuperOperador | `Teste123!` |
| `auditor` | `auditor@local.test` | Auditor | `Teste123!` |

O administrador existente não é alterado.

### Vocabulário

- **12 instrumentos**: Violino, Viola, Violoncelo, Contrabaixo, Piano,
  Guitarra, Baixo, Bateria, Flauta, Clarinete, Saxofone e Trompete.
- **8 géneros**: Rock, Pop, Jazz, Clássico, Blues, Metal, MPB e Bossa Nova.

### Catálogo

| Entidade | Registos |
|---|---:|
| Músicos | 6 |
| Cantores | 4 |
| Compositores | 3 |
| Produtores | 3 |
| Editoras | 3 |
| Gravadoras | 3 |
| Discos | 5 |
| Faixas | 9 |

O seed cria também as relações:

- músico ↔ instrumento;
- disco ↔ género, cantor, compositor, músico, produtor e gravadora;
- faixa ↔ cantor, compositor, músico e produtor;
- edição do disco com editora e data.

## Idempotência

O seed é **idempotente e aditivo**:

- pode correr várias vezes sem duplicar registos;
- procura registos existentes por chaves naturais, como `UserName`,
  `NomeInstrumento`, `Nome_Genero`, título do disco ou número da faixa;
- usa `INSERT IGNORE` nas tabelas de relação;
- usa transação e faz rollback se alguma operação falhar;
- não apaga dados existentes;
- repõe a password dos utilizadores de teste para `Teste123!` em cada execução;
- não altera o administrador.

## Verificação rápida

Contagens esperadas:

```sql
USE discocompacto;

SELECT COUNT(*) FROM Utilizador;        -- 4
SELECT COUNT(*) FROM Instrumento;       -- 12
SELECT COUNT(*) FROM Genero;            -- 8
SELECT COUNT(*) FROM Musico;            -- 6
SELECT COUNT(*) FROM Disco_Compacto;    -- 5
SELECT COUNT(*) FROM Faixa;             -- 9
```

Login pela API:

```bash
curl -i -c /tmp/seed_cookie.txt \
  -X POST http://127.0.0.1:8080/api/v1/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"super@local.test","password":"Teste123!"}'
```

Listar instrumentos:

```bash
curl -b /tmp/seed_cookie.txt http://127.0.0.1:8080/api/v1/instrumentos
```

Testar a proteção de um instrumento em uso:

```bash
curl -i -b /tmp/seed_cookie.txt \
  -X DELETE 'http://127.0.0.1:8080/api/v1/instrumentos?codigo=2'
```

O Violino está associado a músicos, por isso a resposta deve ser
`409 EM_USO`.

## O que o seed não faz

- Não cria registos de auditoria em `Logs`; esses registos são produzidos pelas
  ações reais da aplicação.
- Não implementa um reset destrutivo. Para voltar a uma base limpa, recriar a
  base com `Database_Script.sql` e repetir os passos de preparação.
- Não altera o schema nem as permissões.
