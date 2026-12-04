<?php

    require_once __DIR__ . '/../service/UtilizadorService.php';
    require_once __DIR__ . '/../service/ValidacaoException.php';
    require_once __DIR__ . '/../model/Utilizador.php';
    require_once __DIR__ . '/../http/Request.php';
    require_once __DIR__ . '/../http/Response.php';
    require_once __DIR__ . '/../http/HttpException.php';

    class UtilizadorController {

        private UtilizadorService $service;

        public function __construct() {
            $this->service = new UtilizadorService();
        }

        public function listar(Request $request): Response {
            $pesquisa = $request->input('q', '');

            if (!is_string($pesquisa)) {
                $pesquisa = '';
            }

            return Response::json([
                'ok' => true,
                'dados' => array_map(
                    fn(Utilizador $utilizador): array => $this->service->serializar($utilizador),
                    $this->service->listar($pesquisa)
                ),
            ]);
        }

        public function criar(Request $request): Response {
            try {
                $utilizador = $this->service->criar($request->all());

                return Response::json([
                    'ok' => true,
                    'dados' => $this->service->serializar($utilizador),
                ], 201);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function atualizar(Request $request): Response {
            $codigo = $this->codigoValido($request);

            try {
                $utilizador = $this->service->atualizar($codigo, $request->all());

                return Response::json([
                    'ok' => true,
                    'dados' => $this->service->serializar($utilizador),
                ]);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function remover(Request $request): Response {
            $codigo = $this->codigoValido($request);

            try {
                $this->service->remover($codigo);

                return new Response(204);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function resetarSenha(Request $request): Response {
            $codigo = $this->codigoValido($request);
            $password = $request->input('password', '');

            if (!is_string($password)) {
                $password = '';
            }

            try {
                $this->service->resetarSenha($codigo, $password);

                return Response::json(['ok' => true, 'dados' => ['mensagem' => 'Palavra-passe redefinida.']]);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        private function codigoValido(Request $request): int {
            $codigo = $request->input('codigo');

            if (!is_numeric($codigo) || (int) $codigo <= 0) {
                throw new HttpException(
                    422,
                    'DADOS_INVALIDOS',
                    'Indique um código de utilizador válido.',
                    ['codigo' => 'O código deve ser um número positivo.']
                );
            }

            return (int) $codigo;
        }

        private function paraHttp(ValidacaoException $e): HttpException {
            return new HttpException(
                $e->getStatus(),
                $e->getCodigo(),
                $e->getMessage(),
                $e->getErros()
            );
        }
    }

?>
