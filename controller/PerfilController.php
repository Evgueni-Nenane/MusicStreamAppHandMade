<?php

    require_once __DIR__ . '/../service/PerfilService.php';
    require_once __DIR__ . '/../service/ValidacaoException.php';
    require_once __DIR__ . '/../model/NivelAcesso.php';
    require_once __DIR__ . '/../http/Request.php';
    require_once __DIR__ . '/../http/Response.php';
    require_once __DIR__ . '/../http/HttpException.php';

    class PerfilController {

        private PerfilService $service;

        public function __construct() {
            $this->service = new PerfilService();
        }

        public function listar(Request $request): Response {
            return Response::json(['ok' => true, 'dados' => $this->service->listar()]);
        }

        public function listarPermissoes(Request $request): Response {
            return Response::json(['ok' => true, 'dados' => $this->service->listarPermissoes()]);
        }

        public function criar(Request $request): Response {
            try {
                $nivel = $this->service->criar(
                    (string) $request->input('nome', ''),
                    (string) $request->input('descricao', '')
                );

                return Response::json([
                    'ok' => true,
                    'dados' => [
                        'codigo' => (int) $nivel->getCodigoNivel(),
                        'nome' => $nivel->getNomeNivel(),
                        'descricao' => $nivel->getDescricao(),
                        'sistema' => $nivel->isSistema(),
                    ],
                ], 201);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function atualizar(Request $request): Response {
            $codigo = $this->codigoValido($request);

            try {
                $nivel = $this->service->atualizar(
                    $codigo,
                    (string) $request->input('nome', ''),
                    (string) $request->input('descricao', '')
                );

                return Response::json([
                    'ok' => true,
                    'dados' => [
                        'codigo' => (int) $nivel->getCodigoNivel(),
                        'nome' => $nivel->getNomeNivel(),
                        'descricao' => $nivel->getDescricao(),
                        'sistema' => $nivel->isSistema(),
                    ],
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

        public function atualizarPermissoes(Request $request): Response {
            $codigo = $this->codigoValido($request);
            $permissoes = $request->input('permissoes', []);

            if (!is_array($permissoes)) {
                throw new HttpException(
                    422,
                    'DADOS_INVALIDOS',
                    'A lista de permissões deve ser um array.',
                    ['permissoes' => 'Envie uma lista de códigos de permissão.']
                );
            }

            try {
                $this->service->substituirPermissoes($codigo, $permissoes);

                return Response::json(['ok' => true, 'dados' => ['mensagem' => 'Permissões atualizadas.']]);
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
                    'Indique um código de perfil válido.',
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
