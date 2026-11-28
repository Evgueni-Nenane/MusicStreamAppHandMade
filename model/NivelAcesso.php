<?php

    /**
     * Perfil de acesso (papel RBAC).
     *
     * Não tem lógica de autorização: é um contentor de permissões,
     * identificado por CodigoNivel. A ligação às permissões vive em
     * NivelPermissao e é resolvida pelo PermissaoDAO.
     */
    class NivelAcesso {

        private $codigo;
        private $nome;
        private $descricao;
        private $sistema;

        public function __construct($codigo = null, $nome = null, $descricao = null, $sistema = false) {
            $this->codigo = $codigo;
            $this->nome = $nome;
            $this->descricao = $descricao;
            $this->sistema = (bool) $sistema;
        }

        public function getCodigoNivel() {
            return $this->codigo;
        }
        public function setCodigoNivel($codigo) {
            return $this->codigo = $codigo;
        }

        public function getNomeNivel() {
            return $this->nome;
        }
        public function setNomeNivel($nome) {
            return $this->nome = $nome;
        }

        public function getDescricao() {
            return $this->descricao;
        }
        public function setDescricao($descricao) {
            return $this->descricao = $descricao;
        }

        public function isSistema() {
            return $this->sistema;
        }
        public function setSistema($sistema) {
            return $this->sistema = (bool) $sistema;
        }

        public function __toString() {
            return (string) $this->nome;
        }
    }

?>
