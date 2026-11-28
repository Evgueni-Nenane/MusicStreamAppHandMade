<?php

    require_once __DIR__ . '/../model/Utilizador.php';
    require_once __DIR__ . '/../model/NivelAcesso.php';
    require_once __DIR__ . '/Connection.php';

    class UtilizadorDAO {

        private $conn;

        public function __construct($conn = null) {
            $this->conn = $conn ?? Connection::connectionDB();
        }

        /**
         * 11 colunas, 11 placeholders, 11 tipos.
         * O índice 9 é a foto (LONGBLOB) e recebe send_long_data().
         */
        public function inserir($utilizador): bool {
            $sql = "INSERT INTO Utilizador
                        (Nome, Apelido, UserName, Genero, Perfil, Email,
                         Contacto, Senha, Primeiro_Acesso, foto, foto_tipo)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->conn->prepare($sql);

            $nome           = $utilizador->getNome();
            $apelido        = $utilizador->getApelido();
            $username       = $utilizador->getUsername();
            $genero         = $utilizador->getGenero();
            $perfil         = $utilizador->getPerfil() !== null
                                ? $utilizador->getPerfil()->getCodigoNivel()
                                : null;
            $email          = $utilizador->getEmail();
            $contacto       = $utilizador->getContacto();
            $senha          = $utilizador->getPassword();
            $primeiroAcesso = $utilizador->isPrimeiroAcesso() ? 1 : 0;
            $foto           = $utilizador->getFoto();
            $fotoTipo       = $utilizador->getFotoTipo();
            $parametroFoto  = null;

            $stmt->bind_param(
                'ssssisssibs',
                $nome,
                $apelido,
                $username,
                $genero,
                $perfil,
                $email,
                $contacto,
                $senha,
                $primeiroAcesso,
                $parametroFoto,
                $fotoTipo
            );

            if ($foto !== null && $foto !== '') {
                $stmt->send_long_data(9, $foto);
            }

            try {
                return $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                error_log('[UtilizadorDAO::inserir] ' . $e->getMessage());
                return false;
            }
        }

        public function atualizar($utilizador): bool {
            $codigo      = $utilizador->getCodigo();
            $foto        = $utilizador->getFoto();
            $fotoTipo    = $utilizador->getFotoTipo();
            $temNovaFoto = ($foto !== null && $foto !== '');
            $perfil      = $utilizador->getPerfil() !== null
                                ? $utilizador->getPerfil()->getCodigoNivel()
                                : null;
            $email       = $utilizador->getEmail();
            $contacto    = $utilizador->getContacto();

            if ($temNovaFoto) {
                $sql = "UPDATE Utilizador
                        SET foto = ?, foto_tipo = ?, Perfil = ?, Email = ?, Contacto = ?
                        WHERE Codigo_User = ?";
                $stmt = $this->conn->prepare($sql);

                $parametroFoto = null;
                $stmt->bind_param('bsissi', $parametroFoto, $fotoTipo, $perfil, $email, $contacto, $codigo);
                $stmt->send_long_data(0, $foto);
            } else {
                $sql = "UPDATE Utilizador
                        SET Perfil = ?, Email = ?, Contacto = ?
                        WHERE Codigo_User = ?";
                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param('issi', $perfil, $email, $contacto, $codigo);
            }

            try {
                return $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                error_log('[UtilizadorDAO::atualizar] ' . $e->getMessage());
                return false;
            }
        }

        public function buscarFoto($codigoUtilizador): ?array {
            $sql = "SELECT foto, foto_tipo FROM Utilizador WHERE Codigo_User = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigoUtilizador);

            try {
                $stmt->execute();
                $linha = $stmt->get_result()->fetch_assoc();

                if (!$linha || $linha['foto'] === null || $linha['foto'] === '') {
                    return null;
                }

                $tipo = $linha['foto_tipo'];
                if ($tipo === null || $tipo === '') {
                    $info = @getimagesizefromstring($linha['foto']);
                    $tipo = $info ? $info['mime'] : 'application/octet-stream';
                }

                return ['dados' => $linha['foto'], 'tipo' => $tipo];
            } catch (mysqli_sql_exception $e) {
                error_log('[UtilizadorDAO::buscarFoto] ' . $e->getMessage());
                return null;
            }
        }

        /** @return Utilizador[] */
        public function listarTodos(): array {
            $sql = "SELECT u.Codigo_User, u.Nome, u.Apelido, u.UserName, u.Genero,
                           u.Email, u.Contacto, u.Primeiro_Acesso,
                           n.CodigoNivel, n.NomeNivel, n.Descricao, n.Sistema
                    FROM Utilizador u
                    LEFT JOIN NivelAcesso n ON n.CodigoNivel = u.Perfil
                    ORDER BY u.Nome, u.Apelido";

            $resultado = $this->conn->query($sql);
            $utilizadores = [];

            while ($linha = $resultado->fetch_assoc()) {
                $utilizadores[] = $this->hidratar($linha);
            }

            return $utilizadores;
        }

        public function buscarPorId($codigoUtilizador): ?Utilizador {
            $sql = "SELECT u.Codigo_User, u.Nome, u.Apelido, u.UserName, u.Genero,
                           u.Email, u.Contacto, u.Primeiro_Acesso,
                           n.CodigoNivel, n.NomeNivel, n.Descricao, n.Sistema
                    FROM Utilizador u
                    LEFT JOIN NivelAcesso n ON n.CodigoNivel = u.Perfil
                    WHERE u.Codigo_User = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigoUtilizador);
            $stmt->execute();
            $linha = $stmt->get_result()->fetch_assoc();

            return $linha ? $this->hidratar($linha) : null;
        }

        public function remover($codigoUtilizador): bool {
            $sql = "DELETE FROM Utilizador WHERE Codigo_User = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigoUtilizador);

            try {
                $stmt->execute();
                return $stmt->affected_rows > 0;
            } catch (mysqli_sql_exception $e) {
                error_log('[UtilizadorDAO::remover] ' . $e->getMessage());
                return false;
            }
        }

        /**
         * Devolve true quando o UPDATE corre, mesmo que a senha nova
         * seja igual à antiga (affected_rows = 0 não é falha).
         */
        public function resetarSenha($codigoUtilizador, $novaPassword): bool {
            $sql = "UPDATE Utilizador
                    SET Senha = ?, Primeiro_Acesso = 1
                    WHERE Codigo_User = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('si', $novaPassword, $codigoUtilizador);

            try {
                return $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                error_log('[UtilizadorDAO::resetarSenha] ' . $e->getMessage());
                return false;
            }
        }

        public function buscarHashSenha($codigoUtilizador): ?string {
            $sql = "SELECT Senha FROM Utilizador WHERE Codigo_User = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigoUtilizador);

            try {
                $stmt->execute();
                $linha = $stmt->get_result()->fetch_assoc();

                return $linha ? $linha['Senha'] : null;
            } catch (mysqli_sql_exception $e) {
                error_log('[UtilizadorDAO::buscarHashSenha] ' . $e->getMessage());
                return null;
            }
        }

        public function definirSenha($codigoUtilizador, $novaPassword, $primeiroAcesso = 0): bool {
            $sql = "UPDATE Utilizador
                    SET Senha = ?, Primeiro_Acesso = ?
                    WHERE Codigo_User = ?";

            $primeiroAcesso = $primeiroAcesso ? 1 : 0;
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('sii', $novaPassword, $primeiroAcesso, $codigoUtilizador);

            try {
                return $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                error_log('[UtilizadorDAO::definirSenha] ' . $e->getMessage());
                return false;
            }
        }

        /**
         * Login: devolve Senha e Primeiro_Acesso, que faltavam no
         * SELECT original. Sem eles, password_verify() recebia null.
         */
        public function encontrarPorEmail($email): ?Utilizador {
            $sql = "SELECT u.Codigo_User, u.Nome, u.Apelido, u.UserName, u.Genero,
                           u.Email, u.Contacto, u.Senha, u.Primeiro_Acesso,
                           n.CodigoNivel, n.NomeNivel, n.Descricao, n.Sistema
                    FROM Utilizador u
                    LEFT JOIN NivelAcesso n ON n.CodigoNivel = u.Perfil
                    WHERE u.Email = ?
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('s', $email);

            try {
                $stmt->execute();
                $linha = $stmt->get_result()->fetch_assoc();

                if (!$linha) {
                    return null;
                }

                $utilizador = $this->hidratar($linha);
                $utilizador->setPassword($linha['Senha']);

                return $utilizador;
            } catch (mysqli_sql_exception $e) {
                error_log('[UtilizadorDAO::encontrarPorEmail] ' . $e->getMessage());
                return null;
            }
        }

        private function hidratar(array $linha): Utilizador {
            $perfil = null;

            if ($linha['CodigoNivel'] !== null) {
                $perfil = new NivelAcesso(
                    $linha['CodigoNivel'],
                    $linha['NomeNivel'],
                    $linha['Descricao'] ?? null,
                    $linha['Sistema'] ?? false
                );
            }

            return new Utilizador(
                codigo:         $linha['Codigo_User'],
                nome:           $linha['Nome'],
                apelido:        $linha['Apelido'],
                username:       $linha['UserName'],
                genero:         $linha['Genero'],
                perfil:         $perfil,
                email:          $linha['Email'],
                contacto:       $linha['Contacto'],
                primeiroAcesso: $linha['Primeiro_Acesso'] ?? null
            );
        }
    }

?>
