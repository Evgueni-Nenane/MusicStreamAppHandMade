<?php
    require_once __DIR__ . '/Connection.php';

    class UtilizadorRepository {
        
        public function inserir($utilizador) {
            $conn = Connection::connectionDB();
            $sql = "INSERT INTO Utilizador (Nome, Apelido, UserName, Genero, Perfil, Email, Contacto, Senha, Primeiro_Acesso, foto, foto_tipo " . "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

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
    }
?>