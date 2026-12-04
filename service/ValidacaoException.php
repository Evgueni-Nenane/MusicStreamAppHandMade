<?php

    /**
     * Erro de validação ou de regra de negócio.
     *
     * O service lança esta exceção; o controller transforma-a em
     * HttpException com o status e o código adequados.
     */
    class ValidacaoException extends RuntimeException {

        /** @var array<string, string> */
        private array $erros;
        private int $status;
        private string $codigo;

        public function __construct(
            array $erros,
            string $mensagem = 'Dados inválidos.',
            int $status = 422,
            string $codigo = 'DADOS_INVALIDOS'
        ) {
            parent::__construct($mensagem);

            $this->erros = $erros;
            $this->status = $status;
            $this->codigo = $codigo;
        }

        /** @return array<string, string> */
        public function getErros(): array {
            return $this->erros;
        }

        public function getStatus(): int {
            return $this->status;
        }

        public function getCodigo(): string {
            return $this->codigo;
        }
    }

?>
