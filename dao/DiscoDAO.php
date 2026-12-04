<?php

    require_once __DIR__ . '/../model/Disco.php';
    require_once __DIR__ . '/Connection.php';

    /**
     * Acesso ao disco e às suas tabelas de relação.
     *
     * As operações que alteram o disco e as relações são sempre executadas
     * na mesma ligação e dentro de uma transação controlada pelo service.
     */
    class DiscoDAO {

        private $conn;

        public function __construct($conn = null) {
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

        /** @return Disco[] */
        public function listarTodos(string $pesquisa = ''): array {
            $sql = "SELECT d.Codigo_Disco AS codigo,
                           d.Titulo AS titulo,
                           d.Genero AS genero,
                           d.Preco AS preco,
                           d.Ano_Edicao AS anoEdicao,
                           e.Data_Edicao AS dataEdicao,
                           ed.Codigo_Editora AS editora,
                           ed.Nome_Editora AS editoraNome,
                           (SELECT COUNT(*) FROM Faixa f
                             WHERE f.idDisco = d.Codigo_Disco) AS totalFaixas,
                           (SELECT GROUP_CONCAT(g.Nome_Genero ORDER BY g.Nome_Genero SEPARATOR ', ')
                              FROM Disco_Genero dg
                              INNER JOIN Genero g ON g.Codigo_Genero = dg.Codigo_Genero
                             WHERE dg.Codigo_DC = d.Codigo_Disco) AS generosNomes,
                           (SELECT GROUP_CONCAT(gr.Nome_Gravadora ORDER BY gr.Nome_Gravadora SEPARATOR ', ')
                              FROM GravadoraDisco gd
                              INNER JOIN Gravadora gr ON gr.Codigo_Gravadora = gd.Codigo_Gravadora
                             WHERE gd.Codigo_Disco = d.Codigo_Disco) AS gravadorasNomes
                    FROM Disco_Compacto d
                    LEFT JOIN Edicao e ON e.Codigo_Disco = d.Codigo_Disco
                    LEFT JOIN Editora ed ON ed.Codigo_Editora = e.Codigo_Editora";

            $parametros = [];
            $tipos = '';

            if ($pesquisa !== '') {
                $sql .= " WHERE d.Titulo LIKE ? OR d.Genero LIKE ?";
                $parametros[] = '%' . $pesquisa . '%';
                $parametros[] = '%' . $pesquisa . '%';
                $tipos = 'ss';
            }

            $sql .= " ORDER BY d.Titulo";

            $stmt = $this->conn->prepare($sql);

            if ($parametros !== []) {
                $stmt->bind_param($tipos, ...$parametros);
            }

            $stmt->execute();
            $resultado = $stmt->get_result();
            $discos = [];

            while ($linha = $resultado->fetch_assoc()) {
                $disco = new Disco(
                    (int) $linha['codigo'],
                    $linha['titulo'],
                    $linha['genero'] ?? '',
                    $linha['preco'],
                    $linha['anoEdicao'],
                    $linha['dataEdicao'],
                    $linha['editora']
                );

                $disco->setEditoraNome($linha['editoraNome']);
                $disco->setGenerosNomes($linha['generosNomes']);
                $disco->setGravadorasNomes($linha['gravadorasNomes']);
                $disco->setTotalFaixas((int) $linha['totalFaixas']);

                $discos[] = $disco;
            }

            return $discos;
        }

        public function buscarPorId(int $codigo): ?Disco {
            $sql = "SELECT d.Codigo_Disco AS codigo,
                           d.Titulo AS titulo,
                           d.Genero AS genero,
                           d.Preco AS preco,
                           d.Ano_Edicao AS anoEdicao,
                           e.Data_Edicao AS dataEdicao,
                           ed.Codigo_Editora AS editora,
                           ed.Nome_Editora AS editoraNome
                    FROM Disco_Compacto d
                    LEFT JOIN Edicao e ON e.Codigo_Disco = d.Codigo_Disco
                    LEFT JOIN Editora ed ON ed.Codigo_Editora = e.Codigo_Editora
                    WHERE d.Codigo_Disco = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);
            $stmt->execute();
            $linha = $stmt->get_result()->fetch_assoc();

            if (!$linha) {
                return null;
            }

            $disco = new Disco(
                (int) $linha['codigo'],
                $linha['titulo'],
                $linha['genero'] ?? '',
                $linha['preco'],
                $linha['anoEdicao'],
                $linha['dataEdicao'],
                $linha['editora']
            );

            $disco->setEditoraNome($linha['editoraNome']);
            $disco->setGeneros(array_column($this->generosDoDisco($codigo), 'codigo'));
            $disco->setGravadoras(array_column($this->gravadorasDoDisco($codigo), 'codigo'));
            $disco->setCantores(array_column($this->cantoresDoDisco($codigo), 'codigo'));
            $disco->setCompositores(array_column($this->compositoresDoDisco($codigo), 'codigo'));
            $disco->setMusicos(array_column($this->musicosDoDisco($codigo), 'codigo'));
            $disco->setProdutores(array_column($this->produtoresDoDisco($codigo), 'codigo'));

            return $disco;
        }

        /** @return int id inserido, -1 erro */
        public function inserir(Disco $disco): int {
            $sql = "INSERT INTO Disco_Compacto (Titulo, Genero, Preco, Ano_Edicao)
                    VALUES (?, ?, ?, ?)";

            $stmt = $this->conn->prepare($sql);
            $titulo = $disco->getTitulo();
            $genero = $disco->getGenero();
            $preco = $disco->getPreco();
            $ano = $disco->getAnoEdicao();

            try {
                $stmt->bind_param('ssdi', $titulo, $genero, $preco, $ano);

                if ($stmt->execute()) {
                    return (int) $this->conn->insert_id;
                }
            } catch (mysqli_sql_exception $e) {
                error_log('[DiscoDAO::inserir] ' . $e->getMessage());
            }

            return -1;
        }

        public function atualizar(Disco $disco): bool {
            $sql = "UPDATE Disco_Compacto
                    SET Titulo = ?, Genero = ?, Preco = ?, Ano_Edicao = ?
                    WHERE Codigo_Disco = ?";

            $stmt = $this->conn->prepare($sql);
            $titulo = $disco->getTitulo();
            $genero = $disco->getGenero();
            $preco = $disco->getPreco();
            $ano = $disco->getAnoEdicao();
            $codigo = (int) $disco->getCodigo();

            try {
                $stmt->bind_param('ssdii', $titulo, $genero, $preco, $ano, $codigo);

                return $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                error_log('[DiscoDAO::atualizar] ' . $e->getMessage());
                return false;
            }
        }

        public function remover(int $codigo): bool {
            $sql = "DELETE FROM Disco_Compacto WHERE Codigo_Disco = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);

            try {
                $stmt->execute();
                return $stmt->affected_rows > 0;
            } catch (mysqli_sql_exception $e) {
                error_log('[DiscoDAO::remover] ' . $e->getMessage());
                return false;
            }
        }

        public function sincronizarRelacoes(int $codigo, Disco $disco): void {
            $tabelas = [
                'Edicao' => 'Codigo_Disco',
                'Disco_Genero' => 'Codigo_DC',
                'Cantor_DC' => 'Codigo_DC',
                'Compositor_DC' => 'Codigo_DC',
                'Musico_DC' => 'Codigo_DC',
                'ProDC' => 'Codigo_Disco',
                'GravadoraDisco' => 'Codigo_Disco',
            ];

            foreach ($tabelas as $tabela => $coluna) {
                $sql = "DELETE FROM {$tabela} WHERE {$coluna} = ?";
                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param('i', $codigo);
                $stmt->execute();
            }

            if ($disco->getDataEdicao() !== null || $disco->getEditora() !== null) {
                $sql = "INSERT INTO Edicao (Codigo_Disco, Data_Edicao, Codigo_Editora)
                        VALUES (?, ?, ?)";
                $stmt = $this->conn->prepare($sql);
                $data = $disco->getDataEdicao();
                $editora = $disco->getEditora();
                $stmt->bind_param('isi', $codigo, $data, $editora);
                $stmt->execute();
            }

            $this->inserirRelacoes('Disco_Genero', 'Codigo_DC', 'Codigo_Genero', $codigo, $disco->getGeneros());
            $this->inserirRelacoes('GravadoraDisco', 'Codigo_Disco', 'Codigo_Gravadora', $codigo, $disco->getGravadoras());
            $this->inserirRelacoes('Cantor_DC', 'Codigo_DC', 'Codigo_Cantor', $codigo, $disco->getCantores());
            $this->inserirRelacoes('Compositor_DC', 'Codigo_DC', 'Codigo_Compositor', $codigo, $disco->getCompositores());
            $this->inserirRelacoes('Musico_DC', 'Codigo_DC', 'Codigo_Musico', $codigo, $disco->getMusicos());
            $this->inserirRelacoes('ProDC', 'Codigo_Disco', 'Codigo_Produtor', $codigo, $disco->getProdutores());
        }

        /** @param int[] $codigos */
        private function inserirRelacoes(
            string $tabela,
            string $colunaDisco,
            string $colunaRelacao,
            int $codigoDisco,
            array $codigos
        ): void {
            if ($codigos === []) {
                return;
            }

            $sql = "INSERT IGNORE INTO {$tabela} ({$colunaDisco}, {$colunaRelacao})
                    VALUES (?, ?)";
            $stmt = $this->conn->prepare($sql);

            foreach ($codigos as $codigoRelacao) {
                $stmt->bind_param('ii', $codigoDisco, $codigoRelacao);
                $stmt->execute();
            }
        }

        /** @return array<int, array{codigo: int, nome: string}> */
        public function generosDoDisco(int $codigo): array {
            return $this->relacoes(
                "SELECT g.Codigo_Genero AS codigo, g.Nome_Genero AS nome
                 FROM Genero g
                 INNER JOIN Disco_Genero dg ON dg.Codigo_Genero = g.Codigo_Genero
                 WHERE dg.Codigo_DC = ?
                 ORDER BY g.Nome_Genero",
                $codigo
            );
        }

        /** @return array<int, array{codigo: int, nome: string}> */
        public function gravadorasDoDisco(int $codigo): array {
            return $this->relacoes(
                "SELECT gr.Codigo_Gravadora AS codigo, gr.Nome_Gravadora AS nome
                 FROM Gravadora gr
                 INNER JOIN GravadoraDisco gd ON gd.Codigo_Gravadora = gr.Codigo_Gravadora
                 WHERE gd.Codigo_Disco = ?
                 ORDER BY gr.Nome_Gravadora",
                $codigo
            );
        }

        /** @return array<int, array{codigo: int, nome: string}> */
        public function cantoresDoDisco(int $codigo): array {
            return $this->relacoes(
                "SELECT c.Codigo_Cantor AS codigo,
                        CONCAT(c.Nome_Cantor, ' ', COALESCE(c.Apelido_Cantor, '')) AS nome
                 FROM Cantor c
                 INNER JOIN Cantor_DC cd ON cd.Codigo_Cantor = c.Codigo_Cantor
                 WHERE cd.Codigo_DC = ?
                 ORDER BY c.Nome_Cantor, c.Apelido_Cantor",
                $codigo
            );
        }

        /** @return array<int, array{codigo: int, nome: string}> */
        public function compositoresDoDisco(int $codigo): array {
            return $this->relacoes(
                "SELECT c.Codigo_Compositor AS codigo,
                        CONCAT(c.Nome_Compositor, ' ', COALESCE(c.Apelido_Compositor, '')) AS nome
                 FROM Compositor c
                 INNER JOIN Compositor_DC cd ON cd.Codigo_Compositor = c.Codigo_Compositor
                 WHERE cd.Codigo_DC = ?
                 ORDER BY c.Nome_Compositor, c.Apelido_Compositor",
                $codigo
            );
        }

        /** @return array<int, array{codigo: int, nome: string}> */
        public function musicosDoDisco(int $codigo): array {
            return $this->relacoes(
                "SELECT m.Codigo_Musico AS codigo,
                        CONCAT(m.Nome_Musico, ' ', COALESCE(m.Apelido_Musico, '')) AS nome
                 FROM Musico m
                 INNER JOIN Musico_DC md ON md.Codigo_Musico = m.Codigo_Musico
                 WHERE md.Codigo_DC = ?
                 ORDER BY m.Nome_Musico, m.Apelido_Musico",
                $codigo
            );
        }

        /** @return array<int, array{codigo: int, nome: string}> */
        public function produtoresDoDisco(int $codigo): array {
            return $this->relacoes(
                "SELECT p.Codigo_Prod AS codigo,
                        CONCAT(p.Nome_Prod, ' ', COALESCE(p.Apelido_Produtor, '')) AS nome
                 FROM Produtor p
                 INNER JOIN ProDC pd ON pd.Codigo_Produtor = p.Codigo_Prod
                 WHERE pd.Codigo_Disco = ?
                 ORDER BY p.Nome_Prod, p.Apelido_Produtor",
                $codigo
            );
        }

        /**
         * Devolve apenas os códigos existentes para o tipo indicado.
         *
         * @param int[] $codigos
         * @return int[]
         */
        public function idsExistentes(string $tipo, array $codigos): array {
            $mapa = [
                'genero' => ['Genero', 'Codigo_Genero'],
                'editora' => ['Editora', 'Codigo_Editora'],
                'gravadora' => ['Gravadora', 'Codigo_Gravadora'],
                'cantor' => ['Cantor', 'Codigo_Cantor'],
                'compositor' => ['Compositor', 'Codigo_Compositor'],
                'musico' => ['Musico', 'Codigo_Musico'],
                'produtor' => ['Produtor', 'Codigo_Prod'],
            ];

            if (!isset($mapa[$tipo]) || $codigos === []) {
                return [];
            }

            [$tabela, $pk] = $mapa[$tipo];
            $marcadores = implode(', ', array_fill(0, count($codigos), '?'));
            $sql = "SELECT {$pk} AS codigo FROM {$tabela} WHERE {$pk} IN ($marcadores)";

            $stmt = $this->conn->prepare($sql);
            $tipos = str_repeat('i', count($codigos));
            $stmt->bind_param($tipos, ...$codigos);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $existentes = [];

            while ($linha = $resultado->fetch_assoc()) {
                $existentes[] = (int) $linha['codigo'];
            }

            return $existentes;
        }

        /** @return array<int, array{codigo: int, nome: string}> */
        private function relacoes(string $sql, int $codigo): array {
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $linhas = [];

            while ($linha = $resultado->fetch_assoc()) {
                $linhas[] = [
                    'codigo' => (int) $linha['codigo'],
                    'nome' => trim((string) $linha['nome']),
                ];
            }

            return $linhas;
        }
    }

?>
