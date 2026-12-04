<?php

    require_once __DIR__ . '/../dao/GeneroDAO.php';
    require_once __DIR__ . '/../model/Genero.php';
    require_once __DIR__ . '/ValidacaoException.php';
    require_once __DIR__ . '/LogsService.php';

    class GeneroService {

        private GeneroDAO $dao;
        private LogsService $logs;

        public function __construct() {
            $this->dao = new GeneroDAO();
            $this->logs = new LogsService();
        }

        /** @return Genero[] */
        public function listar(string $pesquisa = ''): array {
            return $this->dao->listarTodos(trim($pesquisa));
        }

        public function obter(int $codigo): Genero {
            $genero = $this->dao->buscarPorId($codigo);

            if ($genero === null) {
                throw new ValidacaoException(
                    ['_geral' => 'Género não encontrado.'],
                    'Género não encontrado.',
                    404,
                    'NAO_ENCONTRADO'
                );
            }

            return $genero;
        }

        public function criar(string $nome): Genero {
            $genero = new Genero(null, $nome);
            $this->validar($genero, null);

            $novoId = $this->dao->inserir($genero);

            if ($novoId === -2) {
                throw $this->conflitoNome();
            }

            if ($novoId < 0) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível guardar o género.'],
                    'Não foi possível guardar o género.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $genero->setCodigo($novoId);
            $this->logs->registar('Criou o género: ' . $genero->getNome());

            return $genero;
        }

        public function atualizar(int $codigo, string $nome): Genero {
            $genero = $this->obter($codigo);
            $genero->setNome($nome);
            $this->validar($genero, $codigo);

            if (!$this->dao->atualizar($genero)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível atualizar o género.'],
                    'Não foi possível atualizar o género.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar(
                'Atualizou o género ID ' . $codigo . ' para: ' . $genero->getNome()
            );

            return $genero;
        }

        public function remover(int $codigo): void {
            $genero = $this->obter($codigo);
            $emUso = $this->dao->contarDiscosAssociados($codigo);

            if ($emUso > 0) {
                throw new ValidacaoException(
                    ['_geral' => 'O género está associado a discos e não pode ser removido.'],
                    'O género está associado a discos e não pode ser removido.',
                    409,
                    'EM_USO'
                );
            }

            if (!$this->dao->remover($codigo)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível remover o género.'],
                    'Não foi possível remover o género.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar(
                'Removeu o género ID ' . $codigo . ' (' . $genero->getNome() . ')'
            );
        }

        private function validar(Genero $genero, ?int $ignorar): void {
            $erros = $genero->validar();

            if ($erros !== []) {
                throw new ValidacaoException($erros, 'Corrija os campos indicados.');
            }

            if ($this->dao->existeNome($genero->getNome(), $ignorar)) {
                throw $this->conflitoNome();
            }
        }

        private function conflitoNome(): ValidacaoException {
            return new ValidacaoException(
                ['nome' => 'Já existe um género com este nome.'],
                'Já existe um género com este nome.',
                409,
                'JA_EXISTE'
            );
        }
    }

?>
