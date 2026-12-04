<?php

    require_once __DIR__ . '/../service/AuthService.php';
    require_once __DIR__ . '/../service/AutorizacaoService.php';
    require_once __DIR__ . '/../configs/Sessao.php';
    require_once __DIR__ . '/../model/Utilizador.php';
    require_once __DIR__ . '/../model/NivelAcesso.php';
    require_once __DIR__ . '/../http/Request.php';
    require_once __DIR__ . '/../http/Response.php';
    require_once __DIR__ . '/../http/HttpException.php';

    class AuthController {

        private AuthService $authService;

        public function __construct() {
            $this->authService = new AuthService();
        }

        public function login(Request $request): Response {
            $email = $request->input('email');
            $password = $request->input('password');
            $erros = [];

            if (!is_string($email) || trim($email) === '') {
                $erros['email'] = 'O email é obrigatório.';
            }

            if (!is_string($password) || $password === '') {
                $erros['password'] = 'A palavra-passe é obrigatória.';
            }

            if ($erros !== []) {
                throw new HttpException(
                    422,
                    'DADOS_INVALIDOS',
                    'Preencha os campos obrigatórios.',
                    $erros
                );
            }

            $resultado = $this->authService->login(trim($email), $password);

            if ($resultado !== true) {
                throw new HttpException(
                    401,
                    'CREDENCIAIS_INVALIDAS',
                    'Email ou palavra-passe inválidos.'
                );
            }

            $utilizador = AutorizacaoService::utilizador();

            if ($utilizador === null) {
                throw new HttpException(500, 'ERRO_INTERNO', 'Não foi possível iniciar a sessão.');
            }

            return $this->respostaComUtilizador($utilizador);
        }

        public function logout(Request $request): Response {
            Sessao::terminarSessao();

            return new Response(204);
        }

        public function me(Request $request): Response {
            $utilizador = $request->user();

            if (!$utilizador instanceof Utilizador) {
                throw new HttpException(401, 'NAO_AUTENTICADO', 'É necessário iniciar sessão.');
            }

            return $this->respostaComUtilizador($utilizador);
        }

        private function respostaComUtilizador(Utilizador $utilizador): Response {
            return Response::json([
                'ok' => true,
                'dados' => [
                    'utilizador' => $this->serializarUtilizador($utilizador),
                    'permissoes' => AutorizacaoService::permissoes(),
                ],
            ]);
        }

        private function serializarUtilizador(Utilizador $utilizador): array {
            $perfil = $utilizador->getPerfil();

            return [
                'codigo' => (int) $utilizador->getCodigo(),
                'nome' => $utilizador->getNome(),
                'apelido' => $utilizador->getApelido(),
                'username' => $utilizador->getUsername(),
                'email' => $utilizador->getEmail(),
                'perfil' => $perfil instanceof NivelAcesso ? [
                    'codigo' => (int) $perfil->getCodigoNivel(),
                    'nome' => $perfil->getNomeNivel(),
                ] : null,
            ];
        }
    }

?>
