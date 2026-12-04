<?php

    require_once __DIR__ . '/../service/FaixaService.php';
    require_once __DIR__ . '/../service/ValidacaoException.php';
    require_once __DIR__ . '/../model/Faixa.php';
    require_once __DIR__ . '/../http/Request.php';
    require_once __DIR__ . '/../http/Response.php';
    require_once __DIR__ . '/../http/HttpException.php';

    class FaixaController {

        private FaixaService $service;

        public function __construct() {
            $this->service = new FaixaService();
        }

        public function listar(Request $request): Response {
            $idDisco = $request->input('disco');

            if (!is_numeric($idDisco) || (int) $idDisco <= 0) {
                throw new HttpException(
                    422,
                    'DADOS_INVALIDOS',
                    'Indique o disco das faixas.',
                    ['disco' => 'O código do disco deve ser um número positivo.']
                );
            }

            try {
                return Response::json([
                    'ok' => true,
                    'dados' => $this->service->listarPorDisco((int) $idDisco),
                ]);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function detalhe(Request $request): Response {
            $codigo = $this->codigoValido($request);

            try {
                $faixa = $this->service->obter($codigo);

                return Response::json([
                    'ok' => true,
                    'dados' => $this->service->serializar($faixa),
                ]);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function criar(Request $request): Response {
            try {
                $faixa = $this->service->criar($request->all());

                return Response::json([
                    'ok' => true,
                    'dados' => $this->service->serializar($faixa),
                ], 201);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function atualizar(Request $request): Response {
            $codigo = $this->codigoValido($request);

            try {
                $faixa = $this->service->atualizar($codigo, $request->all());

                return Response::json([
                    'ok' => true,
                    'dados' => $this->service->serializar($faixa),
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
                    'Indique um código de faixa válido.',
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
