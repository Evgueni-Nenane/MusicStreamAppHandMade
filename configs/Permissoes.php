<?php

    /**
     * Catálogo de permissões — fonte única de verdade do lado do código.
     *
     * As constantes evitam gralhas nos controllers. O array CATALOGO
     * permite comparar o código com a tabela Permissao.
     */
    final class Permissoes {

        // Conta
        public const CONTA_EDITAR      = 'conta.editar';
        public const CONTA_MUDAR_SENHA = 'conta.mudar_senha';

        // Discos
        public const DISCOS_LER     = 'discos.ler';
        public const DISCOS_CRIAR   = 'discos.criar';
        public const DISCOS_EDITAR  = 'discos.editar';
        public const DISCOS_REMOVER = 'discos.remover';

        // Faixas
        public const FAIXAS_LER     = 'faixas.ler';
        public const FAIXAS_CRIAR   = 'faixas.criar';
        public const FAIXAS_EDITAR  = 'faixas.editar';
        public const FAIXAS_REMOVER = 'faixas.remover';

        // Artistas
        public const ARTISTAS_LER     = 'artistas.ler';
        public const ARTISTAS_CRIAR   = 'artistas.criar';
        public const ARTISTAS_EDITAR  = 'artistas.editar';
        public const ARTISTAS_REMOVER = 'artistas.remover';

        // Produção
        public const PRODUCAO_LER     = 'producao.ler';
        public const PRODUCAO_CRIAR   = 'producao.criar';
        public const PRODUCAO_EDITAR  = 'producao.editar';
        public const PRODUCAO_REMOVER = 'producao.remover';

        // Géneros
        public const GENEROS_LER     = 'generos.ler';
        public const GENEROS_CRIAR   = 'generos.criar';
        public const GENEROS_EDITAR  = 'generos.editar';
        public const GENEROS_REMOVER = 'generos.remover';

        // Instrumentos
        public const INSTRUMENTOS_LER     = 'instrumentos.ler';
        public const INSTRUMENTOS_CRIAR   = 'instrumentos.criar';
        public const INSTRUMENTOS_EDITAR  = 'instrumentos.editar';
        public const INSTRUMENTOS_REMOVER = 'instrumentos.remover';

        // Utilizadores
        public const UTILIZADORES_LER           = 'utilizadores.ler';
        public const UTILIZADORES_CRIAR         = 'utilizadores.criar';
        public const UTILIZADORES_EDITAR        = 'utilizadores.editar';
        public const UTILIZADORES_REMOVER       = 'utilizadores.remover';
        public const UTILIZADORES_RESETAR_SENHA = 'utilizadores.resetar_senha';

        // Perfis
        public const PERFIS_LER              = 'perfis.ler';
        public const PERFIS_CRIAR            = 'perfis.criar';
        public const PERFIS_EDITAR           = 'perfis.editar';
        public const PERFIS_REMOVER          = 'perfis.remover';
        public const PERFIS_GERIR_PERMISSOES = 'perfis.gerir_permissoes';

        // Auditoria
        public const LOGS_LER = 'logs.ler';

        /**
         * chave => [modulo, descricao]
         */
        public const CATALOGO = [
            self::CONTA_EDITAR      => ['Conta', 'Editar os dados e a fotografia da própria conta.'],
            self::CONTA_MUDAR_SENHA => ['Conta', 'Alterar a própria senha, incluindo o primeiro acesso.'],

            self::DISCOS_LER     => ['Catálogo', 'Consultar discos, faixas, artistas e edição.'],
            self::DISCOS_CRIAR   => ['Catálogo', 'Registar um disco com géneros, editora e relações.'],
            self::DISCOS_EDITAR  => ['Catálogo', 'Alterar os metadados de um disco existente.'],
            self::DISCOS_REMOVER => ['Catálogo', 'Apagar um disco e as respetivas cascatas.'],

            self::FAIXAS_LER     => ['Catálogo', 'Consultar faixas e participantes.'],
            self::FAIXAS_CRIAR   => ['Catálogo', 'Adicionar uma faixa a um disco.'],
            self::FAIXAS_EDITAR  => ['Catálogo', 'Editar faixas e as relações com artistas.'],
            self::FAIXAS_REMOVER => ['Catálogo', 'Remover uma faixa e as suas relações.'],

            self::ARTISTAS_LER     => ['Catálogo', 'Consultar músicos, cantores e compositores.'],
            self::ARTISTAS_CRIAR   => ['Catálogo', 'Cadastrar músicos, cantores ou compositores.'],
            self::ARTISTAS_EDITAR  => ['Catálogo', 'Corrigir dados de artistas.'],
            self::ARTISTAS_REMOVER => ['Catálogo', 'Remover artistas sem relações pendentes.'],

            self::PRODUCAO_LER     => ['Catálogo', 'Consultar produtores, gravadoras e editoras.'],
            self::PRODUCAO_CRIAR   => ['Catálogo', 'Cadastrar entidades de produção.'],
            self::PRODUCAO_EDITAR  => ['Catálogo', 'Corrigir entidades de produção.'],
            self::PRODUCAO_REMOVER => ['Catálogo', 'Remover entidades de produção sem relações.'],

            self::GENEROS_LER     => ['Referência', 'Consultar o vocabulário de géneros.'],
            self::GENEROS_CRIAR   => ['Referência', 'Acrescentar um género.'],
            self::GENEROS_EDITAR  => ['Referência', 'Renomear um género preservando associações.'],
            self::GENEROS_REMOVER => ['Referência', 'Remover um género sem discos associados.'],

            self::INSTRUMENTOS_LER     => ['Referência', 'Consultar o vocabulário de instrumentos.'],
            self::INSTRUMENTOS_CRIAR   => ['Referência', 'Acrescentar um instrumento.'],
            self::INSTRUMENTOS_EDITAR  => ['Referência', 'Renomear um instrumento preservando associações.'],
            self::INSTRUMENTOS_REMOVER => ['Referência', 'Remover um instrumento sem músicos associados.'],

            self::UTILIZADORES_LER           => ['Administração', 'Listar e consultar contas de utilizador.'],
            self::UTILIZADORES_CRIAR         => ['Administração', 'Criar contas e atribuir um perfil inicial.'],
            self::UTILIZADORES_EDITAR        => ['Administração', 'Editar dados e perfil de outra conta.'],
            self::UTILIZADORES_REMOVER       => ['Administração', 'Remover outra conta (nunca a própria).'],
            self::UTILIZADORES_RESETAR_SENHA => ['Administração', 'Definir senha provisória e forçar alteração.'],

            self::PERFIS_LER              => ['Administração', 'Consultar perfis e as permissões associadas.'],
            self::PERFIS_CRIAR            => ['Administração', 'Criar perfis novos, sem permissões.'],
            self::PERFIS_EDITAR           => ['Administração', 'Alterar nome e descrição de um perfil.'],
            self::PERFIS_REMOVER          => ['Administração', 'Remover perfis sem utilizadores associados.'],
            self::PERFIS_GERIR_PERMISSOES => ['Administração', 'Atribuir e revogar permissões a perfis.'],

            self::LOGS_LER => ['Auditoria', 'Consultar o registo de auditoria.'],
        ];

        /** @return string[] */
        public static function chaves(): array {
            return array_keys(self::CATALOGO);
        }

        public static function existe(string $chave): bool {
            return isset(self::CATALOGO[$chave]);
        }
    }

?>
