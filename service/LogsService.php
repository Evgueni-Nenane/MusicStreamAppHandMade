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
    }

?>
