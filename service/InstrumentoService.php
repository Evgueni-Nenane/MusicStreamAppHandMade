<?php

    require_once __DIR__ . '/../dao/InstrumentoDAO.php';
    require_once __DIR__ . '/../model/Instrumento.php';
    require_once __DIR__ . '/ValidacaoException.php';
    require_once __DIR__ . '/LogsService.php';

    class InstrumentoService {

        private InstrumentoDAO $dao;
        private LogsService $logs;

        public function __construct() {
            $this->dao = new InstrumentoDAO();
            $this->logs = new LogsService();
        }

        /** @return Instrumento[] */
        public function listar(string $pesquisa = ''): array {
            return $this->dao->listarTodos(trim($pesquisa));
        }

        public function obter(int $codigo): Instrumento {
            $instrumento = $this->dao->buscarPorId($codigo);

            if ($instrumento === null) {
                throw new ValidacaoException(
                    ['_geral' => 'Instrumento não encontrado.'],
                    'Instrumento não encontrado.',
                    404,
                    'NAO_ENCONTRADO'
                );
            }

            return $instrumento;
        }

        public function criar(string $nome): Instrumento {
            $instrumento = new Instrumento(null, $nome);
            $this->validar($instrumento, null);

            $novoId = $this->dao->inserir($instrumento);

            if ($novoId === -2) {
                throw $this->conflitoNome();
            }

            if ($novoId < 0) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível guardar o instrumento.'],
                    'Não foi possível guardar o instrumento.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $instrumento->setCodigo($novoId);
            $this->logs->registar('Criou o instrumento: ' . $instrumento->getNome());

            return $instrumento;
        }

        public function atualizar(int $codigo, string $nome): Instrumento {
            $instrumento = $this->obter($codigo);
            $instrumento->setNome($nome);
            $this->validar($instrumento, $codigo);

            if (!$this->dao->atualizar($instrumento)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível atualizar o instrumento.'],
                    'Não foi possível atualizar o instrumento.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar(
                'Atualizou o instrumento ID ' . $codigo . ' para: ' . $instrumento->getNome()
            );

            return $instrumento;
        }

        public function remover(int $codigo): void {
            $instrumento = $this->obter($codigo);
            $emUso = $this->dao->contarMusicosAssociados($codigo);

            if ($emUso > 0) {
                throw new ValidacaoException(
                    ['_geral' => 'O instrumento está associado a músicos e não pode ser removido.'],
                    'O instrumento está associado a músicos e não pode ser removido.',
                    409,
                    'EM_USO'
                );
            }

            if (!$this->dao->remover($codigo)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível remover o instrumento.'],
                    'Não foi possível remover o instrumento.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar(
                'Removeu o instrumento ID ' . $codigo . ' (' . $instrumento->getNome() . ')'
            );
        }

        private function validar(Instrumento $instrumento, ?int $ignorar): void {
            $erros = $instrumento->validar();

            if ($erros !== []) {
                throw new ValidacaoException($erros, 'Corrija os campos indicados.');
            }

            if ($this->dao->existeNome($instrumento->getNome(), $ignorar)) {
                throw $this->conflitoNome();
            }
        }

        private function conflitoNome(): ValidacaoException {
            return new ValidacaoException(
                ['nome' => 'Já existe um instrumento com este nome.'],
                'Já existe um instrumento com este nome.',
                409,
                'JA_EXISTE'
            );
        }
    }

?>
