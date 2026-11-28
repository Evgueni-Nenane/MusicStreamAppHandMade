<?php

    require_once __DIR__ . '/../service/AuthService.php';
    require_once __DIR__ . '/../service/AutorizacaoService.php';
    require_once __DIR__ . '/../configs/Csrf.php';
    require_once __DIR__ . '/../configs/Flash.php';
    require_once __DIR__ . '/../configs/Permissoes.php';
    require_once __DIR__ . '/../configs/Sessao.php';

    class AuthController {

        private AuthService $service;

        public function __construct(?AuthService $service = null) {
            $this->service = $service ?? new AuthService();
        }

        public function login(): void {
            if (Sessao::estaLogado()) {
                header('Location: index.php');
                exit;
            }

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                require __DIR__ . '/../view/auth/login.php';
                return;
            }

            Csrf::validar();

            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            $resultado = $this->service->autenticar($email, $password);

            if (!$resultado['ok']) {
                $erro = $resultado['erro'];
                require __DIR__ . '/../view/auth/login.php';
                return;
            }

            if ($resultado['primeiroAcesso']) {
                header('Location: conta_senha.php');
                exit;
            }

            $destino = $_SESSION['destino'] ?? 'index.php';
            unset($_SESSION['destino']);

            header('Location: ' . $destino);
            exit;
        }

        public function logout(): void {
            $this->service->terminar();
            header('Location: login.php');
            exit;
        }

        public function mudarSenha(): void {
            AutorizacaoService::exigirLogin();
            AutorizacaoService::exigir(Permissoes::CONTA_MUDAR_SENHA);

            $utilizador = AutorizacaoService::utilizador();
            $erro = null;

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                Csrf::validar();

                $senhaAtual = $_POST['senha_atual'] ?? '';
                $novaSenha  = $_POST['nova_senha'] ?? '';
                $confirmar  = $_POST['confirmar_senha'] ?? '';

                if ($novaSenha !== $confirmar) {
                    $erro = 'A confirmação não coincide com a nova senha.';
                } else {
                    $resultado = $this->service->mudarSenha(
                        (int) $utilizador->getCodigo(),
                        $senhaAtual,
                        $novaSenha
                    );

                    if ($resultado['ok']) {
                        $utilizador->setPrimeiroAcesso(false);
                        Sessao::iniciarSessao($utilizador);
                        Flash::sucesso('Senha alterada com sucesso.');
                        header('Location: index.php');
                        exit;
                    }

                    $erro = $resultado['erro'];
                }
            }

            require __DIR__ . '/../view/conta_senha.php';
        }
    }

?>
