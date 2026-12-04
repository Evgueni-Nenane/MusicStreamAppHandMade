<?php

    require_once __DIR__ . '/../dao/DiscoDAO.php';
    require_once __DIR__ . '/../model/Disco.php';
    require_once __DIR__ . '/FaixaService.php';
    require_once __DIR__ . '/ValidacaoException.php';
    require_once __DIR__ . '/LogsService.php';

    class DiscoService {

        private DiscoDAO $dao;
        private FaixaService $faixas;
        private LogsService $logs;

        public function __construct() {
            $this->dao = new DiscoDAO();
            $this->faixas = new FaixaService();
            $this->logs = new LogsService();
        }

        /** @return Disco[] */
        public function listar(string $pesquisa = ''): array {
            return $this->dao->listarTodos(trim($pesquisa));
        }

        public function obter(int $codigo): Disco {
            $disco = $this->dao->buscarPorId($codigo);

            if ($disco === null) {
                throw new ValidacaoException(
                    ['_geral' => 'Disco não encontrado.'],
                    'Disco não encontrado.',
                    404,
                    'NAO_ENCONTRADO'
                );
            }

            return $disco;
        }

        public function detalhe(int $codigo): array {
            $disco = $this->obter($codigo);

            return [
                'disco' => $disco->toArray(),
                'editora' => $disco->getEditora() !== null ? [
                    'codigo' => $disco->getEditora(),
                    'nome' => $disco->getEditoraNome(),
                ] : null,
                'generos' => $this->dao->generosDoDisco($codigo),
                'gravadoras' => $this->dao->gravadorasDoDisco($codigo),
                'cantores' => $this->dao->cantoresDoDisco($codigo),
                'compositores' => $this->dao->compositoresDoDisco($codigo),
                'musicos' => $this->dao->musicosDoDisco($codigo),
                'produtores' => $this->dao->produtoresDoDisco($codigo),
                'faixas' => $this->faixas->listarPorDisco($codigo),
            ];
        }

        public function criar(array $dados): Disco {
            $disco = $this->construir(null, $dados);
            $this->validar($disco, null);

            $this->dao->begin();

            try {
                $novoId = $this->dao->inserir($disco);

                if ($novoId < 0) {
                    throw new ValidacaoException(
                        ['_geral' => 'Não foi possível guardar o disco.'],
                        'Não foi possível guardar o disco.',
                        500,
                        'ERRO_INTERNO'
                    );
                }

                $disco->setCodigo($novoId);
                $this->dao->sincronizarRelacoes($novoId, $disco);
                $this->dao->commit();
            } catch (Throwable $e) {
                $this->dao->rollback();

                if ($e instanceof ValidacaoException) {
                    throw $e;
                }

                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível guardar o disco.'],
                    'Não foi possível guardar o disco.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar('Criou o disco: ' . $disco->getTitulo());

            return $disco;
        }

        public function atualizar(int $codigo, array $dados): Disco {
            $disco = $this->obter($codigo);
            $disco = $this->construir($codigo, $dados, $disco);
            $this->validar($disco, $codigo);

            $this->dao->begin();

            try {
                if (!$this->dao->atualizar($disco)) {
                    throw new ValidacaoException(
                        ['_geral' => 'Não foi possível atualizar o disco.'],
                        'Não foi possível atualizar o disco.',
                        500,
                        'ERRO_INTERNO'
                    );
                }

                $this->dao->sincronizarRelacoes($codigo, $disco);
                $this->dao->commit();
            } catch (Throwable $e) {
                $this->dao->rollback();

                if ($e instanceof ValidacaoException) {
                    throw $e;
                }

                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível atualizar o disco.'],
                    'Não foi possível atualizar o disco.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar(
                'Atualizou o disco ID ' . $codigo . ': ' . $disco->getTitulo()
            );

            return $disco;
        }

        public function remover(int $codigo): void {
            $disco = $this->obter($codigo);

            if (!$this->dao->remover($codigo)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível remover o disco.'],
                    'Não foi possível remover o disco.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar(
                'Removeu o disco ID ' . $codigo . ' (' . $disco->getTitulo() . ')'
            );
        }

        private function construir(?int $codigo, array $dados, ?Disco $atual = null): Disco {
            return new Disco(
                $codigo,
                $dados['titulo'] ?? ($atual ? $atual->getTitulo() : ''),
                $dados['genero'] ?? ($atual ? $atual->getGenero() : ''),
                $dados['preco'] ?? ($atual ? $atual->getPreco() : null),
                $dados['anoEdicao'] ?? ($atual ? $atual->getAnoEdicao() : null),
                $dados['dataEdicao'] ?? ($atual ? $atual->getDataEdicao() : null),
                $dados['editora'] ?? ($atual ? $atual->getEditora() : null),
                $this->lista($dados, 'generos', $atual ? $atual->getGeneros() : []),
                $this->lista($dados, 'gravadoras', $atual ? $atual->getGravadoras() : []),
                $this->lista($dados, 'cantores', $atual ? $atual->getCantores() : []),
                $this->lista($dados, 'compositores', $atual ? $atual->getCompositores() : []),
                $this->lista($dados, 'musicos', $atual ? $atual->getMusicos() : []),
                $this->lista($dados, 'produtores', $atual ? $atual->getProdutores() : [])
            );
        }

        private function lista(array $dados, string $chave, array $atual): array {
            if (!array_key_exists($chave, $dados)) {
                return $atual;
            }

            return is_array($dados[$chave]) ? $dados[$chave] : [];
        }

        private function validar(Disco $disco, ?int $ignorar): void {
            $erros = $disco->validar();

            if ($erros !== []) {
                throw new ValidacaoException($erros, 'Corrija os campos indicados.');
            }

            if ($disco->getEditora() !== null
                && $this->dao->idsExistentes('editora', [$disco->getEditora()]) === []) {
                throw new ValidacaoException(
                    ['editora' => 'A editora indicada não existe.'],
                    'A editora indicada não existe.'
                );
            }

            $this->validarRelacoes('genero', $disco->getGeneros(), 'generos');
            $this->validarRelacoes('gravadora', $disco->getGravadoras(), 'gravadoras');
            $this->validarRelacoes('cantor', $disco->getCantores(), 'cantores');
            $this->validarRelacoes('compositor', $disco->getCompositores(), 'compositores');
            $this->validarRelacoes('musico', $disco->getMusicos(), 'musicos');
            $this->validarRelacoes('produtor', $disco->getProdutores(), 'produtores');
        }

        /** @param int[] $codigos */
        private function validarRelacoes(string $tipo, array $codigos, string $campo): void {
            if ($codigos === []) {
                return;
            }

            $existentes = $this->dao->idsExistentes($tipo, $codigos);

            if (array_diff($codigos, $existentes) !== []) {
                throw new ValidacaoException(
                    [$campo => 'Uma ou mais relações indicadas não existem.'],
                    'Uma ou mais relações indicadas não existem.'
                );
            }
        }
    }

?>
