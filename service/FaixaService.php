<?php

    require_once __DIR__ . '/../dao/FaixaDAO.php';
    require_once __DIR__ . '/../dao/DiscoDAO.php';
    require_once __DIR__ . '/../model/Faixa.php';
    require_once __DIR__ . '/ValidacaoException.php';
    require_once __DIR__ . '/LogsService.php';

    class FaixaService {

        private FaixaDAO $dao;
        private DiscoDAO $discos;
        private LogsService $logs;

        public function __construct() {
            $this->dao = new FaixaDAO();
            $this->discos = new DiscoDAO();
            $this->logs = new LogsService();
        }

        /** @return array<int, array> */
        public function listarPorDisco(int $idDisco): array {
            if ($this->discos->buscarPorId($idDisco) === null) {
                throw new ValidacaoException(
                    ['_geral' => 'Disco não encontrado.'],
                    'Disco não encontrado.',
                    404,
                    'NAO_ENCONTRADO'
                );
            }

            return array_map(
                fn(Faixa $faixa): array => $this->serializar($faixa),
                $this->dao->listarPorDisco($idDisco)
            );
        }

        public function obter(int $codigo): Faixa {
            $faixa = $this->dao->buscarPorId($codigo);

            if ($faixa === null) {
                throw new ValidacaoException(
                    ['_geral' => 'Faixa não encontrada.'],
                    'Faixa não encontrada.',
                    404,
                    'NAO_ENCONTRADO'
                );
            }

            return $faixa;
        }

        public function criar(array $dados): Faixa {
            $faixa = $this->construir(null, $dados);
            $this->validar($faixa, null);

            $this->dao->begin();

            try {
                $novoId = $this->dao->inserir($faixa);

                if ($novoId < 0) {
                    throw new ValidacaoException(
                        ['_geral' => 'Não foi possível guardar a faixa.'],
                        'Não foi possível guardar a faixa.',
                        500,
                        'ERRO_INTERNO'
                    );
                }

                $faixa->setCodigo($novoId);
                $this->dao->sincronizarRelacoes($novoId, $faixa);
                $this->dao->commit();
            } catch (Throwable $e) {
                $this->dao->rollback();

                if ($e instanceof ValidacaoException) {
                    throw $e;
                }

                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível guardar a faixa.'],
                    'Não foi possível guardar a faixa.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar('Criou a faixa: ' . $faixa->getNome());

            return $faixa;
        }

        public function atualizar(int $codigo, array $dados): Faixa {
            $faixa = $this->obter($codigo);
            $faixa = $this->construir($codigo, $dados, $faixa);
            $this->validar($faixa, $codigo);

            $this->dao->begin();

            try {
                if (!$this->dao->atualizar($faixa)) {
                    throw new ValidacaoException(
                        ['_geral' => 'Não foi possível atualizar a faixa.'],
                        'Não foi possível atualizar a faixa.',
                        500,
                        'ERRO_INTERNO'
                    );
                }

                $this->dao->sincronizarRelacoes($codigo, $faixa);
                $this->dao->commit();
            } catch (Throwable $e) {
                $this->dao->rollback();

                if ($e instanceof ValidacaoException) {
                    throw $e;
                }

                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível atualizar a faixa.'],
                    'Não foi possível atualizar a faixa.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar('Atualizou a faixa ID ' . $codigo . ': ' . $faixa->getNome());

            return $faixa;
        }

        public function remover(int $codigo): void {
            $faixa = $this->obter($codigo);

            if (!$this->dao->remover($codigo)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível remover a faixa.'],
                    'Não foi possível remover a faixa.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar(
                'Removeu a faixa ID ' . $codigo . ' (' . $faixa->getNome() . ')'
            );
        }

        public function serializar(Faixa $faixa): array {
            $dados = $faixa->toArray();
            $codigo = (int) $faixa->getCodigo();

            $dados['cantores'] = $this->dao->cantoresDaFaixa($codigo);
            $dados['compositores'] = $this->dao->compositoresDaFaixa($codigo);
            $dados['musicos'] = $this->dao->musicosDaFaixa($codigo);
            $dados['produtores'] = $this->dao->produtoresDaFaixa($codigo);

            return $dados;
        }

        private function construir(?int $codigo, array $dados, ?Faixa $atual = null): Faixa {
            return new Faixa(
                $codigo,
                $dados['idDisco'] ?? ($atual ? $atual->getIdDisco() : null),
                $dados['numero'] ?? ($atual ? $atual->getNumero() : null),
                $dados['nome'] ?? ($atual ? $atual->getNome() : ''),
                $dados['artistaPrincipal'] ?? ($atual ? $atual->getArtistaPrincipal() : ''),
                $dados['duracao'] ?? ($atual ? $atual->getDuracao() : ''),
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

        private function validar(Faixa $faixa, ?int $ignorar): void {
            $erros = $faixa->validar();

            if ($erros !== []) {
                throw new ValidacaoException($erros, 'Corrija os campos indicados.');
            }

            if ($this->discos->buscarPorId((int) $faixa->getIdDisco()) === null) {
                throw new ValidacaoException(
                    ['idDisco' => 'O disco indicado não existe.'],
                    'O disco indicado não existe.'
                );
            }

            if ($this->dao->existeNumero((int) $faixa->getIdDisco(), (int) $faixa->getNumero(), $ignorar)) {
                throw new ValidacaoException(
                    ['numero' => 'Já existe uma faixa com este número neste disco.'],
                    'Já existe uma faixa com este número neste disco.',
                    409,
                    'JA_EXISTE'
                );
            }

            $this->validarRelacoes('cantor', $faixa->getCantores(), 'cantores');
            $this->validarRelacoes('compositor', $faixa->getCompositores(), 'compositores');
            $this->validarRelacoes('musico', $faixa->getMusicos(), 'musicos');
            $this->validarRelacoes('produtor', $faixa->getProdutores(), 'produtores');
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
