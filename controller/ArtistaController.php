<?php

    require_once __DIR__ . '/../service/ArtistaService.php';
    require_once __DIR__ . '/../service/ValidacaoException.php';
    require_once __DIR__ . '/../model/Artista.php';
    require_once __DIR__ . '/../http/Request.php';
    require_once __DIR__ . '/../http/Response.php';
    require_once __DIR__ . '/../http/HttpException.php';

    class ArtistaController {

        public function listar(Request $request): Response {
            $tipo = $this->tipoValido($request);
            $pesquisa = $request->input('q', '');

            if (!is_string($pesquisa)) {
                $pesquisa = '';
            }

            $service = new ArtistaService($tipo);
            $artistas = $service->listar($pesquisa);
            $dados = array_map(
                static fn(Artista $artista): array => $service->serializar($artista),
                $artistas
            );

            return Response::json(['ok' => true, 'dados' => $dados]);
        }

        public function criar(Request $request): Response {
            $tipo = $this->tipoValido($request);

            try {
                $service = new ArtistaService($tipo);
                $artista = $service->criar($request->all());

                return Response::json([
                    'ok' => true,
                    'dados' => $service->serializar($artista),
                ], 201);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function atualizar(Request $request): Response {
            $tipo = $this->tipoValido($request);
            $codigo = $this->codigoValido($request);

            try {
                $service = new ArtistaService($tipo);
                $artista = $service->atualizar($codigo, $request->all());

                return Response::json([
                    'ok' => true,
                    'dados' => $service->serializar($artista),
                ]);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function remover(Request $request): Response {
            $tipo = $this->tipoValido($request);
            $codigo = $this->codigoValido($request);

            try {
                $service = new ArtistaService($tipo);
                $service->remover($codigo);

                return new Response(204);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        /**
         * Devolve os três tipos de artista de uma só vez, para preencher
         * seletores na página de discos.
         */
        public function opcoes(Request $request): Response {
            $dados = [];

            foreach (Artista::TIPOS as $tipo) {
                $service = new ArtistaService($tipo);
                $dados[$tipo] = array_map(
                    static fn(Artista $artista): array => $service->serializar($artista),
                    $service->listar('')
                );
            }

            return Response::json(['ok' => true, 'dados' => $dados]);
        }

        private function tipoValido(Request $request): string {
            $tipo = $request->input('tipo', '');

            if (!is_string($tipo) || !Artista::tipoValido($tipo)) {
                throw new HttpException(
                    422,
                    'DADOS_INVALIDOS',
                    'Indique um tipo de artista válido.',
                    ['tipo' => 'Use musico, cantor ou compositor.']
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
                    'Indique um código de artista válido.',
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
