<?php

    require_once __DIR__ . '/Middleware.php';
    require_once __DIR__ . '/../http/HttpException.php';
    require_once __DIR__ . '/../http/Response.php';

    /**
     * Converte exceções em respostas JSON.
     *
     * Deve ser o primeiro middleware global para apanhar também os erros
     * lançados pelo Router (404, 405) e pelos restantes middlewares.
     */
    class ErrorMiddleware implements Middleware {

        public function handle(Request $request, callable $next): Response {
            try {
                return $next($request);
            } catch (HttpException $e) {
                return Response::error(
                    $e->getErrorCode(),
                    $e->getMessage(),
                    $e->getStatus(),
                    $e->getDetails()
                );
            } catch (Throwable $e) {
                error_log('[ErrorMiddleware] ' . $e->getMessage());

                return Response::error('ERRO_INTERNO', 'Ocorreu um erro interno.', 500);
            }
        }
    }

?>
