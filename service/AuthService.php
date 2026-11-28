<?php

    require_once __DIR__ . '../model/Sessao.php';
    require_once __DIR__ . '../dao/UtilizadorDAO.php';

    class AuthService {
        
        private UtilizadorDAO $utilizadorDAO = new UtilizadorDAO();

        public function login($email, $password): ?bool {
            $user = $this->utilizadorDAO->encontrarPorEmail($email);

            if ($user === null) {
                return;
            }
            if (PasswordHasher::verifyPassword($password, $user->getPassword())) {
                return true;
            } else {
                return false;
            }
        }
    }

?>