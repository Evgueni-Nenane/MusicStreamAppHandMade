<?php

    /**
     * Artista do catálogo: músico, cantor ou compositor.
     *
     * As três entidades partilham os mesmos dados de contacto; apenas o
     * músico tem nome artístico e instrumentos associados. O tipo é sempre
     * validado contra a lista conhecida.
     */
    class Artista {

        public const TIPOS = ['musico', 'cantor', 'compositor'];

        private $codigo;
        private string $tipo;
        private string $nome;
        private string $apelido;
        private string $nomeArtistico;
        private string $contacto;
        private string $email;
        private array $instrumentos;

        public function __construct(
            $codigo = null,
            string $tipo = 'musico',
            $nome = '',
            $apelido = '',
            $nomeArtistico = '',
            $contacto = '',
            $email = '',
            array $instrumentos = []
        ) {
            $this->codigo = $codigo;
            $this->tipo = self::normalizarTipo($tipo);
            $this->nome = self::normalizar((string) $nome);
            $this->apelido = self::normalizar((string) $apelido);
            $this->nomeArtistico = self::normalizar((string) $nomeArtistico);
            $this->contacto = self::normalizar((string) $contacto);
            $this->email = trim((string) $email);
            $this->instrumentos = self::normalizarCodigos($instrumentos);
        }

        public static function normalizar(string $valor): string {
            $valor = trim($valor);
            $valor = preg_replace('/\s+/u', ' ', $valor);

            return $valor ?? '';
        }

        public static function normalizarTipo(string $tipo): string {
            $tipo = strtolower(trim($tipo));

            return in_array($tipo, self::TIPOS, true) ? $tipo : 'musico';
        }

        public static function tipoValido(string $tipo): bool {
            return in_array(strtolower(trim($tipo)), self::TIPOS, true);
        }

        /** @return int[] */
        public static function normalizarCodigos(array $codigos): array {
            $resultado = [];

            foreach ($codigos as $codigo) {
                if (is_numeric($codigo) && (int) $codigo > 0) {
                    $resultado[] = (int) $codigo;
                }
            }

            return array_values(array_unique($resultado));
        }

        /** @return array<string, string> */
        public function validar(): array {
            $erros = [];
            $tamanhoNome = mb_strlen($this->nome, 'UTF-8');

            if ($tamanhoNome < 2) {
                $erros['nome'] = 'O nome deve ter pelo menos 2 caracteres.';
            } elseif ($tamanhoNome > 50) {
                $erros['nome'] = 'O nome não pode exceder 50 caracteres.';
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

        public function setTipo(string $tipo): void {
            $this->tipo = self::normalizarTipo($tipo);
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

        /** @return int[] */
        public function getInstrumentos(): array {
            return $this->instrumentos;
        }

        /** @param int[] $instrumentos */
        public function setInstrumentos(array $instrumentos): void {
            $this->instrumentos = self::normalizarCodigos($instrumentos);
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
                'instrumentos' => $this->instrumentos,
            ];
        }

        public function __toString() {
            return $this->getNomeCompleto();
        }
    }

?>
