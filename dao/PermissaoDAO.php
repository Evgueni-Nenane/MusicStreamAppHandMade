<?php

    require_once __DIR__ . '/../model/Permissao.php';
    require_once __DIR__ . '/Connection.php';

    /**
     * Acesso ao catálogo de permissões e à matriz NivelPermissao.
     */
    class PermissaoDAO {

        private $conn;

        public function __construct($conn = null) {
            $this->conn = $conn ?? Connection::connectionDB();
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

        /** @return int[] */
        public function codigosPorNivel(int $codigoNivel): array {
            $sql = "SELECT CodigoPermissao FROM NivelPermissao WHERE CodigoNivel = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigoNivel);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $codigos = [];

            while ($linha = $resultado->fetch_assoc()) {
                $codigos[] = (int) $linha['CodigoPermissao'];
            }

            return $codigos;
        }

        public function buscarPorId(int $codigo): ?Permissao {
            $sql = "SELECT CodigoPermissao, ChavePermissao, Modulo, Descricao, Sistema
                    FROM Permissao
                    WHERE CodigoPermissao = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);
            $stmt->execute();
            $linha = $stmt->get_result()->fetch_assoc();

            return $linha ? $this->hidratar($linha) : null;
        }

        /**
         * @param int[] $codigos
         * @return int[]
         */
        public function existentes(array $codigos): array {
            if ($codigos === []) {
                return [];
            }

            $marcadores = implode(', ', array_fill(0, count($codigos), '?'));
            $sql = "SELECT CodigoPermissao FROM Permissao WHERE CodigoPermissao IN ($marcadores)";
            $stmt = $this->conn->prepare($sql);
            $tipos = str_repeat('i', count($codigos));
            $stmt->bind_param($tipos, ...$codigos);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $existentes = [];

            while ($linha = $resultado->fetch_assoc()) {
                $existentes[] = (int) $linha['CodigoPermissao'];
            }

            return $existentes;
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
