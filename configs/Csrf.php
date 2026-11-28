<?php

    require_once __DIR__ . '/Sessao.php';

    /**
     * Token CSRF por sessão.
     *
     * - Csrf::token()  devolve o token (para a meta tag).
     * - Csrf::campo()  imprime o input oculto nos formulários.
     * - Csrf::validar() aceita o token no campo _csrf ou no header
     *   X-CSRF-Token e termina o pedido se não coincidir.
     */
    final class Csrf {

        private const CHAVE = '_csrf_token';

        public static function token(): string {
            Sessao::iniciar();

            if (empty($_SESSION[self::CHAVE])) {
                $_SESSION[self::CHAVE] = bin2hex(random_bytes(32));
            }

            return $_SESSION[self::CHAVE];
        }

        public static function campo(): string {
            $token = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
            return '<input type="hidden" name="_csrf" value="' . $token . '">';
        }

        public static function validar(): void {
            $enviado = $_POST['_csrf']
                ?? $_SERVER['HTTP_X_CSRF_TOKEN']
                ?? '';

            $sessao = $_SESSION[self::CHAVE] ?? '';

            if ($sessao === '' || !hash_equals($sessao, (string) $enviado)) {
                http_response_code(419);

                if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'ok'       => false,
                        'erro'     => 'CSRF',
                        'mensagem' => 'Sessão expirada. Recarregue a página.',
                    ], JSON_UNESCAPED_UNICODE);
                } else {
                    echo 'Sessão expirada. Recarregue a página e tente novamente.';
                }

                exit;
            }
        }
    }

?>
