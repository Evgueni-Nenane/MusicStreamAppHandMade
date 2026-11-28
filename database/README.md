# Base de dados

## Instalação de raiz

1. Criar o schema base:

   ```bash
   mysql -u root -p < database/Database_Script.sql
   ```

2. Aplicar os acrescentos de RBAC (colunas de metadados, índices e
   proteção dos registos de sistema):

   ```bash
   mysql -u root -p discocompacto < database/schema_rbac.sql
   ```

3. Instalar os perfis, as permissões e a matriz:

   ```bash
   mysql -u root -p discocompacto < database/seed_permissoes.sql
   ```

4. Criar o administrador inicial (imprime a senha temporária uma única vez):

   ```bash
   php database/seed_admin.php
   ```

## Verificação

```sql
USE discocompacto;

SELECT 'perfis' AS conjunto, COUNT(*) AS total FROM NivelAcesso
UNION ALL SELECT 'permissoes', COUNT(*) FROM Permissao
UNION ALL SELECT 'atribuicoes', COUNT(*) FROM NivelPermissao
UNION ALL SELECT 'utilizadores', COUNT(*) FROM Utilizador;
```

Resultado esperado depois do seed: **4 perfis**, **37 permissões**,
**85 atribuições** (13 + 26 + 37 + 9) e **1 utilizador**.

Os scripts são idempotentes: podem ser executados mais de uma vez sem
duplicar perfis, permissões ou atribuições.
