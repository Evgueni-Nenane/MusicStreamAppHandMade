<?php

    require_once __DIR__ . '/../service/ProducaoService.php';
    require_once __DIR__ . '/../service/ValidacaoException.php';
    require_once __DIR__ . '/../model/EntidadeProducao.php';
    require_once __DIR__ . '/../http/Request.php';
    require_once __DIR__ . '/../http/Response.php';
    require_once __DIR__ . '/../http/HttpException.php';

    class ProducaoController {

        public function listar(Request $request): Response {
            $tipo = $this->tipoValido($request);
            $pesquisa = $request->input('q', '');

            if (!is_string($pesquisa)) {
                $pesquisa = '';
            }

            $service = new ProducaoService($tipo);
            $entidades = $service->listar($pesquisa);

            return Response::json([
                'ok' => true,
                'dados' => array_map(
                    static fn(EntidadeProducao $entidade): array => $entidade->toArray(),
                    $entidades
                ),
            ]);
        }

        public function criar(Request $request): Response {
            $tipo = $this->tipoValido($request);

            try {
                $service = new ProducaoService($tipo);
                $entidade = $service->criar($request->all());

                return Response::json([
                    'ok' => true,
                    'dados' => $entidade->toArray(),
                ], 201);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function atualizar(Request $request): Response {
            $tipo = $this->tipoValido($request);
            $codigo = $this->codigoValido($request);

            try {
                $service = new ProducaoService($tipo);
                $entidade = $service->atualizar($codigo, $request->all());

                return Response::json([
                    'ok' => true,
                    'dados' => $entidade->toArray(),
                ]);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function remover(Request $request): Response {
            $tipo = $this->tipoValido($request);
            $codigo = $this->codigoValido($request);

            try {
                $service = new ProducaoService($tipo);
                $service->remover($codigo);

                return new Response(204);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function opcoes(Request $request): Response {
            $dados = [];

            foreach (EntidadeProducao::TIPOS as $tipo) {
                $service = new ProducaoService($tipo);
                $dados[$tipo] = array_map(
                    static fn(EntidadeProducao $entidade): array => $entidade->toArray(),
                    $service->listar('')
                );
            }

            return Response::json(['ok' => true, 'dados' => $dados]);
        }

        private function tipoValido(Request $request): string {
            $tipo = $request->input('tipo', '');

            if (!is_string($tipo) || !EntidadeProducao::tipoValido($tipo)) {
                throw new HttpException(
                    422,
                    'DADOS_INVALIDOS',
                    'Indique um tipo de produção válido.',
                    ['tipo' => 'Use produtor, gravadora ou editora.']
                );
            }

            return strtolower(trim($tipo));
        }

        private function codigoValido(Request $request): int {
            $codigo = $request->input('codigo');

            if (!is_numeric($codigo) || (int) $codigo <= 0) {
                throw new HttpException(
                    422,
                    'DADOS_INVALIDOS',
                    'Indique um código de produção válido.',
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
