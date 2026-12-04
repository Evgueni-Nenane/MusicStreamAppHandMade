<?php

    /**
     * Pedido HTTP normalizado.
     *
     * O corpo JSON é preenchido pelo JsonMiddleware. Os query parameters
     * vêm de $_GET. O utilizador autenticado é preenchido pelo AuthMiddleware.
     */
    class Request {

        private string $method;
        private string $path;
        private array $query;
        private array $body = [];
        private array $headers;
        private $user = null;

        public function __construct(string $method, string $path, array $query = [], array $headers = []) {
            $this->method  = strtoupper($method);
            $this->path    = $path;
            $this->query   = $query;
            $this->headers = $headers;
        }

        public static function fromGlobals(): self {
            $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
            $path   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

            $headers = function_exists('getallheaders') ? getallheaders() : [];

            return new self($method, $path, $_GET, $headers ?: []);
        }

        public function method(): string {
            return $this->method;
        }

        public function path(): string {
            return $this->path;
        }

        public function input(string $key, $default = null) {
            return $this->body[$key] ?? $this->query[$key] ?? $default;
        }

        public function all(): array {
            return array_merge($this->query, $this->body);
        }

        public function setBody(array $body): void {
            $this->body = $body;
        }

        public function header(string $name): ?string {
            foreach ($this->headers as $chave => $valor) {
                if (strcasecmp($chave, $name) === 0) {
                    return $valor;
                }
            }

            return null;
        }

        public function setUser($user): void {
            $this->user = $user;
        }

        public function user() {
            return $this->user;
        }
    }

?>
