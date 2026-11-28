<?php

    require_once __DIR__ . '/../dao/UtilizadorDAO.php';
    require_once __DIR__ . '/../configs/PasswordHasher.php';
    require_once __DIR__ . '/../configs/Sessao.php';

    class AuthService {

        private UtilizadorDAO $dao;

        public function __construct(?UtilizadorDAO $dao = null) {
            $this->dao = $dao ?? new UtilizadorDAO();
        }

        /**
         * @return array{ok: bool, erro?: string, primeiroAcesso?: bool}
         */
        public function autenticar(string $email, string $password): array {
            $email = trim($email);

            if ($email === '' || $password === '') {
                return ['ok' => false, 'erro' => 'Preencha o email e a senha.'];
            }

            $utilizador = $this->dao->encontrarPorEmail($email);

            // Mensagem única para utilizador inexistente e senha errada:
            // não revelar quais emails existem.
            if ($utilizador === null || $utilizador->getPassword() === null) {
                return ['ok' => false, 'erro' => 'Credenciais inválidas.'];
            }

            if (!PasswordHasher::verifyPassword($password, $utilizador->getPassword())) {
                return ['ok' => false, 'erro' => 'Credenciais inválidas.'];
            }

            if ($utilizador->getPerfil() === null) {
                return [
                    'ok'   => false,
                    'erro' => 'A sua conta ainda não tem perfil atribuído. Contacte o administrador.',
                ];
            }

            Sessao::iniciar();
            session_regenerate_id(true);
            Sessao::iniciarSessao($utilizador);

            return [
                'ok'             => true,
                'primeiroAcesso' => (bool) $utilizador->isPrimeiroAcesso(),
            ];
        }

        /**
         * @return array{ok: bool, erro?: string}
         */
        public function mudarSenha(int $codigoUtilizador, string $senhaAtual, string $novaSenha): array {
            if (strlen($novaSenha) < 8) {
                return ['ok' => false, 'erro' => 'A nova senha deve ter pelo menos 8 caracteres.'];
            }

            $hashAtual = $this->dao->buscarHashSenha($codigoUtilizador);

            if ($hashAtual === null || !PasswordHasher::verifyPassword($senhaAtual, $hashAtual)) {
                return ['ok' => false, 'erro' => 'A senha atual não está correta.'];
            }

            $novoHash = PasswordHasher::hashPassword($novaSenha);

            if ($novoHash === null || !$this->dao->definirSenha($codigoUtilizador, $novoHash, false)) {
                return ['ok' => false, 'erro' => 'Não foi possível guardar a nova senha.'];
            }

            return ['ok' => true];
        }

        public function terminar(): void {
            Sessao::terminarSessao();
        }
    }

?>
