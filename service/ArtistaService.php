<?php

    require_once __DIR__ . '/../dao/ArtistaDAO.php';
    require_once __DIR__ . '/../model/Artista.php';
    require_once __DIR__ . '/ValidacaoException.php';
    require_once __DIR__ . '/LogsService.php';

    class ArtistaService {

        private ArtistaDAO $dao;
        private LogsService $logs;
        private string $tipo;

        public function __construct(string $tipo) {
            if (!Artista::tipoValido($tipo)) {
                throw new InvalidArgumentException('Tipo de artista inválido.');
            }

            $this->tipo = strtolower(trim($tipo));
            $this->dao = new ArtistaDAO($this->tipo);
            $this->logs = new LogsService();
        }

        /** @return Artista[] */
        public function listar(string $pesquisa = ''): array {
            return $this->dao->listarTodos(trim($pesquisa));
        }

        public function obter(int $codigo): Artista {
            $artista = $this->dao->buscarPorId($codigo);

            if ($artista === null) {
                throw new ValidacaoException(
                    ['_geral' => 'Artista não encontrado.'],
                    'Artista não encontrado.',
                    404,
                    'NAO_ENCONTRADO'
                );
            }

            return $artista;
        }

        public function criar(array $dados): Artista {
            $artista = $this->construir(null, $dados);
            $this->validar($artista, null);

            $this->dao->begin();

            try {
                $novoId = $this->dao->inserir($artista);

                if ($novoId < 0) {
                    throw new ValidacaoException(
                        ['_geral' => 'Não foi possível guardar o artista.'],
                        'Não foi possível guardar o artista.',
                        500,
                        'ERRO_INTERNO'
                    );
                }

                $artista->setCodigo($novoId);

                if ($this->tipo === 'musico') {
                    $this->dao->sincronizarInstrumentos($novoId, $artista->getInstrumentos());
                }

                $this->dao->commit();
            } catch (Throwable $e) {
                $this->dao->rollback();

                if ($e instanceof ValidacaoException) {
                    throw $e;
                }

                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível guardar o artista.'],
                    'Não foi possível guardar o artista.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar(
                'Criou o ' . $this->nomeTipo() . ': ' . $artista->getNomeCompleto()
            );

            return $artista;
        }

        public function atualizar(int $codigo, array $dados): Artista {
            $artista = $this->obter($codigo);
            $artista = $this->construir($codigo, $dados, $artista);
            $this->validar($artista, $codigo);

            $this->dao->begin();

            try {
                if (!$this->dao->atualizar($artista)) {
                    throw new ValidacaoException(
                        ['_geral' => 'Não foi possível atualizar o artista.'],
                        'Não foi possível atualizar o artista.',
                        500,
                        'ERRO_INTERNO'
                    );
                }

                if ($this->tipo === 'musico') {
                    $this->dao->sincronizarInstrumentos($codigo, $artista->getInstrumentos());
                }

                $this->dao->commit();
            } catch (Throwable $e) {
                $this->dao->rollback();

                if ($e instanceof ValidacaoException) {
                    throw $e;
                }

                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível atualizar o artista.'],
                    'Não foi possível atualizar o artista.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar(
                'Atualizou o ' . $this->nomeTipo() . ' ID ' . $codigo
                . ': ' . $artista->getNomeCompleto()
            );

            return $artista;
        }

        public function remover(int $codigo): void {
            $artista = $this->obter($codigo);

            if ($this->dao->contarRelacoes($codigo) > 0) {
                throw new ValidacaoException(
                    ['_geral' => 'O artista está associado a discos ou faixas e não pode ser removido.'],
                    'O artista está associado a discos ou faixas e não pode ser removido.',
                    409,
                    'EM_USO'
                );
            }

            if (!$this->dao->remover($codigo)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível remover o artista.'],
                    'Não foi possível remover o artista.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar(
                'Removeu o ' . $this->nomeTipo() . ' ID ' . $codigo
                . ' (' . $artista->getNomeCompleto() . ')'
            );
        }

        public function serializar(Artista $artista): array {
            $dados = $artista->toArray();

            if ($artista->getTipo() === 'musico' && $artista->getCodigo() !== null) {
                $dados['instrumentos'] = $this->dao->instrumentosDoMusico(
                    (int) $artista->getCodigo()
                );
            } else {
                $dados['instrumentos'] = [];
            }

            return $dados;
        }

        private function construir(?int $codigo, array $dados, ?Artista $atual = null): Artista {
            $instrumentos = $this->tipo === 'musico'
                ? ($dados['instrumentos'] ?? [])
                : [];

            if (!is_array($instrumentos)) {
                $instrumentos = [];
            }

            return new Artista(
                $codigo,
                $this->tipo,
                $dados['nome'] ?? ($atual ? $atual->getNome() : ''),
                $dados['apelido'] ?? ($atual ? $atual->getApelido() : ''),
                $dados['nomeArtistico'] ?? ($atual ? $atual->getNomeArtistico() : ''),
                $dados['contacto'] ?? ($atual ? $atual->getContacto() : ''),
                $dados['email'] ?? ($atual ? $atual->getEmail() : ''),
                $instrumentos
            );
        }

        private function validar(Artista $artista, ?int $ignorar): void {
            $erros = $artista->validar();

            if ($erros !== []) {
                throw new ValidacaoException($erros, 'Corrija os campos indicados.');
            }

            if ($this->dao->existeNome($artista->getNome(), $artista->getApelido(), $ignorar)) {
                throw new ValidacaoException(
                    ['nome' => 'Já existe um artista com este nome e apelido.'],
                    'Já existe um artista com este nome e apelido.',
                    409,
                    'JA_EXISTE'
                );
            }

            if ($this->tipo === 'musico' && $artista->getInstrumentos() !== []) {
                $existentes = $this->dao->instrumentosExistentes($artista->getInstrumentos());
                $emFalta = array_diff($artista->getInstrumentos(), $existentes);

                if ($emFalta !== []) {
                    throw new ValidacaoException(
                        ['instrumentos' => 'Um ou mais instrumentos indicados não existem.'],
                        'Um ou mais instrumentos indicados não existem.'
                    );
                }
            }
        }

        private function nomeTipo(): string {
            return match ($this->tipo) {
                'cantor' => 'cantor',
                'compositor' => 'compositor',
                default => 'músico',
            };
        }
    }

?>
