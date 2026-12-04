<?php

    require_once __DIR__ . '/../service/GeneroService.php';
    require_once __DIR__ . '/../service/ValidacaoException.php';
    require_once __DIR__ . '/../model/Genero.php';
    require_once __DIR__ . '/../http/Request.php';
    require_once __DIR__ . '/../http/Response.php';
    require_once __DIR__ . '/../http/HttpException.php';

    class GeneroController {

        private GeneroService $service;

        public function __construct() {
            $this->service = new GeneroService();
        }

        public function listar(Request $request): Response {
            $pesquisa = $request->input('q', '');

            if (!is_string($pesquisa)) {
                $pesquisa = '';
            }

            $generos = $this->service->listar($pesquisa);
            $dados = array_map(
                static fn(Genero $genero): array => $genero->toArray(),
                $generos
            );

            return Response::json(['ok' => true, 'dados' => $dados]);
        }

        public function criar(Request $request): Response {
            $nome = $request->input('nome', '');

            if (!is_string($nome)) {
                $nome = '';
            }

            try {
                $genero = $this->service->criar($nome);

                return Response::json([
                    'ok' => true,
                    'dados' => $genero->toArray(),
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
                $genero = $this->service->atualizar($codigo, $nome);

                return Response::json([
                    'ok' => true,
                    'dados' => $genero->toArray(),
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
                    'Indique um código de género válido.',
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
