<?php

    require_once __DIR__ . '/Middleware.php';
    require_once __DIR__ . '/../http/HttpException.php';
    require_once __DIR__ . '/../service/AutorizacaoService.php';

    /**
     * Exige uma permissão RBAC concreta.
     *
     * Deve ser usado depois do AuthMiddleware, para que a falta de sessão
     * devolva 401 e não 403.
     */
    class PermissionMiddleware implements Middleware {

        private string $chave;

        public function __construct(string $chave) {
            $this->chave = $chave;
        }

        public function handle(Request $request, callable $next): Response {
            if (!AutorizacaoService::pode($this->chave)) {
                throw new HttpException(
                    403,
                    'SEM_PERMISSAO',
                    'Não tem permissão para executar esta ação.',
                    ['chave' => $this->chave]
                );
            }

            return $next($request);
        }
    }

?>
