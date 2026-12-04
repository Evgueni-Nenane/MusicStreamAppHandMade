<?php

    require_once __DIR__ . '/../model/NivelAcesso.php';
    require_once __DIR__ . '/Connection.php';

    /**
     * Acesso à tabela NivelAcesso (perfis/papéis).
     */
    class NivelAcessoDAO {

        private $conn;

        public function __construct($conn = null) {
            $this->conn = $conn ?? Connection::connectionDB();
        }

        /** @return NivelAcesso[] */
        public function listarTodos(): array {
            $sql = "SELECT CodigoNivel, NomeNivel, Descricao, Sistema
                    FROM NivelAcesso
                    ORDER BY CodigoNivel";

            $resultado = $this->conn->query($sql);
            $niveis = [];

            while ($linha = $resultado->fetch_assoc()) {
                $niveis[] = $this->hidratar($linha);
            }

            return $niveis;
        }

        public function buscarPorId(int $codigo): ?NivelAcesso {
            $sql = "SELECT CodigoNivel, NomeNivel, Descricao, Sistema
                    FROM NivelAcesso
                    WHERE CodigoNivel = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);
            $stmt->execute();
            $linha = $stmt->get_result()->fetch_assoc();

            return $linha ? $this->hidratar($linha) : null;
        }

        public function existeNome(string $nome, ?int $ignorar = null): bool {
            $sql = "SELECT COUNT(*) AS total FROM NivelAcesso WHERE LOWER(NomeNivel) = LOWER(?)";

            if ($ignorar !== null) {
                $sql .= " AND CodigoNivel <> ?";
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

        /** @return int id inserido, -1 erro */
        public function inserir(NivelAcesso $nivel): int {
            $sql = "INSERT INTO NivelAcesso (NomeNivel, Descricao, Sistema) VALUES (?, ?, 0)";
            $stmt = $this->conn->prepare($sql);
            $nome = $nivel->getNomeNivel();
            $descricao = $nivel->getDescricao();
            $stmt->bind_param('ss', $nome, $descricao);

            try {
                if ($stmt->execute()) {
                    return (int) $this->conn->insert_id;
                }
            } catch (mysqli_sql_exception $e) {
                error_log('[NivelAcessoDAO::inserir] ' . $e->getMessage());
            }

            return -1;
        }

        public function atualizar(NivelAcesso $nivel): bool {
            $sql = "UPDATE NivelAcesso SET NomeNivel = ?, Descricao = ? WHERE CodigoNivel = ?";
            $stmt = $this->conn->prepare($sql);
            $nome = $nivel->getNomeNivel();
            $descricao = $nivel->getDescricao();
            $codigo = (int) $nivel->getCodigoNivel();
            $stmt->bind_param('ssi', $nome, $descricao, $codigo);

            try {
                return $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                error_log('[NivelAcessoDAO::atualizar] ' . $e->getMessage());
                return false;
            }
        }

        public function remover(int $codigo): bool {
            $sql = "DELETE FROM NivelAcesso WHERE CodigoNivel = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);

            try {
                $stmt->execute();
                return $stmt->affected_rows > 0;
            } catch (mysqli_sql_exception $e) {
                error_log('[NivelAcessoDAO::remover] ' . $e->getMessage());
                return false;
            }
        }

        public function contarUtilizadores(int $codigo): int {
            $sql = "SELECT COUNT(*) AS total FROM Utilizador WHERE Perfil = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);
            $stmt->execute();

            return (int) $stmt->get_result()->fetch_assoc()['total'];
        }

        private function hidratar(array $linha): NivelAcesso {
            return new NivelAcesso(
                $linha['CodigoNivel'],
                $linha['NomeNivel'],
                $linha['Descricao'] ?? null,
                $linha['Sistema'] ?? false
            );
        }
    }

?>
