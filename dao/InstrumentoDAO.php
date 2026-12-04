<?php

    require_once __DIR__ . '/../model/Instrumento.php';
    require_once __DIR__ . '/Connection.php';

    class InstrumentoDAO {

        private $conn;

        public function __construct() {
            $this->conn = Connection::connectionDB();
        }

        /** @return Instrumento[] */
        public function listarTodos(string $pesquisa = ''): array {
            $sql = "SELECT Codigo, NomeInstrumento
                    FROM Instrumento";

            $parametros = [];
            $tipos = '';

            if ($pesquisa !== '') {
                $sql .= " WHERE NomeInstrumento LIKE ?";
                $parametros[] = '%' . $pesquisa . '%';
                $tipos = 's';
            }

            $sql .= " ORDER BY NomeInstrumento";

            $stmt = $this->conn->prepare($sql);

            if ($parametros !== []) {
                $stmt->bind_param($tipos, ...$parametros);
            }

            $stmt->execute();
            $resultado = $stmt->get_result();
            $instrumentos = [];

            while ($linha = $resultado->fetch_assoc()) {
                $instrumentos[] = new Instrumento(
                    (int) $linha['Codigo'],
                    $linha['NomeInstrumento']
                );
            }

            return $instrumentos;
        }

        public function buscarPorId(int $codigo): ?Instrumento {
            $sql = "SELECT Codigo, NomeInstrumento FROM Instrumento WHERE Codigo = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);
            $stmt->execute();

            $linha = $stmt->get_result()->fetch_assoc();

            if (!$linha) {
                return null;
            }

            return new Instrumento((int) $linha['Codigo'], $linha['NomeInstrumento']);
        }

        /**
         * Verifica unicidade sem distinguir maiúsculas.
         * $ignorar permite editar um registo sem colidir consigo próprio.
         */
        public function existeNome(string $nome, ?int $ignorar = null): bool {
            $sql = "SELECT COUNT(*) AS total
                    FROM Instrumento
                    WHERE LOWER(NomeInstrumento) = LOWER(?)";

            if ($ignorar !== null) {
                $sql .= " AND Codigo <> ?";
            }

            $stmt = $this->conn->prepare($sql);

            if ($ignorar !== null) {
                $stmt->bind_param('si', $nome, $ignorar);
            } else {
                $stmt->bind_param('s', $nome);
            }

            $stmt->execute();

            return (int) $stmt->get_result()->fetch_assoc()['total'] > 0;
        }

        /** @return int id inserido, -1 erro, -2 duplicado */
        public function inserir(Instrumento $instrumento): int {
            $sql = "INSERT INTO Instrumento (NomeInstrumento) VALUES (?)";
            $stmt = $this->conn->prepare($sql);

            $nome = $instrumento->getNome();
            $stmt->bind_param('s', $nome);

            try {
                if ($stmt->execute()) {
                    return (int) $this->conn->insert_id;
                }
            } catch (mysqli_sql_exception $e) {
                if ((int) $e->getCode() === 1062) {
                    return -2;
                }

                error_log('[InstrumentoDAO::inserir] ' . $e->getMessage());
            }

            return -1;
        }

        public function atualizar(Instrumento $instrumento): bool {
            $sql = "UPDATE Instrumento SET NomeInstrumento = ? WHERE Codigo = ?";
            $stmt = $this->conn->prepare($sql);

            $nome = $instrumento->getNome();
            $codigo = (int) $instrumento->getCodigo();

            $stmt->bind_param('si', $nome, $codigo);

            try {
                return $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                error_log('[InstrumentoDAO::atualizar] ' . $e->getMessage());
                return false;
            }
        }

        public function remover(int $codigo): bool {
            $sql = "DELETE FROM Instrumento WHERE Codigo = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);

            try {
                $stmt->execute();
                return $stmt->affected_rows > 0;
            } catch (mysqli_sql_exception $e) {
                error_log('[InstrumentoDAO::remover] ' . $e->getMessage());
                return false;
            }
        }

        public function contarMusicosAssociados(int $codigo): int {
            $sql = "SELECT COUNT(*) AS total
                    FROM Musico_Instrumento
                    WHERE Codigo_Instr = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);
            $stmt->execute();

            return (int) $stmt->get_result()->fetch_assoc()['total'];
        }
    }

?>
