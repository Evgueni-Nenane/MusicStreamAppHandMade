<?php

    /**
     * Entidade de produção: produtor, gravadora ou editora.
     *
     * As três entidades são tratadas por um único modelo porque partilham
     * nome e contactos; os campos específicos ficam vazios quando não se
     * aplicam ao tipo.
     */
    class EntidadeProducao {

        public const TIPOS = ['produtor', 'gravadora', 'editora'];

        private $codigo;
        private string $tipo;
        private string $nome;
        private string $apelido;
        private string $nomeArtistico;
        private string $contacto;
        private string $email;
        private string $endereco;

        public function __construct(
            $codigo = null,
            string $tipo = 'produtor',
            $nome = '',
            $apelido = '',
            $nomeArtistico = '',
            $contacto = '',
            $email = '',
            $endereco = ''
        ) {
            $this->codigo = $codigo;
            $this->tipo = self::normalizarTipo($tipo);
            $this->nome = self::normalizar((string) $nome);
            $this->apelido = self::normalizar((string) $apelido);
            $this->nomeArtistico = self::normalizar((string) $nomeArtistico);
            $this->contacto = self::normalizar((string) $contacto);
            $this->email = trim((string) $email);
            $this->endereco = self::normalizar((string) $endereco);
        }

        public static function normalizar(string $valor): string {
            $valor = trim($valor);
            $valor = preg_replace('/\s+/u', ' ', $valor);

            return $valor ?? '';
        }

        public static function normalizarTipo(string $tipo): string {
            $tipo = strtolower(trim($tipo));

            return in_array($tipo, self::TIPOS, true) ? $tipo : 'produtor';
        }

        public static function tipoValido(string $tipo): bool {
            return in_array(strtolower(trim($tipo)), self::TIPOS, true);
        }

        /** @return array<string, string> */
        public function validar(): array {
            $erros = [];
            $tamanhoNome = mb_strlen($this->nome, 'UTF-8');
            $maxNome = $this->tipo === 'produtor' ? 50 : 100;

            if ($tamanhoNome < 2) {
                $erros['nome'] = 'O nome deve ter pelo menos 2 caracteres.';
            } elseif ($tamanhoNome > $maxNome) {
                $erros['nome'] = 'O nome não pode exceder ' . $maxNome . ' caracteres.';
            }

            if (mb_strlen($this->apelido, 'UTF-8') > 50) {
                $erros['apelido'] = 'O apelido não pode exceder 50 caracteres.';
            }

            if (mb_strlen($this->nomeArtistico, 'UTF-8') > 50) {
                $erros['nomeArtistico'] = 'O nome artístico não pode exceder 50 caracteres.';
            }

            if (mb_strlen($this->contacto, 'UTF-8') > 20) {
                $erros['contacto'] = 'O contacto não pode exceder 20 caracteres.';
            }

            if ($this->email !== '' && filter_var($this->email, FILTER_VALIDATE_EMAIL) === false) {
                $erros['email'] = 'Indique um email válido.';
            }

            if (mb_strlen($this->email, 'UTF-8') > 100) {
                $erros['email'] = 'O email não pode exceder 100 caracteres.';
            }

            if (mb_strlen($this->endereco, 'UTF-8') > 150) {
                $erros['endereco'] = 'O endereço não pode exceder 150 caracteres.';
            }

            return $erros;
        }

        public function getCodigo() {
            return $this->codigo;
        }

        public function setCodigo($codigo) {
            $this->codigo = $codigo;
        }

        public function getTipo(): string {
            return $this->tipo;
        }

        public function getNome(): string {
            return $this->nome;
        }

        public function setNome($nome): void {
            $this->nome = self::normalizar((string) $nome);
        }

        public function getApelido(): string {
            return $this->apelido;
        }

        public function setApelido($apelido): void {
            $this->apelido = self::normalizar((string) $apelido);
        }

        public function getNomeArtistico(): string {
            return $this->nomeArtistico;
        }

        public function setNomeArtistico($nomeArtistico): void {
            $this->nomeArtistico = self::normalizar((string) $nomeArtistico);
        }

        public function getContacto(): string {
            return $this->contacto;
        }

        public function setContacto($contacto): void {
            $this->contacto = self::normalizar((string) $contacto);
        }

        public function getEmail(): string {
            return $this->email;
        }

        public function setEmail($email): void {
            $this->email = trim((string) $email);
        }

        public function getEndereco(): string {
            return $this->endereco;
        }

        public function setEndereco($endereco): void {
            $this->endereco = self::normalizar((string) $endereco);
        }

        public function getNomeCompleto(): string {
            return trim($this->nome . ' ' . $this->apelido);
        }

        public function toArray(): array {
            return [
                'codigo' => $this->codigo !== null ? (int) $this->codigo : null,
                'tipo' => $this->tipo,
                'nome' => $this->nome,
                'apelido' => $this->apelido,
                'nomeArtistico' => $this->nomeArtistico,
                'nomeCompleto' => $this->getNomeCompleto(),
                'contacto' => $this->contacto,
                'email' => $this->email,
                'endereco' => $this->endereco,
            ];
        }

        public function __toString() {
            return $this->getNomeCompleto();
        }
    }

?>
