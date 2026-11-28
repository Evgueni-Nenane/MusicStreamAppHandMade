<?php

    /**
     * Permissão atómica, identificada por uma chave estável
     * no formato recurso.acao (ex.: instrumentos.criar).
     */
    class Permissao {

        private $codigo;
        private $chave;
        private $modulo;
        private $descricao;
        private $sistema;

        public function __construct($codigo = null, $chave = null, $modulo = '', $descricao = '', $sistema = false) {
            $this->codigo = $codigo;
            $this->chave = $chave;
            $this->modulo = $modulo;
            $this->descricao = $descricao;
            $this->sistema = (bool) $sistema;
        }

        public function getCodigoPermissao() {
            return $this->codigo;
        }

        public function getChavePermissao() {
            return $this->chave;
        }

        public function getModulo() {
            return $this->modulo;
        }

        public function getDescricao() {
            return $this->descricao;
        }

        public function isSistema() {
            return $this->sistema;
        }

        public function __toString() {
            return (string) $this->chave;
        }
    }

?>
