<?php

    require_once __DIR__ . '/Middleware.php';
    require_once __DIR__ . '/../http/HttpException.php';

    /**
     * Lê o corpo do pedido e coloca-o em Request::input().
     *
     * Aceita application/json e application/x-www-form-urlencoded. Se o JSON
     * for inválido, devolve 400 antes de chegar ao controller.
     */
    class JsonBodyMiddleware implements Middleware {

        public function handle(Request $request, callable $next): Response {
            if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                return $next($request);
            }

            $raw = file_get_contents('php://input');

            if ($raw === false || trim($raw) === '') {
                if (!empty($_POST)) {
                    $request->setBody($_POST);
                }

                return $next($request);
            }

            $tipo = $request->header('Content-Type') ?? '';

            if (stripos($tipo, 'application/json') !== false) {
                $dados = json_decode($raw, true);

                if (json_last_error() !== JSON_ERROR_NONE || !is_array($dados)) {
                    throw new HttpException(400, 'JSON_INVALIDO', 'O corpo do pedido não é um objeto JSON válido.');
                }

                $request->setBody($dados);
            } else {
                parse_str($raw, $dados);
                $request->setBody($dados);
            }

            return $next($request);
        }
    }

?>
