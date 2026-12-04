<?php

    /**
     * Resposta HTTP em JSON.
     */
    class Response {

        private int $status;
        private $body;
        private array $headers;

        public function __construct(int $status = 200, $body = null, array $headers = []) {
            $this->status  = $status;
            $this->body    = $body;
            $this->headers = $headers;
        }

        public static function json($data, int $status = 200): self {
            return new self($status, $data);
        }

        public static function error(string $codigo, string $mensagem, int $status, array $detalhes = []): self {
            return self::json([
                'ok'       => false,
                'erro'     => $codigo,
                'mensagem' => $mensagem,
                'detalhes' => $detalhes,
            ], $status);
        }

        public function addHeader(string $nome, string $valor): void {
            $this->headers[$nome] = $valor;
        }

        public function send(): void {
            http_response_code($this->status);

            foreach ($this->headers as $nome => $valor) {
                header($nome . ': ' . $valor);
            }

            if ($this->body === null) {
                return;
            }

            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($this->body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }

?>
