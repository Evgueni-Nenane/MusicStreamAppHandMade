<?php

    require_once __DIR__ . '/../dao/Connection.php';
    require_once __DIR__ . '/../configs/Sessao.php';

    /**
     * Auditoria na tabela Logs existente.
     *
     * Uma falha de log nunca reverte a ação de negócio: a operação já
     * aconteceu. O erro fica no log do sistema.
     */
    class LogsService {

        private $conn;

        public function __construct() {
            $this->conn = Connection::connectionDB();
        }

        public function registar(string $accao): void {
            try {
                $utilizador = Sessao::getUtilizadorLogado();

                $nome = $utilizador ? $utilizador->getNome() : null;
                $apelido = $utilizador ? $utilizador->getApelido() : null;
                $perfil = $utilizador && $utilizador->getPerfil()
                    ? $utilizador->getPerfil()->getNomeNivel()
                    : null;
                $email = $utilizador ? $utilizador->getEmail() : null;
                $hora = date('Y-m-d H:i:s');
                $accao = mb_substr($accao, 0, 255);

                $sql = "INSERT INTO Logs (Nome, Apelido, Perfil, Email, Accao, Hora)
                        VALUES (?, ?, ?, ?, ?, ?)";

                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param('ssssss', $nome, $apelido, $perfil, $email, $accao, $hora);
                $stmt->execute();
            } catch (Throwable $e) {
                error_log('[LogsService] ' . $e->getMessage());
            }
        }

        /**
         * Leitura paginada da auditoria.
         *
         * @return array{linhas: array<int, array>, total: int}
         */
        public function listar(
            ?string $pesquisa = null,
            ?string $de = null,
            ?string $ate = null,
            int $limite = 50,
            int $offset = 0
        ): array {
            $onde = [];
            $tipos = '';
            $parametros = [];

            if ($pesquisa !== null && trim($pesquisa) !== '') {
                $termo = '%' . trim($pesquisa) . '%';
                $onde[] = '(Nome LIKE ? OR Apelido LIKE ? OR Email LIKE ? OR Accao LIKE ?)';
                $tipos .= 'ssss';
                $parametros[] = $termo;
                $parametros[] = $termo;
                $parametros[] = $termo;
                $parametros[] = $termo;
            }

            if ($de !== null && $de !== '') {
                $onde[] = 'Hora >= ?';
                $tipos .= 's';
                $parametros[] = $de . ' 00:00:00';
            }

            if ($ate !== null && $ate !== '') {
                $onde[] = 'Hora <= ?';
                $tipos .= 's';
                $parametros[] = $ate . ' 23:59:59';
            }

            $whereSql = $onde === [] ? '' : ' WHERE ' . implode(' AND ', $onde);

            $sqlTotal = "SELECT COUNT(*) AS total FROM Logs" . $whereSql;
            $stmt = $this->conn->prepare($sqlTotal);

            if ($parametros !== []) {
                $stmt->bind_param($tipos, ...$parametros);
            }

            $stmt->execute();
            $total = (int) $stmt->get_result()->fetch_assoc()['total'];

            $limite = max(1, min(200, $limite));
            $offset = max(0, $offset);

            $sql = "SELECT Codigo, Nome, Apelido, Perfil, Email, Accao, Hora
                    FROM Logs" . $whereSql . "
                    ORDER BY Hora DESC, Codigo DESC
                    LIMIT ? OFFSET ?";

            $stmt = $this->conn->prepare($sql);
            $tiposPagina = $tipos . 'ii';
            $parametrosPagina = $parametros;
            $parametrosPagina[] = $limite;
            $parametrosPagina[] = $offset;
            $stmt->bind_param($tiposPagina, ...$parametrosPagina);
            $stmt->execute();

            $resultado = $stmt->get_result();
            $linhas = [];

            while ($linha = $resultado->fetch_assoc()) {
                $linhas[] = [
                    'codigo' => (int) $linha['Codigo'],
                    'nome' => $linha['Nome'],
                    'apelido' => $linha['Apelido'],
                    'perfil' => $linha['Perfil'],
                    'email' => $linha['Email'],
                    'accao' => $linha['Accao'],
                    'hora' => $linha['Hora'],
                ];
            }

            return ['linhas' => $linhas, 'total' => $total];
        }
    }

?>
