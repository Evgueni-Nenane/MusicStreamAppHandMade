<?php

    require_once __DIR__ . '/../configs/Sessao.php';
    require_once __DIR__ . '/../model/Utilizador.php';
    require_once __DIR__ . '/../model/NivelAcesso.php';
    require_once __DIR__ . '/../dao/PermissaoDAO.php';

    /**
     * Serviço de autorização.
     *
     * Uma pergunta — pode() — e uma imposição — exigir().
     * Tudo o resto do sistema usa estas duas.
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

        /** Permite injetar um DAO em testes. */
        public static function definirDAO(?PermissaoDAO $dao): void {
            self::$dao = $dao;
            self::$cache = [];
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

        public static function podeAlguma(array $chaves): bool {
            foreach ($chaves as $chave) {
                if (self::pode($chave)) {
                    return true;
                }
            }
            return false;
        }

        public static function exigirLogin(): void {
            if (self::utilizador() !== null) {
                return;
            }

            Sessao::iniciar();
            $_SESSION['destino'] = $_SERVER['REQUEST_URI'] ?? 'index.php';

            header('Location: login.php');
            exit;
        }

        public static function exigir(string $chave): void {
            if (self::utilizador() === null) {
                self::exigirLogin();
            }

            if (self::pode($chave)) {
                return;
            }

            self::negar($chave);
        }

        public static function negar(string $chave): void {
            http_response_code(403);

            $utilizador  = self::utilizador();
            $chaveNegada = $chave;

            if (self::aceitaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok'       => false,
                    'erro'     => 'SEM_PERMISSAO',
                    'mensagem' => 'Não tem permissão para executar esta ação.',
                    'chave'    => $chave,
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            require __DIR__ . '/../view/erros/403.php';
            exit;
        }

        public static function limparCache(): void {
            self::$cache = [];
        }

        private static function aceitaJson(): bool {
            $xhr = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
            $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
            return $xhr || str_contains($accept, 'application/json');
        }
    }

?>
