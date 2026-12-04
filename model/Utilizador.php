<?php

    class Utilizador {

        private $codigo;
        private $foto;
        private $fotoTipo;
        private $nome;
        private $nomeCompleto;
        private $apelido;
        private $username;
        private $genero;
        private $perfil;
        private $email;
        private $contacto;
        private $password;
        private $primeiroAcesso;

        public function __construct($codigo = null, $nome = null, $apelido = null, $username = null, $genero = null, $perfil = null, $email = null, $contacto = null, $password = null, $primeiroAcesso = null, $foto = null, $fotoTipo = null) {
            $this->codigo = $codigo;
            $this->nome = $nome;
            $this->apelido = $apelido;
            $this->username = $username;
            $this->genero = $genero;
            $this->perfil = $perfil;
            $this->email = $email;
            $this->contacto = $contacto;
            $this->password = $password;
            $this->primeiroAcesso = $primeiroAcesso;
            $this->foto = $foto;
            $this->fotoTipo = $fotoTipo;

            if ($this->nome && $this->apelido) {
                $this->nomeCompleto = trim($this->nome . ' ' . $this->apelido);
            } else {
                $this->nomeCompleto = '';
            }
        }

        public function getCodigo() {
            return $this->codigo;
        }
        public function setCodigo($codigo) {
            return $this->codigo = $codigo;
        }

        public function getNome() {
            return $this->nome;
        }
        public function setNome($nome) {
            return $this->nome = $nome;
        }

        public function getApelido() {
            return $this->apelido;
        }
        public function setApelido($apelido) {
            return $this->apelido = $apelido;
        }

        public function getNomeCompleto() {
            return $this->nomeCompleto;
        }
        public function setNomeCompleto($nomeCompleto) {
            return $this->nomeCompleto = $nomeCompleto;
        }

        public function getUsername() {
            return $this->username;
        }
        public function setUsername($username) {
            return $this->username = $username;
        }

        public function getGenero() {
            return $this->genero;
        }
        public function setGenero($genero) {
            return $this->genero = $genero;
        }

        public function getPerfil() {
            return $this->perfil;
        }
        public function setPerfil($perfil) {
            return $this->perfil = $perfil;
        }

        public function getEmail() {
            return $this->email;
        }
        public function setEmail($email) {
            $this->email = $email;
            return $this->email;
        }
        
         public function getContacto() {
            return $this->contacto;
        }
        public function setContacto($contacto) {
            return $this->contacto = $contacto;
        }

        public function getPassword() {
            return $this->password;
        }
        public function setPassword($password) {
            return $this->password = $password;
        }

        public function isPrimeiroAcesso() {
            return $this->primeiroAcesso;
        }
        public function setPrimeiroAcesso($primeiroAcesso) {
            return $this->primeiroAcesso = $primeiroAcesso;
        }

        public function getFoto() {
            return $this->foto;
        }
        public function setFoto($foto) {
            return $this->foto = $foto;
        }

        public function getFotoTipo() {
            return $this->fotoTipo;
        }
        public function setFotoTipo($fotoTipo) {
            return $this->fotoTipo = $fotoTipo;
        }
    }
?>