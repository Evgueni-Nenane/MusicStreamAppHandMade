<?php

    require_once __DIR__ . '/../dao/UtilizadorDAO.php';
    require_once __DIR__ . '/../configs/PasswordHasher.php';
    require_once __DIR__ . '/../configs/Sessao.php';

    class AuthService {
        
        private UtilizadorDAO $utilizadorDAO;

        public function __construct() {
            $this->utilizadorDAO = new UtilizadorDAO();
        }

        public function login($email, $password): ?bool {
            $utilizador = $this->utilizadorDAO->encontrarPorEmail($email);

            if ($utilizador === null || $utilizador->getPassword() === null) {
                return null;
            }

            if (!PasswordHasher::verifyPassword($password, $utilizador->getPassword())) {
                return false;
            }

            // O hash não precisa de ficar guardado na sessão.
            $utilizador->setPassword(null);

            Sessao::iniciar();
            Sessao::iniciarSessao($utilizador);

            return true;
        }
    }

?>
