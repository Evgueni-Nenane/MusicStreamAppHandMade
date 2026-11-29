<?php

    require_once __DIR__ . '/../model/Permissao.php';
    require_once __DIR__ . '/Connection.php';

    /**
     * Acesso ao catálogo de permissões e à matriz NivelPermissao.
     */
    class PermissaoDAO {

        private $conn;

        public function __construct() {
            $this->conn = Connection::connectionDB();
        }

        /** @return Permissao[] */
        public function listarTodas(): array {
            $sql = "SELECT CodigoPermissao, ChavePermissao, Modulo, Descricao, Sistema
                    FROM Permissao
                    ORDER BY Modulo, ChavePermissao";

            $resultado = $this->conn->query($sql);
            $permissoes = [];

            while ($linha = $resultado->fetch_assoc()) {
                $permissoes[] = $this->hidratar($linha);
            }

            return $permissoes;
        }

        /**
         * As chaves efetivas de um perfil. É a consulta que o serviço
         * de autorização executa uma vez por pedido.
         *
         * @return string[]
         */
        public function chavesPorNivel(int $codigoNivel): array {
            $sql = "SELECT p.ChavePermissao
                    FROM Permissao p
                    INNER JOIN NivelPermissao np
                        ON np.CodigoPermissao = p.CodigoPermissao
                    WHERE np.CodigoNivel = ?
                    ORDER BY p.ChavePermissao";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigoNivel);
            $stmt->execute();

            $resultado = $stmt->get_result();
            $chaves = [];

            while ($linha = $resultado->fetch_assoc()) {
                $chaves[] = $linha['ChavePermissao'];
            }

            return $chaves;
        }

        private function hidratar(array $linha): Permissao {
            return new Permissao(
                $linha['CodigoPermissao'],
                $linha['ChavePermissao'],
                $linha['Modulo'] ?? '',
                $linha['Descricao'] ?? '',
                $linha['Sistema'] ?? false
            );
        }
    }

?>
