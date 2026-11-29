<?php

    require_once __DIR__ . '/../configs/Sessao.php';
    require_once __DIR__ . '/../model/Utilizador.php';
    require_once __DIR__ . '/../model/NivelAcesso.php';
    require_once __DIR__ . '/../dao/PermissaoDAO.php';

    /**
     * Serviço de autorização.
     *
     * Uma pergunta — pode() — e uma imposição — exigir().
     */
    class AutorizacaoService {

        /** @var array<int, string[]> cache por CodigoNivel, apenas dentro do pedido */
        private static array $cache = [];

        private static ?PermissaoDAO $dao = null;

        private static function dao(): PermissaoDAO {
            if (self::$dao === null) {
                self::$dao = new PermissaoDAO();
            }
            return self::$dao;
        }

        public static function utilizador(): ?Utilizador {
            $utilizador = Sessao::getUtilizadorLogado();
            return $utilizador instanceof Utilizador ? $utilizador : null;
        }

        public static function codigoNivel(): ?int {
            $utilizador = self::utilizador();

            if ($utilizador === null || $utilizador->getPerfil() === null) {
                return null;
            }

            return (int) $utilizador->getPerfil()->getCodigoNivel();
        }

        /** @return string[] */
        public static function permissoes(): array {
            $nivel = self::codigoNivel();

            if ($nivel === null) {
                return [];
            }

            if (!array_key_exists($nivel, self::$cache)) {
                self::$cache[$nivel] = self::dao()->chavesPorNivel($nivel);
            }

            return self::$cache[$nivel];
        }

        public static function pode(string $chave): bool {
            return in_array($chave, self::permissoes(), true);
        }

        public static function exigir(string $chave): void {
            if (self::pode($chave)) {
                return;
            }

            http_response_code(403);
            exit('Acesso negado.');
        }

        public static function limparCache(): void {
            self::$cache = [];
        }
    }

?>
