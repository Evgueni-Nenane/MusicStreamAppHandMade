<?php

    require_once __DIR__ . '/../service/InstrumentoService.php';
    require_once __DIR__ . '/../service/ValidacaoException.php';
    require_once __DIR__ . '/../model/Instrumento.php';
    require_once __DIR__ . '/../http/Request.php';
    require_once __DIR__ . '/../http/Response.php';
    require_once __DIR__ . '/../http/HttpException.php';

    class InstrumentoController {

        private InstrumentoService $service;

        public function __construct() {
            $this->service = new InstrumentoService();
        }

        public function listar(Request $request): Response {
            $pesquisa = $request->input('q', '');

            if (!is_string($pesquisa)) {
                $pesquisa = '';
            }

            $instrumentos = $this->service->listar($pesquisa);
            $dados = array_map(
                static fn(Instrumento $instrumento): array => $instrumento->toArray(),
                $instrumentos
            );

            return Response::json(['ok' => true, 'dados' => $dados]);
        }

        public function criar(Request $request): Response {
            $nome = $request->input('nome', '');

            if (!is_string($nome)) {
                $nome = '';
            }

            try {
                $instrumento = $this->service->criar($nome);

                return Response::json([
                    'ok' => true,
                    'dados' => $instrumento->toArray(),
                ], 201);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function atualizar(Request $request): Response {
            $codigo = $this->codigoValido($request);
            $nome = $request->input('nome', '');

            if (!is_string($nome)) {
                $nome = '';
            }

            try {
                $instrumento = $this->service->atualizar($codigo, $nome);

                return Response::json([
                    'ok' => true,
                    'dados' => $instrumento->toArray(),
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
                    'Indique um código de instrumento válido.',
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
