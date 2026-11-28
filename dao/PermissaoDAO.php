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

        public function buscarPorChave(string $chave): ?Permissao {
            $sql = "SELECT CodigoPermissao, ChavePermissao, Modulo, Descricao, Sistema
                    FROM Permissao
                    WHERE ChavePermissao = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('s', $chave);
            $stmt->execute();
            $linha = $stmt->get_result()->fetch_assoc();

            return $linha ? $this->hidratar($linha) : null;
        }

        /** @return int[] códigos das permissões de um perfil */
        public function codigosPorNivel(int $codigoNivel): array {
            $sql = "SELECT CodigoPermissao
                    FROM NivelPermissao
                    WHERE CodigoNivel = ?
                    ORDER BY CodigoPermissao";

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

        /**
         * Substitui atomicamente a matriz de um perfil.
         *
         * @param int[] $codigosPermissao
         */
        public function substituirPorNivel(int $codigoNivel, array $codigosPermissao): bool {
            $this->conn->begin_transaction();

            try {
                $stmt = $this->conn->prepare("DELETE FROM NivelPermissao WHERE CodigoNivel = ?");
                $stmt->bind_param('i', $codigoNivel);
                $stmt->execute();

                if ($codigosPermissao !== []) {
                    $stmt = $this->conn->prepare(
                        "INSERT INTO NivelPermissao (CodigoNivel, CodigoPermissao) VALUES (?, ?)"
                    );

                    foreach (array_unique(array_map('intval', $codigosPermissao)) as $codigoPermissao) {
                        $stmt->bind_param('ii', $codigoNivel, $codigoPermissao);
                        $stmt->execute();
                    }
                }

                $this->conn->commit();
                return true;
            } catch (mysqli_sql_exception $e) {
                $this->conn->rollback();
                error_log('[PermissaoDAO::substituirPorNivel] ' . $e->getMessage());
                return false;
            }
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
