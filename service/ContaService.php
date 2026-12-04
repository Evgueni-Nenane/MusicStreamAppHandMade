<?php

    require_once __DIR__ . '/../dao/UtilizadorDAO.php';
    require_once __DIR__ . '/../configs/PasswordHasher.php';
    require_once __DIR__ . '/../configs/Sessao.php';
    require_once __DIR__ . '/../model/Utilizador.php';
    require_once __DIR__ . '/AutorizacaoService.php';
    require_once __DIR__ . '/UtilizadorService.php';
    require_once __DIR__ . '/ValidacaoException.php';
    require_once __DIR__ . '/LogsService.php';

    class ContaService {

        private UtilizadorDAO $dao;
        private UtilizadorService $utilizadores;
        private LogsService $logs;

        public function __construct() {
            $this->dao = new UtilizadorDAO();
            $this->utilizadores = new UtilizadorService();
            $this->logs = new LogsService();
        }

        public function obter(): Utilizador {
            $utilizador = AutorizacaoService::utilizador();

            if ($utilizador === null) {
                throw new ValidacaoException(
                    ['_geral' => 'É necessário iniciar sessão.'],
                    'É necessário iniciar sessão.',
                    401,
                    'NAO_AUTENTICADO'
                );
            }

            return $utilizador;
        }

        public function atualizar(array $dados): Utilizador {
            $utilizador = $this->obter();

            $dados = array_merge([
                'nome' => $utilizador->getNome(),
                'apelido' => $utilizador->getApelido(),
                'genero' => $utilizador->getGenero(),
                'email' => $utilizador->getEmail(),
                'contacto' => $utilizador->getContacto(),
            ], $dados);

            $erros = $this->validarDados($dados, (int) $utilizador->getCodigo());

            if ($erros !== []) {
                throw new ValidacaoException($erros, 'Corrija os campos indicados.');
            }

            $utilizador->setNome(trim((string) ($dados['nome'] ?? $utilizador->getNome())));
            $utilizador->setApelido(trim((string) ($dados['apelido'] ?? $utilizador->getApelido())));
            $utilizador->setGenero(trim((string) ($dados['genero'] ?? $utilizador->getGenero())));
            $utilizador->setEmail(trim((string) ($dados['email'] ?? $utilizador->getEmail())));
            $utilizador->setContacto(trim((string) ($dados['contacto'] ?? $utilizador->getContacto())));

            if (!$this->dao->atualizarConta($utilizador)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível atualizar a conta.'],
                    'Não foi possível atualizar a conta.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $atualizado = $this->dao->buscarPorId((int) $utilizador->getCodigo());

            if ($atualizado === null) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível reler a conta.'],
                    'Não foi possível reler a conta.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $atualizado->setPassword(null);
            Sessao::iniciarSessao($atualizado);
            $this->logs->registar('Atualizou a própria conta.');

            return $atualizado;
        }

        public function alterarSenha(string $atual, string $nova): void {
            $utilizador = $this->obter();
            $comSenha = $this->dao->buscarComSenha((int) $utilizador->getCodigo());

            if ($comSenha === null || $comSenha->getPassword() === null) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível validar a conta.'],
                    'Não foi possível validar a conta.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            if (!PasswordHasher::verifyPassword($atual, $comSenha->getPassword())) {
                throw new ValidacaoException(
                    ['atual' => 'A palavra-passe atual está incorreta.'],
                    'A palavra-passe atual está incorreta.',
                    422,
                    'CREDENCIAIS_INVALIDAS'
                );
            }

            $erros = $this->validarSenha($nova);

            if ($erros !== []) {
                throw new ValidacaoException($erros, 'Corrija os campos indicados.');
            }

            $hash = PasswordHasher::hashPassword($nova);

            if ($hash === null || !$this->dao->alterarSenha((int) $utilizador->getCodigo(), $hash, false)) {
                throw new ValidacaoException(
                    ['_geral' => 'Não foi possível alterar a palavra-passe.'],
                    'Não foi possível alterar a palavra-passe.',
                    500,
                    'ERRO_INTERNO'
                );
            }

            $atualizado = $this->dao->buscarPorId((int) $utilizador->getCodigo());

            if ($atualizado !== null) {
                $atualizado->setPassword(null);
                Sessao::iniciarSessao($atualizado);
            }

            $this->logs->registar('Alterou a própria palavra-passe.');
        }

        public function serializar(Utilizador $utilizador): array {
            return $this->utilizadores->serializar($utilizador);
        }

        /** @return array<string, string> */
        private function validarDados(array $dados, int $codigo): array {
            $erros = [];
            $nome = trim((string) ($dados['nome'] ?? ''));
            $apelido = trim((string) ($dados['apelido'] ?? ''));
            $email = trim((string) ($dados['email'] ?? ''));
            $contacto = trim((string) ($dados['contacto'] ?? ''));
            $genero = trim((string) ($dados['genero'] ?? ''));

            if (mb_strlen($nome, 'UTF-8') < 2) {
                $erros['nome'] = 'O nome deve ter pelo menos 2 caracteres.';
            } elseif (mb_strlen($nome, 'UTF-8') > 50) {
                $erros['nome'] = 'O nome não pode exceder 50 caracteres.';
            }

            if (mb_strlen($apelido, 'UTF-8') > 50) {
                $erros['apelido'] = 'O apelido não pode exceder 50 caracteres.';
            }

            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $erros['email'] = 'Indique um email válido.';
            } elseif (mb_strlen($email, 'UTF-8') > 100) {
                $erros['email'] = 'O email não pode exceder 100 caracteres.';
            } elseif ($this->dao->existeEmail($email, $codigo)) {
                $erros['email'] = 'Já existe outro utilizador com este email.';
            }

            if (mb_strlen($contacto, 'UTF-8') > 20) {
                $erros['contacto'] = 'O contacto não pode exceder 20 caracteres.';
            }

            if (mb_strlen($genero, 'UTF-8') > 20) {
                $erros['genero'] = 'O género não pode exceder 20 caracteres.';
            }

            return $erros;
        }

        /** @return array<string, string> */
        private function validarSenha(string $senha): array {
            if (mb_strlen($senha, 'UTF-8') < 8) {
                return ['nova' => 'A nova palavra-passe deve ter pelo menos 8 caracteres.'];
            }

            if (!preg_match('/[A-Za-z]/', $senha) || !preg_match('/\d/', $senha)) {
                return ['nova' => 'A nova palavra-passe deve conter letras e números.'];
            }

            return [];
        }
    }

?>
