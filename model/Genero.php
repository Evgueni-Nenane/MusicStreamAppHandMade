<?php

    /**
     * Género musical do vocabulário controlado.
     *
     * Entidade pequena: normaliza o nome e valida invariantes. Não conhece
     * SQL, sessão nem permissões.
     */
    class Genero {

        private $codigo;
        private $nome;

        public function __construct($codigo = null, $nome = '') {
            $this->codigo = $codigo;
            $this->nome = self::normalizar((string) $nome);
        }

        public static function normalizar(string $nome): string {
            $nome = trim($nome);
            $nome = preg_replace('/\s+/u', ' ', $nome);

            return $nome ?? '';
        }

        /** @return array<string, string> */
        public function validar(): array {
            $erros = [];
            $tamanho = mb_strlen($this->nome, 'UTF-8');

            if ($tamanho < 2) {
                $erros['nome'] = 'O nome deve ter pelo menos 2 caracteres.';
            } elseif ($tamanho > 50) {
                $erros['nome'] = 'O nome não pode exceder 50 caracteres.';
            }

            return $erros;
        }

        public function getCodigo() {
            return $this->codigo;
        }

        public function setCodigo($codigo) {
            $this->codigo = $codigo;
        }

        public function getNome() {
            return $this->nome;
        }

        public function setNome($nome) {
            $this->nome = self::normalizar((string) $nome);
        }

        public function toArray(): array {
            return [
                'codigo' => $this->codigo !== null ? (int) $this->codigo : null,
                'nome' => $this->nome,
            ];
        }

        public function __toString() {
            return (string) $this->nome;
        }
    }

?>
