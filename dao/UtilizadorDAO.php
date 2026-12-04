<?php

    require_once __DIR__ . '/../model/Utilizador.php';
    require_once __DIR__ . '/../model/NivelAcesso.php';
    require_once __DIR__ . '/Connection.php';

    class UtilizadorDAO {

        private $conn;

        public function __construct($conn = null) {
            $this->conn = $conn ?? Connection::connectionDB();
        }

        public function inserir($utilizador) {
            $sql = "INSERT INTO Utilizador (Nome, Apelido, UserName, Genero, Perfil, Email, Contacto, Senha, Primeiro_Acesso, foto, foto_tipo) " . "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->conn->prepare($sql);

            $nome = $utilizador->getNome();
            $apelido = $utilizador->getApelido();
            $username = $utilizador->getUsername();
            $genero = $utilizador->getGenero();
            $perfil = $utilizador->getPerfil() !== null
                ? $utilizador->getPerfil()->getCodigoNivel()
                : null;
            $email = $utilizador->getEmail();
            $contacto = $utilizador->getContacto();
            $password = $utilizador->getPassword();
            $primeiroAcesso = $utilizador->isPrimeiroAcesso() ? 1 : 0;
            $foto = $utilizador->getFoto();
            $fotoTipo = $utilizador->getFotoTipo();
            $parametroFoto = null;

            $stmt->bind_param(
                'ssssisssibs',
                $nome,
                $apelido,
                $username,
                $genero,
                $perfil,
                $email,
                $contacto,
                $password,
                $primeiroAcesso,
                $parametroFoto,
                $fotoTipo
            );

            if ($foto !== null && $foto !== '') {
                $stmt->send_long_data(9, $foto);
            }

            try {
                $stmt->execute();
                return true;
            } catch (mysqli_sql_exception $e) {
                return false;
            }
        }

        public function atualizar($utilizador) {
            $codigoUtilizador = $utilizador->getCodigo();

            $foto = $utilizador->getFoto();
            $fotoTipo = $utilizador->getFotoTipo();
            $temNovaFoto = ($foto !== null && $foto !== '');

            if ($temNovaFoto) {
                $sql = "UPDATE Utilizador SET foto = ?, foto_tipo = ?, Perfil = ?, Email = ?, Contacto = ? WHERE Codigo_User = ?";
            } else {
                $sql = "UPDATE Utilizador SET Perfil = ?, Email = ?, Contacto = ? WHERE Codigo_User = ?";
            }

            $stmt = $this->conn->prepare($sql);

            $perfil = $utilizador->getPerfil() !== null
                ? $utilizador->getPerfil()->getCodigoNivel()
                : null;
            $email = $utilizador->getEmail();
            $contacto = $utilizador->getContacto();

            if ($temNovaFoto) {
                $parametroFoto = null;
                $stmt->bind_param('bsissi', $parametroFoto, $fotoTipo, $perfil, $email, $contacto, $codigoUtilizador);

                $stmt->send_long_data(0, $foto);
            } else {
                $stmt->bind_param('issi', $perfil, $email, $contacto, $codigoUtilizador);
            }

            try {
                $stmt->execute();
                return true;
            } catch (mysqli_sql_exception $e) {
                return false;
            }
        }

        public function buscarFoto($codigoUtilizador) {
            $sql = "SELECT foto, foto_tipo FROM Utilizador WHERE Codigo_User = ?";
            $stmt = $this->conn->prepare($sql);

            $stmt->bind_param('i', $codigoUtilizador);

            try {
                $stmt->execute();

                $resultSet = $stmt->get_result()->fetch_assoc();

                if (!$resultSet || $resultSet['foto'] === null || $resultSet['foto'] === '') {
                    return null;
                }

                $tipo = $resultSet['foto_tipo'];
                if ($tipo === null || $tipo === '') {
                    $info = @getimagesizefromstring($resultSet['foto']);
                    $tipo = $info ? $info['mime'] : 'application/octet-stream';
                }

                return ['dados' => $resultSet['foto'], 'tipo' => $tipo];
            } catch (mysqli_sql_exception $e) {
                return [];
            }
        }

        public function listarTodos() {
            $utilizadores = [];

            $sql = "SELECT u.Codigo_User, u.Nome, u.Apelido, u.UserName, u.Genero,
                           u.Email, u.Contacto, u.Primeiro_Acesso,
                           n.CodigoNivel, n.NomeNivel, n.Descricao, n.Sistema
                    FROM Utilizador u
                    LEFT JOIN NivelAcesso n ON n.CodigoNivel = u.Perfil
                    ORDER BY u.Nome, u.Apelido";

            $query = $this->conn->query($sql);

            while ($resultSet = $query->fetch_assoc()) {
                $utilizadores[] = $this->hidratar($resultSet);
            }

            return $utilizadores;
        }

        public function buscarPorId($codigoUtilizador) {
            $sql = "SELECT u.Codigo_User, u.Nome, u.Apelido, u.UserName, u.Genero,
                           u.Email, u.Contacto, u.Primeiro_Acesso,
                           n.CodigoNivel, n.NomeNivel, n.Descricao, n.Sistema
                    FROM Utilizador u
                    LEFT JOIN NivelAcesso n ON n.CodigoNivel = u.Perfil
                    WHERE u.Codigo_User = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigoUtilizador);

            try {
                $stmt->execute();
                $resultSet = $stmt->get_result()->fetch_assoc();

                return $resultSet ? $this->hidratar($resultSet) : null;
            } catch (mysqli_sql_exception $e) {
                return null;
            }
        }

        public function remover($codigoUtilizador) {
            if ($this->buscarPorId($codigoUtilizador) === null) {
                return false;
            }

            $sql = "DELETE FROM Utilizador WHERE Codigo_User = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigoUtilizador);

            try {
                $stmt->execute();
                return true;
            } catch (mysqli_sql_exception $e) {
                return false;
            }
        }

        public function resetarSenha($codigoUtilizador, $novaPassword) {
            $sql = "UPDATE Utilizador SET Senha = ?, Primeiro_Acesso = 1 WHERE Codigo_User = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('si', $novaPassword, $codigoUtilizador);

            try {
                $stmt->execute();
                return $stmt->affected_rows > 0;
            } catch (mysqli_sql_exception $e) {
                return false;
            }
        }

        public function atualizarCompleto(Utilizador $utilizador): bool {
            $sql = "UPDATE Utilizador
                    SET Nome = ?, Apelido = ?, UserName = ?, Genero = ?,
                        Perfil = ?, Email = ?, Contacto = ?
                    WHERE Codigo_User = ?";

            $stmt = $this->conn->prepare($sql);

            $nome = $utilizador->getNome();
            $apelido = $utilizador->getApelido();
            $username = $utilizador->getUsername();
            $genero = $utilizador->getGenero();
            $perfil = $utilizador->getPerfil() !== null
                ? $utilizador->getPerfil()->getCodigoNivel()
                : null;
            $email = $utilizador->getEmail();
            $contacto = $utilizador->getContacto();
            $codigo = $utilizador->getCodigo();

            $stmt->bind_param(
                'ssssissi',
                $nome,
                $apelido,
                $username,
                $genero,
                $perfil,
                $email,
                $contacto,
                $codigo
            );

            try {
                return $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                error_log('[UtilizadorDAO::atualizarCompleto] ' . $e->getMessage());
                return false;
            }
        }

        public function atualizarConta(Utilizador $utilizador): bool {
            $sql = "UPDATE Utilizador
                    SET Nome = ?, Apelido = ?, Genero = ?, Email = ?, Contacto = ?
                    WHERE Codigo_User = ?";

            $stmt = $this->conn->prepare($sql);

            $nome = $utilizador->getNome();
            $apelido = $utilizador->getApelido();
            $genero = $utilizador->getGenero();
            $email = $utilizador->getEmail();
            $contacto = $utilizador->getContacto();
            $codigo = $utilizador->getCodigo();

            $stmt->bind_param('sssssi', $nome, $apelido, $genero, $email, $contacto, $codigo);

            try {
                return $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                error_log('[UtilizadorDAO::atualizarConta] ' . $e->getMessage());
                return false;
            }
        }

        public function alterarSenha(int $codigo, string $senha, bool $primeiroAcesso = false): bool {
            $sql = "UPDATE Utilizador SET Senha = ?, Primeiro_Acesso = ? WHERE Codigo_User = ?";
            $stmt = $this->conn->prepare($sql);

            $primeiro = $primeiroAcesso ? 1 : 0;
            $stmt->bind_param('sii', $senha, $primeiro, $codigo);

            try {
                return $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                error_log('[UtilizadorDAO::alterarSenha] ' . $e->getMessage());
                return false;
            }
        }

        public function existeUsername(string $username, ?int $ignorar = null): bool {
            $sql = "SELECT COUNT(*) AS total FROM Utilizador WHERE LOWER(UserName) = LOWER(?)";

            if ($ignorar !== null) {
                $sql .= " AND Codigo_User <> ?";
            }

            $stmt = $this->conn->prepare($sql);

            if ($ignorar !== null) {
                $stmt->bind_param('si', $username, $ignorar);
            } else {
                $stmt->bind_param('s', $username);
            }

            $stmt->execute();

            return (int) $stmt->get_result()->fetch_assoc()['total'] > 0;
        }

        public function existeEmail(string $email, ?int $ignorar = null): bool {
            if ($email === '') {
                return false;
            }

            $sql = "SELECT COUNT(*) AS total FROM Utilizador WHERE LOWER(Email) = LOWER(?)";

            if ($ignorar !== null) {
                $sql .= " AND Codigo_User <> ?";
            }

            $stmt = $this->conn->prepare($sql);

            if ($ignorar !== null) {
                $stmt->bind_param('si', $email, $ignorar);
            } else {
                $stmt->bind_param('s', $email);
            }

            $stmt->execute();

            return (int) $stmt->get_result()->fetch_assoc()['total'] > 0;
        }

        public function contarAdministradores(): int {
            $sql = "SELECT COUNT(*) AS total
                    FROM Utilizador u
                    INNER JOIN NivelPermissao np ON np.CodigoNivel = u.Perfil
                    INNER JOIN Permissao p ON p.CodigoPermissao = np.CodigoPermissao
                    WHERE p.ChavePermissao = 'perfis.gerir_permissoes'";

            return (int) $this->conn->query($sql)->fetch_assoc()['total'];
        }

        public function buscarPorUsername(string $username): ?Utilizador {
            $sql = "SELECT u.Codigo_User, u.Nome, u.Apelido, u.UserName, u.Genero,
                           u.Email, u.Contacto, u.Primeiro_Acesso,
                           n.CodigoNivel, n.NomeNivel, n.Descricao, n.Sistema
                    FROM Utilizador u
                    LEFT JOIN NivelAcesso n ON n.CodigoNivel = u.Perfil
                    WHERE u.UserName = ?
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('s', $username);

            try {
                $stmt->execute();
                $linha = $stmt->get_result()->fetch_assoc();

                return $linha ? $this->hidratar($linha) : null;
            } catch (mysqli_sql_exception $e) {
                return null;
            }
        }

        public function buscarComSenha(int $codigo): ?Utilizador {
            $sql = "SELECT u.Codigo_User, u.Nome, u.Apelido, u.UserName, u.Genero,
                           u.Email, u.Contacto, u.Senha, u.Primeiro_Acesso,
                           n.CodigoNivel, n.NomeNivel, n.Descricao, n.Sistema
                    FROM Utilizador u
                    LEFT JOIN NivelAcesso n ON n.CodigoNivel = u.Perfil
                    WHERE u.Codigo_User = ?
                    LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);

            try {
                $stmt->execute();
                $resultSet = $stmt->get_result()->fetch_assoc();

                if (!$resultSet) {
                    return null;
                }

                $utilizador = $this->hidratar($resultSet);
                $utilizador->setPassword($resultSet['Senha']);

                return $utilizador;
            } catch (mysqli_sql_exception $e) {
                return null;
            }
        }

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
                $resultSet = $stmt->get_result()->fetch_assoc();

                if (!$resultSet) {
                    return null;
                }

                $utilizador = $this->hidratar($resultSet);
                $utilizador->setPassword($resultSet['Senha']);

                return $utilizador;
            } catch (mysqli_sql_exception $e) {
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
                codigo: $linha['Codigo_User'],
                nome: $linha['Nome'],
                apelido: $linha['Apelido'],
                username: $linha['UserName'],
                genero: $linha['Genero'],
                perfil: $perfil,
                email: $linha['Email'],
                contacto: $linha['Contacto'],
                primeiroAcesso: $linha['Primeiro_Acesso'] ?? null
            );
        }
    }

?>
