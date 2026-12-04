<?php

    require_once __DIR__ . '/../service/DiscoService.php';
    require_once __DIR__ . '/../service/ValidacaoException.php';
    require_once __DIR__ . '/../model/Disco.php';
    require_once __DIR__ . '/../http/Request.php';
    require_once __DIR__ . '/../http/Response.php';
    require_once __DIR__ . '/../http/HttpException.php';

    class DiscoController {

        private DiscoService $service;

        public function __construct() {
            $this->service = new DiscoService();
        }

        public function listar(Request $request): Response {
            $pesquisa = $request->input('q', '');

            if (!is_string($pesquisa)) {
                $pesquisa = '';
            }

            $discos = $this->service->listar($pesquisa);

            return Response::json([
                'ok' => true,
                'dados' => array_map(
                    static fn(Disco $disco): array => $disco->toArray(),
                    $discos
                ),
            ]);
        }

        public function detalhe(Request $request): Response {
            $codigo = $this->codigoValido($request);

            try {
                return Response::json([
                    'ok' => true,
                    'dados' => $this->service->detalhe($codigo),
                ]);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function criar(Request $request): Response {
            try {
                $disco = $this->service->criar($request->all());

                return Response::json([
                    'ok' => true,
                    'dados' => $disco->toArray(),
                ], 201);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function atualizar(Request $request): Response {
            $codigo = $this->codigoValido($request);

            try {
                $disco = $this->service->atualizar($codigo, $request->all());

                return Response::json([
                    'ok' => true,
                    'dados' => $disco->toArray(),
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

        private function codigoValido(Request $request): int {
            $codigo = $request->input('codigo');

            if (!is_numeric($codigo) || (int) $codigo <= 0) {
                throw new HttpException(
                    422,
                    'DADOS_INVALIDOS',
                    'Indique um código de disco válido.',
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
