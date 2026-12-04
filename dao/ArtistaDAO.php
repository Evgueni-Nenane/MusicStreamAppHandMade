<?php

    require_once __DIR__ . '/../model/Artista.php';
    require_once __DIR__ . '/Connection.php';

    /**
     * Acesso às três tabelas de artistas.
     *
     * As colunas diferem entre músicos, cantores e compositores; o DAO
     * traduz cada tipo para a tabela e nomes de coluna corretos.
     */
    class ArtistaDAO {

        private const MAPA = [
            'musico' => [
                'tabela' => 'Musico',
                'pk' => 'Codigo_Musico',
                'nome' => 'Nome_Musico',
                'apelido' => 'Apelido_Musico',
                'artistico' => 'Nome_Art_Musico',
                'contacto' => 'Contacto_Musico',
                'email' => 'Email_Musico',
            ],
            'cantor' => [
                'tabela' => 'Cantor',
                'pk' => 'Codigo_Cantor',
                'nome' => 'Nome_Cantor',
                'apelido' => 'Apelido_Cantor',
                'artistico' => null,
                'contacto' => 'Contacto_Cantor',
                'email' => 'Email_Cantor',
            ],
            'compositor' => [
                'tabela' => 'Compositor',
                'pk' => 'Codigo_Compositor',
                'nome' => 'Nome_Compositor',
                'apelido' => 'Apelido_Compositor',
                'artistico' => null,
                'contacto' => 'Contacto_Compositor',
                'email' => 'Email_Compositor',
            ],
        ];

        private $conn;
        private string $tipo;
        private array $mapa;

        public function __construct(string $tipo, $conn = null) {
            if (!isset(self::MAPA[$tipo])) {
                throw new InvalidArgumentException('Tipo de artista inválido.');
            }

            $this->tipo = $tipo;
            $this->mapa = self::MAPA[$tipo];
            $this->conn = $conn ?? Connection::connectionDB();
        }

        public function begin(): void {
            $this->conn->begin_transaction();
        }

        public function commit(): void {
            $this->conn->commit();
        }

        public function rollback(): void {
            $this->conn->rollback();
        }

        /** @return Artista[] */
        public function listarTodos(string $pesquisa = ''): array {
            $m = $this->mapa;

            $sql = "SELECT {$m['pk']} AS codigo,
                           {$m['nome']} AS nome,
                           {$m['apelido']} AS apelido,
                           " . ($m['artistico'] !== null ? $m['artistico'] : 'NULL') . " AS artistico,
                           {$m['contacto']} AS contacto,
                           {$m['email']} AS email
                    FROM {$m['tabela']}";

            $parametros = [];
            $tipos = '';

            if ($pesquisa !== '') {
                $sql .= " WHERE {$m['nome']} LIKE ? OR {$m['apelido']} LIKE ?";
                $parametros[] = '%' . $pesquisa . '%';
                $parametros[] = '%' . $pesquisa . '%';
                $tipos = 'ss';
            }

            $sql .= " ORDER BY {$m['nome']}, {$m['apelido']}";

            $stmt = $this->conn->prepare($sql);

            if ($parametros !== []) {
                $stmt->bind_param($tipos, ...$parametros);
            }

            $stmt->execute();
            $resultado = $stmt->get_result();
            $artistas = [];

            while ($linha = $resultado->fetch_assoc()) {
                $artista = $this->hidratar($linha);

                if ($this->tipo === 'musico') {
                    $artista->setInstrumentos($this->codigosInstrumentos($artista->getCodigo()));
                }

                $artistas[] = $artista;
            }

            return $artistas;
        }

        public function buscarPorId(int $codigo): ?Artista {
            $m = $this->mapa;

            $sql = "SELECT {$m['pk']} AS codigo,
                           {$m['nome']} AS nome,
                           {$m['apelido']} AS apelido,
                           " . ($m['artistico'] !== null ? $m['artistico'] : 'NULL') . " AS artistico,
                           {$m['contacto']} AS contacto,
                           {$m['email']} AS email
                    FROM {$m['tabela']}
                    WHERE {$m['pk']} = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);
            $stmt->execute();
            $linha = $stmt->get_result()->fetch_assoc();

            if (!$linha) {
                return null;
            }

            $artista = $this->hidratar($linha);

            if ($this->tipo === 'musico') {
                $artista->setInstrumentos($this->codigosInstrumentos($codigo));
            }

            return $artista;
        }

        public function existeNome(string $nome, string $apelido, ?int $ignorar = null): bool {
            $m = $this->mapa;

            $sql = "SELECT COUNT(*) AS total
                    FROM {$m['tabela']}
                    WHERE LOWER({$m['nome']}) = LOWER(?)
                      AND LOWER(COALESCE({$m['apelido']}, '')) = LOWER(?)";

            if ($ignorar !== null) {
                $sql .= " AND {$m['pk']} <> ?";
            }

            $stmt = $this->conn->prepare($sql);

            if ($ignorar !== null) {
                $stmt->bind_param('ssi', $nome, $apelido, $ignorar);
            } else {
                $stmt->bind_param('ss', $nome, $apelido);
            }

            $stmt->execute();

            return (int) $stmt->get_result()->fetch_assoc()['total'] > 0;
        }

        /** @return int id inserido, -1 erro */
        public function inserir(Artista $artista): int {
            $m = $this->mapa;

            $colunas = [$m['nome'], $m['apelido'], $m['contacto'], $m['email']];
            $tipos = 'ssss';
            $valores = [
                $artista->getNome(),
                $artista->getApelido(),
                $artista->getContacto(),
                $artista->getEmail(),
            ];

            if ($m['artistico'] !== null) {
                $colunas[] = $m['artistico'];
                $tipos .= 's';
                $valores[] = $artista->getNomeArtistico();
            }

            $sql = "INSERT INTO {$m['tabela']} (" . implode(', ', $colunas) . ")
                    VALUES (" . implode(', ', array_fill(0, count($colunas), '?')) . ")";

            $stmt = $this->conn->prepare($sql);

            try {
                $stmt->bind_param($tipos, ...$valores);

                if ($stmt->execute()) {
                    return (int) $this->conn->insert_id;
                }
            } catch (mysqli_sql_exception $e) {
                error_log('[ArtistaDAO::inserir] ' . $e->getMessage());
            }

            return -1;
        }

        public function atualizar(Artista $artista): bool {
            $m = $this->mapa;

            $sets = [
                "{$m['nome']} = ?",
                "{$m['apelido']} = ?",
                "{$m['contacto']} = ?",
                "{$m['email']} = ?",
            ];
            $tipos = 'ssss';
            $valores = [
                $artista->getNome(),
                $artista->getApelido(),
                $artista->getContacto(),
                $artista->getEmail(),
            ];

            if ($m['artistico'] !== null) {
                $sets[] = "{$m['artistico']} = ?";
                $tipos .= 's';
                $valores[] = $artista->getNomeArtistico();
            }

            $tipos .= 'i';
            $valores[] = (int) $artista->getCodigo();

            $sql = "UPDATE {$m['tabela']} SET " . implode(', ', $sets) . "
                    WHERE {$m['pk']} = ?";

            $stmt = $this->conn->prepare($sql);

            try {
                $stmt->bind_param($tipos, ...$valores);

                return $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                error_log('[ArtistaDAO::atualizar] ' . $e->getMessage());
                return false;
            }
        }

        public function remover(int $codigo): bool {
            $m = $this->mapa;
            $sql = "DELETE FROM {$m['tabela']} WHERE {$m['pk']} = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);

            try {
                $stmt->execute();
                return $stmt->affected_rows > 0;
            } catch (mysqli_sql_exception $e) {
                error_log('[ArtistaDAO::remover] ' . $e->getMessage());
                return false;
            }
        }

        public function contarRelacoes(int $codigo): int {
            if ($this->tipo === 'musico') {
                $sql = "SELECT
                            (SELECT COUNT(*) FROM Musico_DC WHERE Codigo_Musico = ?) +
                            (SELECT COUNT(*) FROM Faixa_Musico WHERE Codigo_Musico = ?) AS total";
            } elseif ($this->tipo === 'cantor') {
                $sql = "SELECT
                            (SELECT COUNT(*) FROM Cantor_DC WHERE Codigo_Cantor = ?) +
                            (SELECT COUNT(*) FROM Faixa_Cantor WHERE Codigo_Cantor = ?) AS total";
            } else {
                $sql = "SELECT
                            (SELECT COUNT(*) FROM Compositor_DC WHERE Codigo_Compositor = ?) +
                            (SELECT COUNT(*) FROM Faixa_Compositor WHERE Codigo_Compositor = ?) AS total";
            }

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('ii', $codigo, $codigo);
            $stmt->execute();

            return (int) $stmt->get_result()->fetch_assoc()['total'];
        }

        /** @return int[] */
        public function codigosInstrumentos(int $codigoMusico): array {
            $sql = "SELECT Codigo_Instr FROM Musico_Instrumento WHERE Codigo_Musico = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigoMusico);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $codigos = [];

            while ($linha = $resultado->fetch_assoc()) {
                $codigos[] = (int) $linha['Codigo_Instr'];
            }

            return $codigos;
        }

        /** @return array<int, array{codigo: int, nome: string}> */
        public function instrumentosDoMusico(int $codigoMusico): array {
            $sql = "SELECT i.Codigo, i.NomeInstrumento
                    FROM Instrumento i
                    INNER JOIN Musico_Instrumento mi ON mi.Codigo_Instr = i.Codigo
                    WHERE mi.Codigo_Musico = ?
                    ORDER BY i.NomeInstrumento";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigoMusico);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $instrumentos = [];

            while ($linha = $resultado->fetch_assoc()) {
                $instrumentos[] = [
                    'codigo' => (int) $linha['Codigo'],
                    'nome' => $linha['NomeInstrumento'],
                ];
            }

            return $instrumentos;
        }

        /** @param int[] $codigos */
        public function sincronizarInstrumentos(int $codigoMusico, array $codigos): void {
            $sql = "DELETE FROM Musico_Instrumento WHERE Codigo_Musico = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigoMusico);
            $stmt->execute();

            if ($codigos === []) {
                return;
            }

            $sql = "INSERT INTO Musico_Instrumento (Codigo_Musico, Codigo_Instr) VALUES (?, ?)";
            $stmt = $this->conn->prepare($sql);

            foreach ($codigos as $codigoInstrumento) {
                $stmt->bind_param('ii', $codigoMusico, $codigoInstrumento);
                $stmt->execute();
            }
        }

        /**
         * Devolve apenas os códigos de instrumento que existem.
         *
         * @param int[] $codigos
         * @return int[]
         */
        public function instrumentosExistentes(array $codigos): array {
            if ($codigos === []) {
                return [];
            }

            $marcadores = implode(', ', array_fill(0, count($codigos), '?'));
            $sql = "SELECT Codigo FROM Instrumento WHERE Codigo IN ($marcadores)";
            $stmt = $this->conn->prepare($sql);
            $tipos = str_repeat('i', count($codigos));
            $stmt->bind_param($tipos, ...$codigos);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $existentes = [];

            while ($linha = $resultado->fetch_assoc()) {
                $existentes[] = (int) $linha['Codigo'];
            }

            return $existentes;
        }

        private function hidratar(array $linha): Artista {
            return new Artista(
                (int) $linha['codigo'],
                $this->tipo,
                $linha['nome'] ?? '',
                $linha['apelido'] ?? '',
                $linha['artistico'] ?? '',
                $linha['contacto'] ?? '',
                $linha['email'] ?? ''
            );
        }
    }

?>
