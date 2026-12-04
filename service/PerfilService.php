<?php

    require_once __DIR__ . '/../dao/Connection.php';
    require_once __DIR__ . '/../dao/NivelAcessoDAO.php';
    require_once __DIR__ . '/../dao/PermissaoDAO.php';
    require_once __DIR__ . '/../model/NivelAcesso.php';
    require_once __DIR__ . '/../model/Permissao.php';
    require_once __DIR__ . '/AutorizacaoService.php';
    require_once __DIR__ . '/ValidacaoException.php';
    require_once __DIR__ . '/LogsService.php';

    class PerfilService {

        private $conn;
        private NivelAcessoDAO $niveis;
        private PermissaoDAO $permissoes;
        private LogsService $logs;

        public function __construct() {
            $this->conn = Connection::connectionDB();
            $this->niveis = new NivelAcessoDAO($this->conn);
            $this->permissoes = new PermissaoDAO($this->conn);
            $this->logs = new LogsService();
        }

        /** @return array<int, array> */
        public function listar(): array {
            $resultado = [];

            foreach ($this->niveis->listarTodos() as $nivel) {
                $codigo = (int) $nivel->getCodigoNivel();
                $codigos = $this->permissoes->codigosPorNivel($codigo);

                $resultado[] = [
                    'codigo' => $codigo,
                    'nome' => $nivel->getNomeNivel(),
                    'descricao' => $nivel->getDescricao(),
                    'sistema' => $nivel->isSistema(),
                    'permissoes' => $codigos,
                    'chaves' => $this->permissoes->chavesPorNivel($codigo),
                ];
            }

            return $resultado;
        }

        /** @return array<int, array> */
        public function listarPermissoes(): array {
            return array_map(
                static fn(Permissao $permissao): array => [
                    'codigo' => (int) $permissao->getCodigoPermissao(),
                    'chave' => $permissao->getChavePermissao(),
                    'modulo' => $permissao->getModulo(),
                    'descricao' => $permissao->getDescricao(),
                    'sistema' => $permissao->isSistema(),
                ],
                $this->permissoes->listarTodas()
            );
        }

        public function criar(string $nome, string $descricao): NivelAcesso {
            $nome = trim($nome);
            $descricao = trim($descricao);
            $this->validarNome($nome, null);

            $nivel = new NivelAcesso(null, $nome, $descricao !== '' ? $descricao : null, false);
            $novoId = $this->niveis->inserir($nivel);

            if ($novoId < 0) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível criar o perfil.'],
                    'Não foi possível criar o perfil.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $nivel->setCodigoNivel($novoId);
            $this->logs->registar('Criou o perfil: ' . $nome);

            return $nivel;
        }

        public function atualizar(int $codigo, string $nome, string $descricao): NivelAcesso {
            $nivel = $this->obter($codigo);
            $nome = trim($nome);
            $descricao = trim($descricao);

            if ($nivel->isSistema() && $nome !== $nivel->getNomeNivel()) {
                throw new ValidacaoException(
                    ['nome' => 'Os perfis de sistema não podem ser renomeados.'],
                    'Os perfis de sistema não podem ser renomeados.',
                    409,
                    'OPERACAO_PROIBIDA'
                );
            }

            $this->validarNome($nome, $codigo);
            $nivel->setNomeNivel($nome);
            $nivel->setDescricao($descricao !== '' ? $descricao : null);

            if (!$this->niveis->atualizar($nivel)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível atualizar o perfil.'],
                    'Não foi possível atualizar o perfil.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            AutorizacaoService::limparCache();
            $this->logs->registar('Atualizou o perfil ID ' . $codigo . ': ' . $nome);

            return $nivel;
        }

        public function remover(int $codigo): void {
            $nivel = $this->obter($codigo);

            if ($nivel->isSistema()) {
                throw new ValidacaoException(
                    ['_geral' => 'Os perfis de sistema não podem ser removidos.'],
                    'Os perfis de sistema não podem ser removidos.',
                    409,
                    'OPERACAO_PROIBIDA'
                );
            }

            if ($this->niveis->contarUtilizadores($codigo) > 0) {
                throw new ValidacaoException(
                    ['_geral' => 'O perfil tem utilizadores associados e não pode ser removido.'],
                    'O perfil tem utilizadores associados e não pode ser removido.',
                    409,
                    'EM_USO'
                );
            }

            if (!$this->niveis->remover($codigo)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível remover o perfil.'],
                    'Não foi possível remover o perfil.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            AutorizacaoService::limparCache();
            $this->logs->registar('Removeu o perfil ID ' . $codigo . ' (' . $nivel->getNomeNivel() . ')');
        }

        /** @param int[] $codigosPermissao */
        public function substituirPermissoes(int $codigo, array $codigosPermissao): void {
            $nivel = $this->obter($codigo);
            $atual = AutorizacaoService::utilizador();

            if ($atual !== null && (int) ($atual->getPerfil()?->getCodigoNivel() ?? 0) === $codigo) {
                throw new ValidacaoException(
                    ['_geral' => 'Não pode alterar as permissões do seu próprio perfil.'],
                    'Não pode alterar as permissões do seu próprio perfil.',
                    409,
                    'OPERACAO_PROIBIDA'
                );
            }

            $codigos = array_values(array_unique(array_map('intval', $codigosPermissao)));
            $codigos = array_values(array_filter($codigos, static fn(int $c): bool => $c > 0));

            $existentes = $this->permissoes->existentes($codigos);

            if (array_diff($codigos, $existentes) !== []) {
                throw new ValidacaoException(
                    ['permissoes' => 'Uma ou mais permissões indicadas não existem.'],
                    'Uma ou mais permissões indicadas não existem.'
                );
            }

            $this->conn->begin_transaction();

            try {
                $sql = "DELETE FROM NivelPermissao WHERE CodigoNivel = ?";
                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param('i', $codigo);
                $stmt->execute();

                if ($codigos !== []) {
                    $sql = "INSERT INTO NivelPermissao (CodigoNivel, CodigoPermissao) VALUES (?, ?)";
                    $stmt = $this->conn->prepare($sql);

                    foreach ($codigos as $codigoPermissao) {
                        $stmt->bind_param('ii', $codigo, $codigoPermissao);
                        $stmt->execute();
                    }
                }

                $sql = "SELECT COUNT(DISTINCT u.Codigo_User) AS total
                        FROM Utilizador u
                        INNER JOIN NivelPermissao np ON np.CodigoNivel = u.Perfil
                        INNER JOIN Permissao p ON p.CodigoPermissao = np.CodigoPermissao
                        WHERE p.ChavePermissao = 'perfis.gerir_permissoes'";

                $total = (int) $this->conn->query($sql)->fetch_assoc()['total'];

                if ($total === 0) {
                    throw new ValidacaoException(
                        ['_geral' => 'A alteração deixaria o sistema sem administrador.'],
                        'A alteração deixaria o sistema sem administrador.',
                        409,
                        'OPERACAO_PROIBIDA'
                    );
                }

                $this->conn->commit();
            } catch (Throwable $e) {
                $this->conn->rollback();

                if ($e instanceof ValidacaoException) {
                    throw $e;
                }

                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível gravar a matriz de permissões.'],
                    'Não foi possível gravar a matriz de permissões.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            AutorizacaoService::limparCache();
            $this->logs->registar(
                'Atualizou as permissões do perfil ID ' . $codigo
                . ' (' . $nivel->getNomeNivel() . '): ' . count($codigos) . ' permissões'
            );
        }

        private function obter(int $codigo): NivelAcesso {
            $nivel = $this->niveis->buscarPorId($codigo);

            if ($nivel === null) {
                throw new ValidacaoException(
                    ['_geral' => 'Perfil não encontrado.'],
                    'Perfil não encontrado.',
                    404,
                    'NAO_ENCONTRADO'
                );
            }

            return $nivel;
        }

        private function validarNome(string $nome, ?int $ignorar): void {
            $tamanho = mb_strlen($nome, 'UTF-8');

            if ($tamanho < 2) {
                throw new ValidacaoException(
                    ['nome' => 'O nome do perfil deve ter pelo menos 2 caracteres.'],
                    'Corrija os campos indicados.'
                );
            }

            if ($tamanho > 50) {
                throw new ValidacaoException(
                    ['nome' => 'O nome do perfil não pode exceder 50 caracteres.'],
                    'Corrija os campos indicados.'
                );
            }

            if ($this->niveis->existeNome($nome, $ignorar)) {
                throw new ValidacaoException(
                    ['nome' => 'Já existe um perfil com este nome.'],
                    'Já existe um perfil com este nome.',
                    409,
                    'JA_EXISTE'
                );
            }
        }
    }

?>
