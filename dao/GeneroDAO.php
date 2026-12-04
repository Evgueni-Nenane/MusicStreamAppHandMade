<?php

    require_once __DIR__ . '/../model/Genero.php';
    require_once __DIR__ . '/Connection.php';

    class GeneroDAO {

        private $conn;

        public function __construct($conn = null) {
            $this->conn = $conn ?? Connection::connectionDB();
        }

        /** @return Genero[] */
        public function listarTodos(string $pesquisa = ''): array {
            $sql = "SELECT Codigo_Genero, Nome_Genero FROM Genero";
            $parametros = [];
            $tipos = '';

            if ($pesquisa !== '') {
                $sql .= " WHERE Nome_Genero LIKE ?";
                $parametros[] = '%' . $pesquisa . '%';
                $tipos = 's';
            }

            $sql .= " ORDER BY Nome_Genero";

            $stmt = $this->conn->prepare($sql);

            if ($parametros !== []) {
                $stmt->bind_param($tipos, ...$parametros);
            }

            $stmt->execute();
            $resultado = $stmt->get_result();
            $generos = [];

            while ($linha = $resultado->fetch_assoc()) {
                $generos[] = new Genero(
                    (int) $linha['Codigo_Genero'],
                    $linha['Nome_Genero']
                );
            }

            return $generos;
        }

        public function buscarPorId(int $codigo): ?Genero {
            $sql = "SELECT Codigo_Genero, Nome_Genero FROM Genero WHERE Codigo_Genero = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);
            $stmt->execute();

            $linha = $stmt->get_result()->fetch_assoc();

            if (!$linha) {
                return null;
            }

            return new Genero((int) $linha['Codigo_Genero'], $linha['Nome_Genero']);
        }

        public function existeNome(string $nome, ?int $ignorar = null): bool {
            $sql = "SELECT COUNT(*) AS total
                    FROM Genero
                    WHERE LOWER(Nome_Genero) = LOWER(?)";

            if ($ignorar !== null) {
                $sql .= " AND Codigo_Genero <> ?";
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
        public function inserir(Genero $genero): int {
            $sql = "INSERT INTO Genero (Nome_Genero) VALUES (?)";
            $stmt = $this->conn->prepare($sql);
            $nome = $genero->getNome();
            $stmt->bind_param('s', $nome);

            try {
                if ($stmt->execute()) {
                    return (int) $this->conn->insert_id;
                }
            } catch (mysqli_sql_exception $e) {
                if ((int) $e->getCode() === 1062) {
                    return -2;
                }

                error_log('[GeneroDAO::inserir] ' . $e->getMessage());
            }

            return -1;
        }

        public function atualizar(Genero $genero): bool {
            $sql = "UPDATE Genero SET Nome_Genero = ? WHERE Codigo_Genero = ?";
            $stmt = $this->conn->prepare($sql);

            $nome = $genero->getNome();
            $codigo = (int) $genero->getCodigo();
            $stmt->bind_param('si', $nome, $codigo);

            try {
                return $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                error_log('[GeneroDAO::atualizar] ' . $e->getMessage());
                return false;
            }
        }

        public function remover(int $codigo): bool {
            $sql = "DELETE FROM Genero WHERE Codigo_Genero = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);

            try {
                $stmt->execute();
                return $stmt->affected_rows > 0;
            } catch (mysqli_sql_exception $e) {
                error_log('[GeneroDAO::remover] ' . $e->getMessage());
                return false;
            }
        }

        public function contarDiscosAssociados(int $codigo): int {
            $sql = "SELECT COUNT(*) AS total FROM Disco_Genero WHERE Codigo_Genero = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);
            $stmt->execute();

            return (int) $stmt->get_result()->fetch_assoc()['total'];
        }
    }

?>
