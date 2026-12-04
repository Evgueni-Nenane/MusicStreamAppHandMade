<?php

    /**
     * Disco compacto do catálogo.
     *
     * Guarda os metadados e as listas de códigos das relações. As listas
     * são normalizadas para inteiros positivos e sem duplicados.
     */
    class Disco {

        private $codigo;
        private string $titulo;
        private string $genero;
        private ?float $preco;
        private ?int $anoEdicao;
        private ?string $dataEdicao;
        private ?int $editora;
        private array $generos;
        private array $gravadoras;
        private array $cantores;
        private array $compositores;
        private array $musicos;
        private array $produtores;

        private ?string $editoraNome = null;
        private ?string $generosNomes = null;
        private ?string $gravadorasNomes = null;
        private ?int $totalFaixas = null;

        public function __construct(
            $codigo = null,
            $titulo = '',
            $genero = '',
            $preco = null,
            $anoEdicao = null,
            $dataEdicao = null,
            $editora = null,
            array $generos = [],
            array $gravadoras = [],
            array $cantores = [],
            array $compositores = [],
            array $musicos = [],
            array $produtores = []
        ) {
            $this->codigo = $codigo;
            $this->titulo = self::normalizar((string) $titulo);
            $this->genero = self::normalizar((string) $genero);
            $this->preco = $preco === null || $preco === '' ? null : (float) $preco;
            $this->anoEdicao = $anoEdicao === null || $anoEdicao === '' ? null : (int) $anoEdicao;
            $this->dataEdicao = $dataEdicao === null || $dataEdicao === '' ? null : (string) $dataEdicao;
            $this->editora = $editora === null || $editora === '' ? null : (int) $editora;
            $this->generos = self::normalizarCodigos($generos);
            $this->gravadoras = self::normalizarCodigos($gravadoras);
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
            $tamanhoTitulo = mb_strlen($this->titulo, 'UTF-8');

            if ($tamanhoTitulo < 2) {
                $erros['titulo'] = 'O título deve ter pelo menos 2 caracteres.';
            } elseif ($tamanhoTitulo > 150) {
                $erros['titulo'] = 'O título não pode exceder 150 caracteres.';
            }

            if (mb_strlen($this->genero, 'UTF-8') > 50) {
                $erros['genero'] = 'O género não pode exceder 50 caracteres.';
            }

            if ($this->preco !== null && $this->preco < 0) {
                $erros['preco'] = 'O preço não pode ser negativo.';
            }

            $anoMaximo = (int) date('Y') + 1;

            if ($this->anoEdicao !== null && ($this->anoEdicao < 1900 || $this->anoEdicao > $anoMaximo)) {
                $erros['anoEdicao'] = 'Indique um ano de edição válido.';
            }

            if ($this->dataEdicao !== null) {
                $data = DateTime::createFromFormat('Y-m-d', $this->dataEdicao);

                if (!$data || $data->format('Y-m-d') !== $this->dataEdicao) {
                    $erros['dataEdicao'] = 'Indique uma data no formato AAAA-MM-DD.';
                }
            }

            if ($this->editora !== null && $this->editora <= 0) {
                $erros['editora'] = 'Indique uma editora válida.';
            }

            return $erros;
        }

        public function getCodigo() {
            return $this->codigo;
        }

        public function setCodigo($codigo) {
            $this->codigo = $codigo;
        }

        public function getTitulo(): string {
            return $this->titulo;
        }

        public function setTitulo($titulo): void {
            $this->titulo = self::normalizar((string) $titulo);
        }

        public function getGenero(): string {
            return $this->genero;
        }

        public function setGenero($genero): void {
            $this->genero = self::normalizar((string) $genero);
        }

        public function getPreco(): ?float {
            return $this->preco;
        }

        public function setPreco($preco): void {
            $this->preco = $preco === null || $preco === '' ? null : (float) $preco;
        }

        public function getAnoEdicao(): ?int {
            return $this->anoEdicao;
        }

        public function setAnoEdicao($anoEdicao): void {
            $this->anoEdicao = $anoEdicao === null || $anoEdicao === '' ? null : (int) $anoEdicao;
        }

        public function getDataEdicao(): ?string {
            return $this->dataEdicao;
        }

        public function setDataEdicao($dataEdicao): void {
            $this->dataEdicao = $dataEdicao === null || $dataEdicao === '' ? null : (string) $dataEdicao;
        }

        public function getEditora(): ?int {
            return $this->editora;
        }

        public function setEditora($editora): void {
            $this->editora = $editora === null || $editora === '' ? null : (int) $editora;
        }

        /** @return int[] */
        public function getGeneros(): array {
            return $this->generos;
        }

        /** @return int[] */
        public function getGravadoras(): array {
            return $this->gravadoras;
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

        public function setGeneros(array $generos): void {
            $this->generos = self::normalizarCodigos($generos);
        }

        public function setGravadoras(array $gravadoras): void {
            $this->gravadoras = self::normalizarCodigos($gravadoras);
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

        public function getEditoraNome(): ?string {
            return $this->editoraNome;
        }

        public function setEditoraNome(?string $editoraNome): void {
            $this->editoraNome = $editoraNome;
        }

        public function getGenerosNomes(): ?string {
            return $this->generosNomes;
        }

        public function setGenerosNomes(?string $generosNomes): void {
            $this->generosNomes = $generosNomes;
        }

        public function getGravadorasNomes(): ?string {
            return $this->gravadorasNomes;
        }

        public function setGravadorasNomes(?string $gravadorasNomes): void {
            $this->gravadorasNomes = $gravadorasNomes;
        }

        public function getTotalFaixas(): ?int {
            return $this->totalFaixas;
        }

        public function setTotalFaixas(?int $totalFaixas): void {
            $this->totalFaixas = $totalFaixas;
        }

        public function toArray(): array {
            return [
                'codigo' => $this->codigo !== null ? (int) $this->codigo : null,
                'titulo' => $this->titulo,
                'genero' => $this->genero,
                'preco' => $this->preco,
                'anoEdicao' => $this->anoEdicao,
                'dataEdicao' => $this->dataEdicao,
                'editora' => $this->editora,
                'editoraNome' => $this->editoraNome,
                'generos' => $this->generos,
                'generosNomes' => $this->generosNomes,
                'gravadoras' => $this->gravadoras,
                'gravadorasNomes' => $this->gravadorasNomes,
                'cantores' => $this->cantores,
                'compositores' => $this->compositores,
                'musicos' => $this->musicos,
                'produtores' => $this->produtores,
                'totalFaixas' => $this->totalFaixas,
            ];
        }

        public function __toString() {
            return $this->titulo;
        }
    }

?>
