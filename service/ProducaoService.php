<?php

    require_once __DIR__ . '/../dao/ProducaoDAO.php';
    require_once __DIR__ . '/../model/EntidadeProducao.php';
    require_once __DIR__ . '/ValidacaoException.php';
    require_once __DIR__ . '/LogsService.php';

    class ProducaoService {

        private ProducaoDAO $dao;
        private LogsService $logs;
        private string $tipo;

        public function __construct(string $tipo) {
            if (!EntidadeProducao::tipoValido($tipo)) {
                throw new InvalidArgumentException('Tipo de produção inválido.');
            }

            $this->tipo = strtolower(trim($tipo));
            $this->dao = new ProducaoDAO($this->tipo);
            $this->logs = new LogsService();
        }

        /** @return EntidadeProducao[] */
        public function listar(string $pesquisa = ''): array {
            return $this->dao->listarTodos(trim($pesquisa));
        }

        public function obter(int $codigo): EntidadeProducao {
            $entidade = $this->dao->buscarPorId($codigo);

            if ($entidade === null) {
                throw new ValidacaoException(
                    ['_geral' => 'Entidade de produção não encontrada.'],
                    'Entidade de produção não encontrada.',
                    404,
                    'NAO_ENCONTRADO'
                );
            }

            return $entidade;
        }

        public function criar(array $dados): EntidadeProducao {
            $entidade = $this->construir(null, $dados);
            $this->validar($entidade, null);

            $novoId = $this->dao->inserir($entidade);

            if ($novoId < 0) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível guardar a entidade de produção.'],
                    'Não foi possível guardar a entidade de produção.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $entidade->setCodigo($novoId);
            $this->logs->registar(
                'Criou o ' . $this->nomeTipo() . ': ' . $entidade->getNomeCompleto()
            );

            return $entidade;
        }

        public function atualizar(int $codigo, array $dados): EntidadeProducao {
            $entidade = $this->obter($codigo);
            $entidade = $this->construir($codigo, $dados, $entidade);
            $this->validar($entidade, $codigo);

            if (!$this->dao->atualizar($entidade)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível atualizar a entidade de produção.'],
                    'Não foi possível atualizar a entidade de produção.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar(
                'Atualizou o ' . $this->nomeTipo() . ' ID ' . $codigo
                . ': ' . $entidade->getNomeCompleto()
            );

            return $entidade;
        }

        public function remover(int $codigo): void {
            $entidade = $this->obter($codigo);

            if ($this->dao->contarRelacoes($codigo) > 0) {
                throw new ValidacaoException(
                    ['_geral' => 'A entidade está associada a discos ou faixas e não pode ser removida.'],
                    'A entidade está associada a discos ou faixas e não pode ser removida.',
                    409,
                    'EM_USO'
                );
            }

            if (!$this->dao->remover($codigo)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível remover a entidade de produção.'],
                    'Não foi possível remover a entidade de produção.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar(
                'Removeu o ' . $this->nomeTipo() . ' ID ' . $codigo
                . ' (' . $entidade->getNomeCompleto() . ')'
            );
        }

        private function construir(?int $codigo, array $dados, ?EntidadeProducao $atual = null): EntidadeProducao {
            return new EntidadeProducao(
                $codigo,
                $this->tipo,
                $dados['nome'] ?? ($atual ? $atual->getNome() : ''),
                $dados['apelido'] ?? ($atual ? $atual->getApelido() : ''),
                $dados['nomeArtistico'] ?? ($atual ? $atual->getNomeArtistico() : ''),
                $dados['contacto'] ?? ($atual ? $atual->getContacto() : ''),
                $dados['email'] ?? ($atual ? $atual->getEmail() : ''),
                $dados['endereco'] ?? ($atual ? $atual->getEndereco() : '')
            );
        }

        private function validar(EntidadeProducao $entidade, ?int $ignorar): void {
            $erros = $entidade->validar();

            if ($erros !== []) {
                throw new ValidacaoException($erros, 'Corrija os campos indicados.');
            }

            if ($this->dao->existeNome($entidade->getNome(), $ignorar)) {
                throw new ValidacaoException(
                    ['nome' => 'Já existe uma entidade com este nome.'],
                    'Já existe uma entidade com este nome.',
                    409,
                    'JA_EXISTE'
                );
            }
        }

        private function nomeTipo(): string {
            return match ($this->tipo) {
                'gravadora' => 'gravadora',
                'editora' => 'editora',
                default => 'produtor',
            };
        }
    }

?>
