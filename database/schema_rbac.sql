-- ============================================================
--  schema_rbac.sql
--  Acrescentos ao schema base do projeto MusicStreamApp.
--  Executar UMA vez, depois de database/Database_Script.sql.
--
--  mysql -u root -p discocompacto < schema_rbac.sql
-- ============================================================

USE discocompacto;

-- ------------------------------------------------------------
-- 1. Permissao: metadados que permitem gerar a UI sem código
-- ------------------------------------------------------------
ALTER TABLE Permissao
    ADD COLUMN Modulo    VARCHAR(50)  NOT NULL DEFAULT ''  AFTER ChavePermissao,
    ADD COLUMN Descricao VARCHAR(255) NOT NULL DEFAULT ''  AFTER Modulo,
    ADD COLUMN Sistema   BOOLEAN      NOT NULL DEFAULT FALSE AFTER Descricao;

-- ------------------------------------------------------------
-- 2. NivelAcesso: descrição, proteção e unicidade do nome
-- ------------------------------------------------------------
ALTER TABLE NivelAcesso
    ADD COLUMN Descricao VARCHAR(255) DEFAULT NULL AFTER NomeNivel,
    ADD COLUMN Sistema   BOOLEAN      NOT NULL DEFAULT FALSE AFTER Descricao,
    ADD UNIQUE KEY uq_nivelacesso_nome (NomeNivel);

-- ------------------------------------------------------------
-- 3. NivelPermissao: data da atribuição e índice inverso
--    A PK (CodigoNivel, CodigoPermissao) serve "o que pode
--    este perfil?"; o índice serve "quem tem esta chave?".
-- ------------------------------------------------------------
ALTER TABLE NivelPermissao
    ADD COLUMN CriadoEm DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD KEY idx_nivelpermissao_permissao (CodigoPermissao);

-- ------------------------------------------------------------
-- 4. Instrumento: nomes únicos e pesquisa por nome
-- ------------------------------------------------------------
ALTER TABLE Instrumento
    ADD UNIQUE KEY uq_instrumento_nome (NomeInstrumento);

-- ------------------------------------------------------------
-- 5. Utilizador: impedir perfis inexistentes já é garantido
--    pela FK. A coluna continua nullable durante a migração;
--    tornar NOT NULL depois de todos os utilizadores terem
--    perfil atribuído:
--
--    ALTER TABLE Utilizador MODIFY Perfil INT NOT NULL;
-- ------------------------------------------------------------

-- ------------------------------------------------------------
-- 6. Verificação rápida
-- ------------------------------------------------------------
SELECT 'schema_rbac aplicado' AS estado;
