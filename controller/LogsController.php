<?php

    require_once __DIR__ . '/../service/LogsService.php';
    require_once __DIR__ . '/../http/Request.php';
    require_once __DIR__ . '/../http/Response.php';
    require_once __DIR__ . '/../http/HttpException.php';

    class LogsController {

        private LogsService $service;

        public function __construct() {
            $this->service = new LogsService();
        }

        public function listar(Request $request): Response {
            $pesquisa = $request->input('q', '');
            $de = $request->input('de', '');
            $ate = $request->input('ate', '');
            $limite = $request->input('limite', 50);
            $offset = $request->input('offset', 0);

            if (!is_string($pesquisa)) {
                $pesquisa = '';
            }

            if (!is_string($de)) {
                $de = '';
            }

            if (!is_string($ate)) {
                $ate = '';
            }

            $limite = is_numeric($limite) ? (int) $limite : 50;
            $offset = is_numeric($offset) ? (int) $offset : 0;

            $resultado = $this->service->listar($pesquisa, $de, $ate, $limite, $offset);

            return Response::json([
                'ok' => true,
                'dados' => $resultado['linhas'],
                'total' => $resultado['total'],
                'limite' => max(1, min(200, $limite)),
                'offset' => max(0, $offset),
            ]);
        }
    }

?>
