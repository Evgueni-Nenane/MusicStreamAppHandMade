-- ============================================================
--  seed_permissoes.sql
--  Quatro perfis, 37 permissões e 85 atribuições.
--  Idempotente: pode correr várias vezes.
--
--  mysql -u root -p discocompacto < seed_permissoes.sql
-- ============================================================

USE discocompacto;

-- ------------------------------------------------------------
-- 1. Perfis base (Sistema = 1: não podem ser apagados pela UI)
-- ------------------------------------------------------------
INSERT INTO NivelAcesso (CodigoNivel, NomeNivel, Descricao, Sistema) VALUES
(1, 'Operador',      'Introduz catálogo e vocabulário; não corrige nem remove registos existentes.', 1),
(2, 'SuperOperador', 'Supervisiona o catálogo: corrige, remove e gere o vocabulário controlado.',   1),
(3, 'Administrador', 'Gere utilizadores, perfis e permissões, além de todo o catálogo.',            1),
(4, 'Auditor',       'Consulta o catálogo e a auditoria; não tem qualquer permissão de escrita.',   1)
ON DUPLICATE KEY UPDATE
    NomeNivel = VALUES(NomeNivel),
    Descricao = VALUES(Descricao),
    Sistema   = VALUES(Sistema);

-- ------------------------------------------------------------
-- 2. Catálogo núcleo — 37 chaves
-- ------------------------------------------------------------
INSERT INTO Permissao
    (CodigoPermissao, ChavePermissao, Modulo, Descricao, Sistema)
VALUES
-- Conta (2)
(1,  'conta.editar',                'Conta',         'Editar os dados e a fotografia da própria conta.',                 1),
(2,  'conta.mudar_senha',           'Conta',         'Alterar a própria senha, incluindo o primeiro acesso.',            1),

-- Discos (4)
(3,  'discos.ler',                  'Catálogo',      'Consultar discos, faixas, artistas e edição.',                     1),
(4,  'discos.criar',                'Catálogo',      'Registar um disco com géneros, editora e relações.',               1),
(5,  'discos.editar',               'Catálogo',      'Alterar os metadados de um disco existente.',                      1),
(6,  'discos.remover',              'Catálogo',      'Apagar um disco e as respetivas cascatas.',                        1),

-- Faixas (4)
(7,  'faixas.ler',                  'Catálogo',      'Consultar faixas e participantes.',                                1),
(8,  'faixas.criar',                'Catálogo',      'Adicionar uma faixa a um disco.',                                  1),
(9,  'faixas.editar',               'Catálogo',      'Editar faixas e as relações com artistas.',                        1),
(10, 'faixas.remover',              'Catálogo',      'Remover uma faixa e as suas relações.',                            1),

-- Artistas (4)
(11, 'artistas.ler',                'Catálogo',      'Consultar músicos, cantores e compositores.',                      1),
(12, 'artistas.criar',              'Catálogo',      'Cadastrar músicos, cantores ou compositores.',                     1),
(13, 'artistas.editar',             'Catálogo',      'Corrigir dados de artistas.',                                      1),
(14, 'artistas.remover',            'Catálogo',      'Remover artistas sem relações pendentes.',                         1),

-- Produção (4)
(15, 'producao.ler',                'Catálogo',      'Consultar produtores, gravadoras e editoras.',                     1),
(16, 'producao.criar',              'Catálogo',      'Cadastrar entidades de produção.',                                 1),
(17, 'producao.editar',             'Catálogo',      'Corrigir entidades de produção.',                                  1),
(18, 'producao.remover',            'Catálogo',      'Remover entidades de produção sem relações.',                      1),

-- Géneros (4)
(19, 'generos.ler',                 'Referência',    'Consultar o vocabulário de géneros.',                              1),
(20, 'generos.criar',               'Referência',    'Acrescentar um género.',                                           1),
(21, 'generos.editar',              'Referência',    'Renomear um género preservando associações.',                      1),
(22, 'generos.remover',             'Referência',    'Remover um género sem discos associados.',                         1),

-- Instrumentos (4)
(23, 'instrumentos.ler',            'Referência',    'Consultar o vocabulário de instrumentos.',                         1),
(24, 'instrumentos.criar',          'Referência',    'Acrescentar um instrumento.',                                      1),
(25, 'instrumentos.editar',         'Referência',    'Renomear um instrumento preservando associações.',                 1),
(26, 'instrumentos.remover',        'Referência',    'Remover um instrumento sem músicos associados.',                   1),

-- Utilizadores (5)
(27, 'utilizadores.ler',            'Administração', 'Listar e consultar contas de utilizador.',                         1),
(28, 'utilizadores.criar',          'Administração', 'Criar contas e atribuir um perfil inicial.',                       1),
(29, 'utilizadores.editar',         'Administração', 'Editar dados e perfil de outra conta.',                            1),
(30, 'utilizadores.remover',        'Administração', 'Remover outra conta (nunca a própria).',                           1),
(31, 'utilizadores.resetar_senha',  'Administração', 'Definir senha provisória e forçar alteração no próximo acesso.',   1),

-- Perfis (5)
(32, 'perfis.ler',                  'Administração', 'Consultar perfis e as permissões associadas.',                     1),
(33, 'perfis.criar',                'Administração', 'Criar perfis novos, sem permissões.',                              1),
(34, 'perfis.editar',               'Administração', 'Alterar nome e descrição de um perfil.',                           1),
(35, 'perfis.remover',              'Administração', 'Remover perfis sem utilizadores associados.',                      1),
(36, 'perfis.gerir_permissoes',     'Administração', 'Atribuir e revogar permissões a perfis.',                          1),

-- Auditoria (1)
(37, 'logs.ler',                    'Auditoria',     'Consultar o registo de auditoria.',                                1)

ON DUPLICATE KEY UPDATE
    Modulo    = VALUES(Modulo),
    Descricao = VALUES(Descricao),
    Sistema   = VALUES(Sistema);

-- ------------------------------------------------------------
-- 3. Matriz de papéis
-- ------------------------------------------------------------

-- Operador — 13 chaves
INSERT IGNORE INTO NivelPermissao (CodigoNivel, CodigoPermissao)
SELECT 1, CodigoPermissao FROM Permissao
WHERE ChavePermissao IN (
    'conta.editar', 'conta.mudar_senha',
    'discos.ler', 'discos.criar',
    'faixas.ler', 'faixas.criar',
    'artistas.ler', 'artistas.criar',
    'producao.ler', 'producao.criar',
    'generos.ler',
    'instrumentos.ler', 'instrumentos.criar'
);

-- SuperOperador — 26 chaves
INSERT IGNORE INTO NivelPermissao (CodigoNivel, CodigoPermissao)
SELECT 2, CodigoPermissao FROM Permissao
WHERE ChavePermissao IN (
    'conta.editar', 'conta.mudar_senha',
    'discos.ler', 'discos.criar', 'discos.editar', 'discos.remover',
    'faixas.ler', 'faixas.criar', 'faixas.editar', 'faixas.remover',
    'artistas.ler', 'artistas.criar', 'artistas.editar', 'artistas.remover',
    'producao.ler', 'producao.criar', 'producao.editar', 'producao.remover',
    'generos.ler', 'generos.criar', 'generos.editar', 'generos.remover',
    'instrumentos.ler', 'instrumentos.criar', 'instrumentos.editar', 'instrumentos.remover'
);

-- Administrador — 37 chaves (todas)
INSERT IGNORE INTO NivelPermissao (CodigoNivel, CodigoPermissao)
SELECT 3, CodigoPermissao FROM Permissao;

-- Auditor — 9 chaves
INSERT IGNORE INTO NivelPermissao (CodigoNivel, CodigoPermissao)
SELECT 4, CodigoPermissao FROM Permissao
WHERE ChavePermissao IN (
    'conta.editar', 'conta.mudar_senha',
    'discos.ler', 'faixas.ler', 'artistas.ler',
    'producao.ler', 'generos.ler', 'instrumentos.ler',
    'logs.ler'
);

-- ------------------------------------------------------------
-- 4. Verificação
-- ------------------------------------------------------------
SELECT n.CodigoNivel, n.NomeNivel, COUNT(np.CodigoPermissao) AS chaves
FROM NivelAcesso n
LEFT JOIN NivelPermissao np ON np.CodigoNivel = n.CodigoNivel
GROUP BY n.CodigoNivel, n.NomeNivel
ORDER BY n.CodigoNivel;
