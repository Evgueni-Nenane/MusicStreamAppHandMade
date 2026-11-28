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

        public function contarUtilizadores(int $codigoNivel): int {
            $sql = "SELECT COUNT(*) AS total FROM Utilizador WHERE Perfil = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigoNivel);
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
