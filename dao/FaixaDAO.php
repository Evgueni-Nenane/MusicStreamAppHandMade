<?php

    require_once __DIR__ . '/../model/Faixa.php';
    require_once __DIR__ . '/Connection.php';

    /**
     * Acesso às faixas e às relações com artistas e produtores.
     */
    class FaixaDAO {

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

        /** @return Faixa[] */
        public function listarPorDisco(int $idDisco): array {
            $sql = "SELECT idFaixa, Nome_Faixa, Artista_Principal, Duracao, Numero_Faixa, idDisco
                    FROM Faixa
                    WHERE idDisco = ?
                    ORDER BY Numero_Faixa, idFaixa";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $idDisco);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $faixas = [];

            while ($linha = $resultado->fetch_assoc()) {
                $faixas[] = $this->hidratar($linha);
            }

            return $faixas;
        }

        public function buscarPorId(int $codigo): ?Faixa {
            $sql = "SELECT idFaixa, Nome_Faixa, Artista_Principal, Duracao, Numero_Faixa, idDisco
                    FROM Faixa
                    WHERE idFaixa = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);
            $stmt->execute();
            $linha = $stmt->get_result()->fetch_assoc();

            return $linha ? $this->hidratar($linha) : null;
        }

        public function existeNumero(int $idDisco, int $numero, ?int $ignorar = null): bool {
            $sql = "SELECT COUNT(*) AS total
                    FROM Faixa
                    WHERE idDisco = ? AND Numero_Faixa = ?";

            if ($ignorar !== null) {
                $sql .= " AND idFaixa <> ?";
            }

            $stmt = $this->conn->prepare($sql);

            if ($ignorar !== null) {
                $stmt->bind_param('iii', $idDisco, $numero, $ignorar);
            } else {
                $stmt->bind_param('ii', $idDisco, $numero);
            }

            $stmt->execute();

            return (int) $stmt->get_result()->fetch_assoc()['total'] > 0;
        }

        /** @return int id inserido, -1 erro */
        public function inserir(Faixa $faixa): int {
            $sql = "INSERT INTO Faixa
                        (Nome_Faixa, Artista_Principal, Duracao, Numero_Faixa, idDisco)
                    VALUES (?, ?, ?, ?, ?)";

            $stmt = $this->conn->prepare($sql);
            $nome = $faixa->getNome();
            $artista = $faixa->getArtistaPrincipal();
            $duracao = $faixa->getDuracao() !== '' ? $faixa->getDuracao() : null;
            $numero = $faixa->getNumero();
            $idDisco = $faixa->getIdDisco();

            try {
                $stmt->bind_param('sssii', $nome, $artista, $duracao, $numero, $idDisco);

                if ($stmt->execute()) {
                    return (int) $this->conn->insert_id;
                }
            } catch (mysqli_sql_exception $e) {
                error_log('[FaixaDAO::inserir] ' . $e->getMessage());
            }

            return -1;
        }

        public function atualizar(Faixa $faixa): bool {
            $sql = "UPDATE Faixa
                    SET Nome_Faixa = ?, Artista_Principal = ?, Duracao = ?,
                        Numero_Faixa = ?, idDisco = ?
                    WHERE idFaixa = ?";

            $stmt = $this->conn->prepare($sql);
            $nome = $faixa->getNome();
            $artista = $faixa->getArtistaPrincipal();
            $duracao = $faixa->getDuracao() !== '' ? $faixa->getDuracao() : null;
            $numero = $faixa->getNumero();
            $idDisco = $faixa->getIdDisco();
            $codigo = (int) $faixa->getCodigo();

            try {
                $stmt->bind_param('sssiii', $nome, $artista, $duracao, $numero, $idDisco, $codigo);

                return $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                error_log('[FaixaDAO::atualizar] ' . $e->getMessage());
                return false;
            }
        }

        public function remover(int $codigo): bool {
            $sql = "DELETE FROM Faixa WHERE idFaixa = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);

            try {
                $stmt->execute();
                return $stmt->affected_rows > 0;
            } catch (mysqli_sql_exception $e) {
                error_log('[FaixaDAO::remover] ' . $e->getMessage());
                return false;
            }
        }

        public function sincronizarRelacoes(int $codigo, Faixa $faixa): void {
            foreach (['Faixa_Cantor', 'Faixa_Compositor', 'Faixa_Musico', 'Faixa_Produtor'] as $tabela) {
                $sql = "DELETE FROM {$tabela} WHERE Codigo_Faixa = ?";
                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param('i', $codigo);
                $stmt->execute();
            }

            $this->inserirRelacoes('Faixa_Cantor', 'Codigo_Cantor', $codigo, $faixa->getCantores());
            $this->inserirRelacoes('Faixa_Compositor', 'Codigo_Compositor', $codigo, $faixa->getCompositores());
            $this->inserirRelacoes('Faixa_Musico', 'Codigo_Musico', $codigo, $faixa->getMusicos());
            $this->inserirRelacoes('Faixa_Produtor', 'Codigo_Produtor', $codigo, $faixa->getProdutores());
        }

        /** @param int[] $codigos */
        private function inserirRelacoes(string $tabela, string $colunaRelacao, int $codigoFaixa, array $codigos): void {
            if ($codigos === []) {
                return;
            }

            $sql = "INSERT IGNORE INTO {$tabela} (Codigo_Faixa, {$colunaRelacao})
                    VALUES (?, ?)";
            $stmt = $this->conn->prepare($sql);

            foreach ($codigos as $codigoRelacao) {
                $stmt->bind_param('ii', $codigoFaixa, $codigoRelacao);
                $stmt->execute();
            }
        }

        /** @return array<int, array{codigo: int, nome: string}> */
        public function cantoresDaFaixa(int $codigo): array {
            return $this->relacoes(
                "SELECT c.Codigo_Cantor AS codigo,
                        CONCAT(c.Nome_Cantor, ' ', COALESCE(c.Apelido_Cantor, '')) AS nome
                 FROM Cantor c
                 INNER JOIN Faixa_Cantor fc ON fc.Codigo_Cantor = c.Codigo_Cantor
                 WHERE fc.Codigo_Faixa = ?
                 ORDER BY c.Nome_Cantor, c.Apelido_Cantor",
                $codigo
            );
        }

        /** @return array<int, array{codigo: int, nome: string}> */
        public function compositoresDaFaixa(int $codigo): array {
            return $this->relacoes(
                "SELECT c.Codigo_Compositor AS codigo,
                        CONCAT(c.Nome_Compositor, ' ', COALESCE(c.Apelido_Compositor, '')) AS nome
                 FROM Compositor c
                 INNER JOIN Faixa_Compositor fc ON fc.Codigo_Compositor = c.Codigo_Compositor
                 WHERE fc.Codigo_Faixa = ?
                 ORDER BY c.Nome_Compositor, c.Apelido_Compositor",
                $codigo
            );
        }

        /** @return array<int, array{codigo: int, nome: string}> */
        public function musicosDaFaixa(int $codigo): array {
            return $this->relacoes(
                "SELECT m.Codigo_Musico AS codigo,
                        CONCAT(m.Nome_Musico, ' ', COALESCE(m.Apelido_Musico, '')) AS nome
                 FROM Musico m
                 INNER JOIN Faixa_Musico fm ON fm.Codigo_Musico = m.Codigo_Musico
                 WHERE fm.Codigo_Faixa = ?
                 ORDER BY m.Nome_Musico, m.Apelido_Musico",
                $codigo
            );
        }

        /** @return array<int, array{codigo: int, nome: string}> */
        public function produtoresDaFaixa(int $codigo): array {
            return $this->relacoes(
                "SELECT p.Codigo_Prod AS codigo,
                        CONCAT(p.Nome_Prod, ' ', COALESCE(p.Apelido_Produtor, '')) AS nome
                 FROM Produtor p
                 INNER JOIN Faixa_Produtor fp ON fp.Codigo_Produtor = p.Codigo_Prod
                 WHERE fp.Codigo_Faixa = ?
                 ORDER BY p.Nome_Prod, p.Apelido_Produtor",
                $codigo
            );
        }

        /**
         * @param int[] $codigos
         * @return int[]
         */
        public function idsExistentes(string $tipo, array $codigos): array {
            $mapa = [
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

        private function hidratar(array $linha): Faixa {
            $codigo = (int) $linha['idFaixa'];

            return new Faixa(
                $codigo,
                (int) $linha['idDisco'],
                (int) $linha['Numero_Faixa'],
                $linha['Nome_Faixa'],
                $linha['Artista_Principal'] ?? '',
                $linha['Duracao'] ?? '',
                array_column($this->cantoresDaFaixa($codigo), 'codigo'),
                array_column($this->compositoresDaFaixa($codigo), 'codigo'),
                array_column($this->musicosDaFaixa($codigo), 'codigo'),
                array_column($this->produtoresDaFaixa($codigo), 'codigo')
            );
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
