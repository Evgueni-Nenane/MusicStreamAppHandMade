<?php

    require_once __DIR__ . '/Middleware.php';
    require_once __DIR__ . '/../http/HttpException.php';
    require_once __DIR__ . '/../service/AutorizacaoService.php';

    /**
     * Exige uma sessão válida.
     *
     * Coloca o utilizador autenticado em $request->user() para o controller
     * não voltar a consultar a sessão.
     */
    class AuthMiddleware implements Middleware {

        public function handle(Request $request, callable $next): Response {
            $utilizador = AutorizacaoService::utilizador();

            if ($utilizador === null) {
                throw new HttpException(401, 'NAO_AUTENTICADO', 'É necessário iniciar sessão.');
            }

            $request->setUser($utilizador);

            return $next($request);
        }
    }

?>
