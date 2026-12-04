<?php

    require_once __DIR__ . '/../dao/UtilizadorDAO.php';
    require_once __DIR__ . '/../dao/NivelAcessoDAO.php';
    require_once __DIR__ . '/../dao/PermissaoDAO.php';
    require_once __DIR__ . '/../configs/PasswordHasher.php';
    require_once __DIR__ . '/../configs/Sessao.php';
    require_once __DIR__ . '/../model/Utilizador.php';
    require_once __DIR__ . '/../model/NivelAcesso.php';
    require_once __DIR__ . '/AutorizacaoService.php';
    require_once __DIR__ . '/ValidacaoException.php';
    require_once __DIR__ . '/LogsService.php';

    class UtilizadorService {

        private UtilizadorDAO $dao;
        private NivelAcessoDAO $niveis;
        private PermissaoDAO $permissoes;
        private LogsService $logs;

        public function __construct() {
            $this->dao = new UtilizadorDAO();
            $this->niveis = new NivelAcessoDAO();
            $this->permissoes = new PermissaoDAO();
            $this->logs = new LogsService();
        }

        /** @return Utilizador[] */
        public function listar(string $pesquisa = ''): array {
            $pesquisa = mb_strtolower(trim($pesquisa), 'UTF-8');
            $utilizadores = $this->dao->listarTodos();

            if ($pesquisa === '') {
                return $utilizadores;
            }

            return array_values(array_filter(
                $utilizadores,
                static function (Utilizador $utilizador) use ($pesquisa): bool {
                    $texto = mb_strtolower(
                        implode(' ', [
                            (string) $utilizador->getNome(),
                            (string) $utilizador->getApelido(),
                            (string) $utilizador->getUsername(),
                            (string) $utilizador->getEmail(),
                        ]),
                        'UTF-8'
                    );

                    return mb_strpos($texto, $pesquisa) !== false;
                }
            ));
        }

        public function obter(int $codigo): Utilizador {
            $utilizador = $this->dao->buscarPorId($codigo);

            if ($utilizador === null) {
                throw new ValidacaoException(
                    ['_geral' => 'Utilizador não encontrado.'],
                    'Utilizador não encontrado.',
                    404,
                    'NAO_ENCONTRADO'
                );
            }

            return $utilizador;
        }

        public function criar(array $dados): Utilizador {
            $this->validarDados($dados, null, true);

            $perfil = $this->niveis->buscarPorId((int) ($dados['perfil'] ?? 0));

            if ($perfil === null) {
                throw new ValidacaoException(
                    ['perfil' => 'O perfil indicado não existe.'],
                    'O perfil indicado não existe.'
                );
            }

            $senha = PasswordHasher::hashPassword((string) $dados['password']);

            if ($senha === null) {
                throw new ValidacaoException(
                    ['password' => 'Não foi possível processar a palavra-passe.'],
                    'Não foi possível processar a palavra-passe.'
                );
            }

            $utilizador = new Utilizador(
                null,
                trim((string) ($dados['nome'] ?? '')),
                trim((string) ($dados['apelido'] ?? '')),
                trim((string) ($dados['username'] ?? '')),
                trim((string) ($dados['genero'] ?? '')),
                $perfil,
                trim((string) ($dados['email'] ?? '')),
                trim((string) ($dados['contacto'] ?? '')),
                $senha,
                true
            );

            if (!$this->dao->inserir($utilizador)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível criar o utilizador.'],
                    'Não foi possível criar o utilizador.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $criado = $this->dao->buscarPorUsername($utilizador->getUsername());

            if ($criado === null) {
                throw new ValidacaoException(
                    ['_geral' => 'O utilizador foi criado mas não pôde ser lido.'],
                    'O utilizador foi criado mas não pôde ser lido.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar('Criou o utilizador: ' . $criado->getUsername());

            return $criado;
        }

        public function atualizar(int $codigo, array $dados): Utilizador {
            $utilizador = $this->obter($codigo);
            $atual = AutorizacaoService::utilizador();

            $dados = array_merge([
                'nome' => $utilizador->getNome(),
                'apelido' => $utilizador->getApelido(),
                'username' => $utilizador->getUsername(),
                'genero' => $utilizador->getGenero(),
                'email' => $utilizador->getEmail(),
                'contacto' => $utilizador->getContacto(),
                'perfil' => $utilizador->getPerfil()?->getCodigoNivel(),
            ], $dados);

            $perfilCodigo = (int) ($dados['perfil'] ?? 0);

            if ($atual !== null && (int) $atual->getCodigo() === $codigo
                && $perfilCodigo !== (int) ($utilizador->getPerfil()?->getCodigoNivel() ?? 0)) {
                throw new ValidacaoException(
                    ['perfil' => 'Não pode alterar o seu próprio perfil.'],
                    'Não pode alterar o seu próprio perfil.',
                    409,
                    'OPERACAO_PROIBIDA'
                );
            }

            $this->validarDados($dados, $codigo, false);

            $perfil = $this->niveis->buscarPorId($perfilCodigo);

            if ($perfil === null) {
                throw new ValidacaoException(
                    ['perfil' => 'O perfil indicado não existe.'],
                    'O perfil indicado não existe.'
                );
            }

            $eraAdministrador = $this->eAdministrador($utilizador);
            $seraAdministrador = in_array(
                'perfis.gerir_permissoes',
                $this->permissoes->chavesPorNivel($perfilCodigo),
                true
            );

            if ($eraAdministrador && !$seraAdministrador && $this->dao->contarAdministradores() <= 1) {
                throw new ValidacaoException(
                    ['perfil' => 'A alteração deixaria o sistema sem administrador.'],
                    'A alteração deixaria o sistema sem administrador.',
                    409,
                    'OPERACAO_PROIBIDA'
                );
            }

            $utilizador->setNome(trim((string) ($dados['nome'] ?? $utilizador->getNome())));
            $utilizador->setApelido(trim((string) ($dados['apelido'] ?? $utilizador->getApelido())));
            $utilizador->setUsername(trim((string) ($dados['username'] ?? $utilizador->getUsername())));
            $utilizador->setGenero(trim((string) ($dados['genero'] ?? $utilizador->getGenero())));
            $utilizador->setEmail(trim((string) ($dados['email'] ?? $utilizador->getEmail())));
            $utilizador->setContacto(trim((string) ($dados['contacto'] ?? $utilizador->getContacto())));
            $utilizador->setPerfil($perfil);

            if (!$this->dao->atualizarCompleto($utilizador)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível atualizar o utilizador.'],
                    'Não foi possível atualizar o utilizador.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $atualizado = $this->obter($codigo);

            if ($atual !== null && (int) $atual->getCodigo() === $codigo) {
                $atualizado->setPassword(null);
                Sessao::iniciarSessao($atualizado);
            }

            $this->logs->registar('Atualizou o utilizador: ' . $atualizado->getUsername());

            return $atualizado;
        }

        public function remover(int $codigo): void {
            $utilizador = $this->obter($codigo);
            $atual = AutorizacaoService::utilizador();

            if ($atual !== null && (int) $atual->getCodigo() === $codigo) {
                throw new ValidacaoException(
                    ['_geral' => 'Não pode remover a sua própria conta.'],
                    'Não pode remover a sua própria conta.',
                    409,
                    'OPERACAO_PROIBIDA'
                );
            }

            if ($this->eAdministrador($utilizador) && $this->dao->contarAdministradores() <= 1) {
                throw new ValidacaoException(
                    ['_geral' => 'A remoção deixaria o sistema sem administrador.'],
                    'A remoção deixaria o sistema sem administrador.',
                    409,
                    'OPERACAO_PROIBIDA'
                );
            }

            if (!$this->dao->remover($codigo)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível remover o utilizador.'],
                    'Não foi possível remover o utilizador.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar('Removeu o utilizador: ' . $utilizador->getUsername());
        }

        public function resetarSenha(int $codigo, string $novaSenha): void {
            $utilizador = $this->obter($codigo);
            $erros = $this->validarSenha($novaSenha);

            if ($erros !== []) {
                throw new ValidacaoException($erros, 'Corrija os campos indicados.');
            }

            $hash = PasswordHasher::hashPassword($novaSenha);

            if ($hash === null || !$this->dao->alterarSenha($codigo, $hash, true)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível redefinir a palavra-passe.'],
                    'Não foi possível redefinir a palavra-passe.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $this->logs->registar(
                'Redefiniu a palavra-passe do utilizador: ' . $utilizador->getUsername()
            );
        }

        public function serializar(Utilizador $utilizador): array {
            $perfil = $utilizador->getPerfil();

            return [
                'codigo' => (int) $utilizador->getCodigo(),
                'nome' => $utilizador->getNome(),
                'apelido' => $utilizador->getApelido(),
                'nomeCompleto' => $utilizador->getNomeCompleto(),
                'username' => $utilizador->getUsername(),
                'genero' => $utilizador->getGenero(),
                'email' => $utilizador->getEmail(),
                'contacto' => $utilizador->getContacto(),
                'primeiroAcesso' => (bool) $utilizador->isPrimeiroAcesso(),
                'perfil' => $perfil instanceof NivelAcesso ? [
                    'codigo' => (int) $perfil->getCodigoNivel(),
                    'nome' => $perfil->getNomeNivel(),
                    'descricao' => $perfil->getDescricao(),
                ] : null,
            ];
        }

        private function validarDados(array $dados, ?int $ignorar, bool $exigirSenha): void {
            $erros = [];
            $nome = trim((string) ($dados['nome'] ?? ''));
            $apelido = trim((string) ($dados['apelido'] ?? ''));
            $username = trim((string) ($dados['username'] ?? ''));
            $email = trim((string) ($dados['email'] ?? ''));
            $contacto = trim((string) ($dados['contacto'] ?? ''));
            $genero = trim((string) ($dados['genero'] ?? ''));
            $perfil = (int) ($dados['perfil'] ?? 0);

            if (mb_strlen($nome, 'UTF-8') < 2) {
                $erros['nome'] = 'O nome deve ter pelo menos 2 caracteres.';
            } elseif (mb_strlen($nome, 'UTF-8') > 50) {
                $erros['nome'] = 'O nome não pode exceder 50 caracteres.';
            }

            if (mb_strlen($apelido, 'UTF-8') > 50) {
                $erros['apelido'] = 'O apelido não pode exceder 50 caracteres.';
            }

            if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
                $erros['username'] = 'Use 3 a 50 caracteres: letras, números, ponto, hífen ou underscore.';
            } elseif ($this->dao->existeUsername($username, $ignorar)) {
                $erros['username'] = 'Já existe um utilizador com este nome de utilizador.';
            }

            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $erros['email'] = 'Indique um email válido.';
            } elseif (mb_strlen($email, 'UTF-8') > 100) {
                $erros['email'] = 'O email não pode exceder 100 caracteres.';
            } elseif ($this->dao->existeEmail($email, $ignorar)) {
                $erros['email'] = 'Já existe um utilizador com este email.';
            }

            if (mb_strlen($contacto, 'UTF-8') > 20) {
                $erros['contacto'] = 'O contacto não pode exceder 20 caracteres.';
            }

            if (mb_strlen($genero, 'UTF-8') > 20) {
                $erros['genero'] = 'O género não pode exceder 20 caracteres.';
            }

            if ($perfil <= 0) {
                $erros['perfil'] = 'Selecione um perfil.';
            }

            if ($exigirSenha || array_key_exists('password', $dados)) {
                $erros = array_merge($erros, $this->validarSenha((string) ($dados['password'] ?? '')));
            }

            if ($erros !== []) {
                throw new ValidacaoException($erros, 'Corrija os campos indicados.');
            }
        }

        /** @return array<string, string> */
        private function validarSenha(string $senha): array {
            if (mb_strlen($senha, 'UTF-8') < 8) {
                return ['password' => 'A palavra-passe deve ter pelo menos 8 caracteres.'];
            }

            if (!preg_match('/[A-Za-z]/', $senha) || !preg_match('/\d/', $senha)) {
                return ['password' => 'A palavra-passe deve conter letras e números.'];
            }

            return [];
        }

        private function eAdministrador(Utilizador $utilizador): bool {
            $perfil = $utilizador->getPerfil();

            if (!$perfil instanceof NivelAcesso) {
                return false;
            }

            return in_array(
                'perfis.gerir_permissoes',
                $this->permissoes->chavesPorNivel((int) $perfil->getCodigoNivel()),
                true
            );
        }
    }

?>
