<?php

    /**
     * Faixa de um disco.
     *
     * A duração é guardada em HH:MM:SS, que é o formato aceite pela coluna
     * TIME do MySQL e o mesmo usado pela interface.
     */
    class Faixa {

        private $codigo;
        private ?int $idDisco;
        private ?int $numero;
        private string $nome;
        private string $artistaPrincipal;
        private string $duracao;
        private array $cantores;
        private array $compositores;
        private array $musicos;
        private array $produtores;

        public function __construct(
            $codigo = null,
            $idDisco = null,
            $numero = null,
            $nome = '',
            $artistaPrincipal = '',
            $duracao = '',
            array $cantores = [],
            array $compositores = [],
            array $musicos = [],
            array $produtores = []
        ) {
            $this->codigo = $codigo;
            $this->idDisco = $idDisco === null || $idDisco === '' ? null : (int) $idDisco;
            $this->numero = $numero === null || $numero === '' ? null : (int) $numero;
            $this->nome = self::normalizar((string) $nome);
            $this->artistaPrincipal = self::normalizar((string) $artistaPrincipal);
            $this->duracao = trim((string) $duracao);
            $this->cantores = self::normalizarCodigos($cantores);
            $this->compositores = self::normalizarCodigos($compositores);
            $this->musicos = self::normalizarCodigos($musicos);
            $this->produtores = self::normalizarCodigos($produtores);
        }

        public static function normalizar(string $valor): string {
            $valor = trim($valor);
            $valor = preg_replace('/\s+/u', ' ', $valor);

            return $valor ?? '';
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

            if ($this->idDisco === null || $this->idDisco <= 0) {
                $erros['idDisco'] = 'Indique o disco da faixa.';
            }

            if ($this->numero === null || $this->numero <= 0) {
                $erros['numero'] = 'O número da faixa deve ser positivo.';
            }

            $tamanhoNome = mb_strlen($this->nome, 'UTF-8');

            if ($tamanhoNome < 1) {
                $erros['nome'] = 'O nome da faixa é obrigatório.';
            } elseif ($tamanhoNome > 150) {
                $erros['nome'] = 'O nome da faixa não pode exceder 150 caracteres.';
            }

            if (mb_strlen($this->artistaPrincipal, 'UTF-8') > 100) {
                $erros['artistaPrincipal'] = 'O artista principal não pode exceder 100 caracteres.';
            }

            if ($this->duracao !== '' && !preg_match('/^\d{1,3}:[0-5]\d:[0-5]\d$/', $this->duracao)) {
                $erros['duracao'] = 'Indique a duração no formato HH:MM:SS.';
            }

            return $erros;
        }

        public function getCodigo() {
            return $this->codigo;
        }

        public function setCodigo($codigo) {
            $this->codigo = $codigo;
        }

        public function getIdDisco(): ?int {
            return $this->idDisco;
        }

        public function setIdDisco($idDisco): void {
            $this->idDisco = $idDisco === null || $idDisco === '' ? null : (int) $idDisco;
        }

        public function getNumero(): ?int {
            return $this->numero;
        }

        public function setNumero($numero): void {
            $this->numero = $numero === null || $numero === '' ? null : (int) $numero;
        }

        public function getNome(): string {
            return $this->nome;
        }

        public function setNome($nome): void {
            $this->nome = self::normalizar((string) $nome);
        }

        public function getArtistaPrincipal(): string {
            return $this->artistaPrincipal;
        }

        public function setArtistaPrincipal($artistaPrincipal): void {
            $this->artistaPrincipal = self::normalizar((string) $artistaPrincipal);
        }

        public function getDuracao(): string {
            return $this->duracao;
        }

        public function setDuracao($duracao): void {
            $this->duracao = trim((string) $duracao);
        }

        /** @return int[] */
        public function getCantores(): array {
            return $this->cantores;
        }

        /** @return int[] */
        public function getCompositores(): array {
            return $this->compositores;
        }

        /** @return int[] */
        public function getMusicos(): array {
            return $this->musicos;
        }

        /** @return int[] */
        public function getProdutores(): array {
            return $this->produtores;
        }

        public function setCantores(array $cantores): void {
            $this->cantores = self::normalizarCodigos($cantores);
        }

        public function setCompositores(array $compositores): void {
            $this->compositores = self::normalizarCodigos($compositores);
        }

        public function setMusicos(array $musicos): void {
            $this->musicos = self::normalizarCodigos($musicos);
        }

        public function setProdutores(array $produtores): void {
            $this->produtores = self::normalizarCodigos($produtores);
        }

        public function toArray(): array {
            return [
                'codigo' => $this->codigo !== null ? (int) $this->codigo : null,
                'idDisco' => $this->idDisco,
                'numero' => $this->numero,
                'nome' => $this->nome,
                'artistaPrincipal' => $this->artistaPrincipal,
                'duracao' => $this->duracao,
                'cantores' => $this->cantores,
                'compositores' => $this->compositores,
                'musicos' => $this->musicos,
                'produtores' => $this->produtores,
            ];
        }

        public function __toString() {
            return $this->nome;
        }
    }

?>
