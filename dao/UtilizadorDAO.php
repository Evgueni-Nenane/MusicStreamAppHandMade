<?php
    require_once __DIR__ . '/../model/Utilizador.php';
    require_once __DIR__ . '/Connection.php';

    class UtilizadorDAO {

        private $conn = Connection::connectionDB();

        public function inserir($utilizador) {
            $sql = "INSERT INTO Utilizador (Nome, Apelido, UserName, Genero, Perfil, Email, Contacto, Senha, Primeiro_Acesso, foto, foto_tipo) " . "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->conn->prepare($sql);

            $nome = $utilizador->getNome();
            $apelido = $utilizador->getApelido();
            $username = $utilizador->getUsername();
            $genero = $utilizador->getGenero();
            $perfil = $utilizador->getPerfil();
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

            $perfil = $utilizador->getPerfil()->getCodigoNivel();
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

            } catch(mysqli_sql_exception $e) {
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

            $sql = "SELECT Codigo_User, Nome, Apelido, UserName, Genero, Email, Contacto, NomeNivel, Utilizador.Perfil "
            . "FROM Utilizador "
            . "INNER JOIN NivelAcesso ON Utilizador.Perfil = NivelAcesso.CodigoNivel";

            $query = $this->conn->query($sql);
            
            while ($resultSet = $query->fetch_assoc()) {
                // TODO Role Management using RBAC
                $perfil = 'perfil';
                $utilizadores[] = new Utilizador(
                    codigo: $resultSet['Codigo_User'],
                    nome: $resultSet['Nome'],
                    apelido: $resultSet['Apelido'],
                    username: $resultSet['UserName'],
                    genero: $resultSet['Genero'],
                    perfil: $perfil,
                    email: $resultSet['Email'],
                    contacto: $resultSet['Contacto']
                );
            }

            return $utilizadores;
        }

        public function buscarPorId($codigoUtilizador) {
            $sql = "SELECT Codigo_User, Nome, Apelido, UserName, Genero, Email, Contacto, NomeNivel, CodigoNivel "
            . "FROM Utilizador "
            . "INNER JOIN NivelAcesso ON Utilizador.Perfil = NivelAcesso.CodigoNivel "
            . "WHERE Codigo_User = ?";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigoUtilizador);
            
            try {
                $stmt->execute();
                $resultSet = $stmt->get_result()->fetch_assoc();

                if (!$resultSet) {
                    return null;
                }

                $perfil = 'Perfil';
                $utilizador = new Utilizador(
                    codigo: $resultSet['Codigo_User'],
                    nome: $resultSet['Nome'],
                    apelido: $resultSet['Apelido'],
                    username: $resultSet['UserName'],
                    genero: $resultSet['Genero'],
                    perfil: $perfil,
                    email: $resultSet['Email'],
                    contacto: $resultSet['Contacto']
                );
                return $utilizador;
            } catch (mysqli_sql_exception $e) {
                // TODO Structured Logs For IT Suport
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
                // TODO Structured Logs For IT Suport
                return false;
            }
        }

        public function resetarSenha($codigoUtilizador, $novaPassword) {
            $sql = "UPDATE Utilizador SET Senha = ?, Primeiro_Acesso = 1 WHERE Codigo_User = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('si',$novaPassword, $codigoUtilizador);

            try {
                $stmt->execute();
                return $stmt->affected_rows > 0;
            } catch (mysqli_sql_exception $e) {
                // TODO Structured Logs For IT Suport
                return false;
            }
        }

        public function encontrarPorEmail($email): ?Utilizador {
            $sql = "SELECT Codigo_User, Nome, Apelido, UserName, Genero, Email, Contacto, NomeNivel, CodigoNivel "
            . "FROM Utilizador "
            . "INNER JOIN NivelAcesso ON Utilizador.Perfil = NivelAcesso.CodigoNivel "
            . "WHERE Email = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('s', $email);

            try {
                $stmt->execute();
                $resultSet = $stmt->get_result()->fetch_assoc();

                $perfil = 'Perfil';
                $utilizador = new Utilizador(
                    codigo: $resultSet['Codigo_User'],
                    nome: $resultSet['Nome'],
                    apelido: $resultSet['Apelido'],
                    username: $resultSet['UserName'],
                    genero: $resultSet['Genero'],
                    perfil: $perfil,
                    email: $resultSet['Email'],
                    contacto: $resultSet['Contacto']
                );

                return $utilizador;
            } catch (mysqli_sql_exception $e) {
                // TODO Better logs management;

                return;
            }
        }
    }
?>