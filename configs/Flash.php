<?php

    require_once __DIR__ . '/Sessao.php';

    /**
     * Mensagens de uma única utilização, guardadas na sessão.
     * Usadas no padrão POST → redirect → GET.
     */
    final class Flash {

        private const CHAVE = '_flash';

        public static function sucesso(string $mensagem): void {
            self::definir('sucesso', $mensagem);
        }

        public static function erro(string $mensagem): void {
            self::definir('erro', $mensagem);
        }

        public static function definir(string $tipo, string $mensagem): void {
            Sessao::iniciar();
            $_SESSION[self::CHAVE] = ['tipo' => $tipo, 'mensagem' => $mensagem];
        }

        public static function consumir(): ?array {
            Sessao::iniciar();

            if (empty($_SESSION[self::CHAVE])) {
                return null;
            }

            $flash = $_SESSION[self::CHAVE];
            unset($_SESSION[self::CHAVE]);

            return $flash;
        }
    }

?>
