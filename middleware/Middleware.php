<?php

    require_once __DIR__ . '/../http/Request.php';
    require_once __DIR__ . '/../http/Response.php';

    /**
     * Contrato de um middleware.
     *
     * Recebe o pedido, decide se continua ou interrompe, e devolve uma resposta.
     * Para continuar, chama $next($request).
     */
    interface Middleware {
        public function handle(Request $request, callable $next): Response;
    }

?>
