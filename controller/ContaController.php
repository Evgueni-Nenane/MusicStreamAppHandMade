<?php

    require_once __DIR__ . '/../service/ContaService.php';
    require_once __DIR__ . '/../service/ValidacaoException.php';
    require_once __DIR__ . '/../http/Request.php';
    require_once __DIR__ . '/../http/Response.php';
    require_once __DIR__ . '/../http/HttpException.php';

    class ContaController {

        private ContaService $service;

        public function __construct() {
            $this->service = new ContaService();
        }

        public function obter(Request $request): Response {
            try {
                $utilizador = $this->service->obter();

                return Response::json([
                    'ok' => true,
                    'dados' => $this->service->serializar($utilizador),
                ]);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function atualizar(Request $request): Response {
            try {
                $utilizador = $this->service->atualizar($request->all());

                return Response::json([
                    'ok' => true,
                    'dados' => $this->service->serializar($utilizador),
                ]);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
        }

        public function alterarSenha(Request $request): Response {
            $atual = $request->input('atual', '');
            $nova = $request->input('nova', '');

            if (!is_string($atual) || !is_string($nova)) {
                throw new HttpException(
                    422,
                    'DADOS_INVALIDOS',
                    'Indique a palavra-passe atual e a nova.',
                    ['_geral' => 'Os dois campos são obrigatórios.']
                );
            }

            try {
                $this->service->alterarSenha($atual, $nova);

                return Response::json([
                    'ok' => true,
                    'dados' => ['mensagem' => 'Palavra-passe alterada.'],
                ]);
            } catch (ValidacaoException $e) {
                throw $this->paraHttp($e);
            }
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
