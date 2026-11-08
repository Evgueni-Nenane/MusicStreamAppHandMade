DROP DATABASE IF EXISTS discocompacto;
CREATE DATABASE discocompacto
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE discocompacto;

CREATE TABLE Cantor (
    Codigo_Cantor INT NOT NULL AUTO_INCREMENT,
    Nome_Cantor VARCHAR(50) NOT NULL,
    Apelido_Cantor VARCHAR(50) DEFAULT NULL,
    Contacto_Cantor VARCHAR(20) DEFAULT NULL,
    Email_Cantor VARCHAR(100) DEFAULT NULL,
    PRIMARY KEY (Codigo_Cantor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Compositor (
    Codigo_Compositor INT NOT NULL AUTO_INCREMENT,
    Nome_Compositor VARCHAR(50) NOT NULL,
    Apelido_Compositor VARCHAR(50) DEFAULT NULL,
    Contacto_Compositor VARCHAR(20) DEFAULT NULL,
    Email_Compositor VARCHAR(100) DEFAULT NULL,
    PRIMARY KEY (Codigo_Compositor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Editora (
    Codigo_Editora INT NOT NULL AUTO_INCREMENT,
    Nome_Editora VARCHAR(100) NOT NULL,
    Email_Editora VARCHAR(100) DEFAULT NULL,
    Contacto_Editora VARCHAR(20) DEFAULT NULL,
    Endereco VARCHAR(150) DEFAULT NULL,
    PRIMARY KEY (Codigo_Editora)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Genero (
    Codigo_Genero INT NOT NULL AUTO_INCREMENT,
    Nome_Genero VARCHAR(50) NOT NULL,
    PRIMARY KEY (Codigo_Genero),
    UNIQUE KEY (Nome_Genero)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Gravadora (
    Codigo_Gravadora INT NOT NULL AUTO_INCREMENT,
    Nome_Gravadora VARCHAR(100) NOT NULL,
    Email_Gravadora VARCHAR(100) DEFAULT NULL,
    Endereco_Gravadora VARCHAR(150) DEFAULT NULL,
    Contacto_Gravadora VARCHAR(20) DEFAULT NULL,
    PRIMARY KEY (Codigo_Gravadora),
    UNIQUE KEY (Nome_Gravadora)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Instrumento (
    Codigo INT NOT NULL AUTO_INCREMENT,
    NomeInstrumento VARCHAR(50) NOT NULL,
    PRIMARY KEY (Codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Logs (
    Codigo INT NOT NULL AUTO_INCREMENT,
    Nome VARCHAR(50) DEFAULT NULL,
    Apelido VARCHAR(50) DEFAULT NULL,
    Perfil VARCHAR(50) DEFAULT NULL,
    Email VARCHAR(100) DEFAULT NULL,
    Accao VARCHAR(255) DEFAULT NULL,
    Hora DATETIME DEFAULT NULL,
    PRIMARY KEY (Codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Musico (
    Codigo_Musico INT NOT NULL AUTO_INCREMENT,
    Nome_Art_Musico VARCHAR(50) DEFAULT NULL,
    Nome_Musico VARCHAR(50) NOT NULL,
    Apelido_Musico VARCHAR(50) DEFAULT NULL,
    Contacto_Musico VARCHAR(20) DEFAULT NULL,
    Email_Musico VARCHAR(100) DEFAULT NULL,
    PRIMARY KEY (Codigo_Musico)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE NivelAcesso (
    CodigoNivel INT NOT NULL AUTO_INCREMENT,
    NomeNivel VARCHAR(50) NOT NULL,
    PRIMARY KEY (CodigoNivel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Permissao (
    CodigoPermissao INT NOT NULL AUTO_INCREMENT,
    ChavePermissao VARCHAR(100) NOT NULL,
    PRIMARY KEY (CodigoPermissao),
    UNIQUE KEY (ChavePermissao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Produtor (
    Codigo_Prod INT NOT NULL AUTO_INCREMENT,
    Nome_Prod VARCHAR(50) NOT NULL,
    Apelido_Produtor VARCHAR(50) DEFAULT NULL,
    Nome_Art_Prod VARCHAR(50) DEFAULT NULL,
    Contacto_Prod VARCHAR(20) DEFAULT NULL,
    Email_Prod VARCHAR(100) DEFAULT NULL,
    PRIMARY KEY (Codigo_Prod)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Disco_Compacto (
    Codigo_Disco INT NOT NULL AUTO_INCREMENT,
    Titulo VARCHAR(150) NOT NULL,
    Genero VARCHAR(50) DEFAULT NULL,
    Preco DECIMAL(10,2) DEFAULT NULL,
    Ano_Edicao INT DEFAULT NULL,
    PRIMARY KEY (Codigo_Disco)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE NivelPermissao (
    CodigoNivel INT NOT NULL,
    CodigoPermissao INT NOT NULL,
    PRIMARY KEY (CodigoNivel, CodigoPermissao),
    CONSTRAINT fk_nivelpermissao_nivel
        FOREIGN KEY (CodigoNivel) REFERENCES NivelAcesso (CodigoNivel)
        ON DELETE CASCADE,
    CONSTRAINT fk_nivelpermissao_permissao
        FOREIGN KEY (CodigoPermissao) REFERENCES Permissao (CodigoPermissao)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Utilizador (
    Codigo_User INT NOT NULL AUTO_INCREMENT,
    Nome VARCHAR(50) NOT NULL,
    Apelido VARCHAR(50) DEFAULT NULL,
    UserName VARCHAR(50) NOT NULL,
    Genero VARCHAR(20) DEFAULT NULL,
    Perfil INT DEFAULT NULL,
    Email VARCHAR(100) DEFAULT NULL,
    Contacto VARCHAR(20) DEFAULT NULL,
    Senha VARCHAR(255) DEFAULT NULL,
    Primeiro_Acesso BOOLEAN DEFAULT TRUE,
    foto LONGBLOB DEFAULT NULL,
    foto_tipo VARCHAR(50) DEFAULT NULL,
    PRIMARY KEY (Codigo_User),
    UNIQUE KEY (UserName),
    KEY (Perfil),
    CONSTRAINT fk_utilizador_nivelacesso
        FOREIGN KEY (Perfil) REFERENCES NivelAcesso (CodigoNivel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Edicao (
    Codigo_Disco INT NOT NULL,
    Data_Edicao DATE DEFAULT NULL,
    Codigo_Editora INT DEFAULT NULL,
    PRIMARY KEY (Codigo_Disco),
    KEY (Codigo_Editora),
    CONSTRAINT fk_edicao_disco
        FOREIGN KEY (Codigo_Disco) REFERENCES Disco_Compacto (Codigo_Disco)
        ON DELETE CASCADE,
    CONSTRAINT fk_edicao_editora
        FOREIGN KEY (Codigo_Editora) REFERENCES Editora (Codigo_Editora)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Faixa (
    idFaixa INT NOT NULL AUTO_INCREMENT,
    Nome_Faixa VARCHAR(150) NOT NULL,
    Artista_Principal VARCHAR(100) DEFAULT NULL,
    Duracao TIME DEFAULT NULL,
    Numero_Faixa INT DEFAULT NULL,
    idDisco INT DEFAULT NULL,
    PRIMARY KEY (idFaixa),
    KEY (idDisco),
    CONSTRAINT fk_faixa_disco
        FOREIGN KEY (idDisco) REFERENCES Disco_Compacto (Codigo_Disco)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Cantor_DC (
    Codigo_Cantor INT NOT NULL,
    Codigo_DC INT NOT NULL,
    PRIMARY KEY (Codigo_Cantor, Codigo_DC),
    KEY (Codigo_DC),
    CONSTRAINT fk_cantordc_cantor
        FOREIGN KEY (Codigo_Cantor) REFERENCES Cantor (Codigo_Cantor)
        ON DELETE CASCADE,
    CONSTRAINT fk_cantordc_disco
        FOREIGN KEY (Codigo_DC) REFERENCES Disco_Compacto (Codigo_Disco)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Compositor_DC (
    Codigo_Compositor INT NOT NULL,
    Codigo_DC INT NOT NULL,
    PRIMARY KEY (Codigo_Compositor, Codigo_DC),
    KEY (Codigo_DC),
    CONSTRAINT fk_compositordc_compositor
        FOREIGN KEY (Codigo_Compositor) REFERENCES Compositor (Codigo_Compositor)
        ON DELETE CASCADE,
    CONSTRAINT fk_compositordc_disco
        FOREIGN KEY (Codigo_DC) REFERENCES Disco_Compacto (Codigo_Disco)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Disco_Genero (
    Codigo_DC INT NOT NULL,
    Codigo_Genero INT NOT NULL,
    PRIMARY KEY (Codigo_DC, Codigo_Genero),
    KEY (Codigo_Genero),
    CONSTRAINT fk_discogenero_disco
        FOREIGN KEY (Codigo_DC) REFERENCES Disco_Compacto (Codigo_Disco)
        ON DELETE CASCADE,
    CONSTRAINT fk_discogenero_genero
        FOREIGN KEY (Codigo_Genero) REFERENCES Genero (Codigo_Genero)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Faixa_Cantor (
    Codigo_Faixa INT NOT NULL,
    Codigo_Cantor INT NOT NULL,
    PRIMARY KEY (Codigo_Faixa, Codigo_Cantor),
    KEY (Codigo_Cantor),
    CONSTRAINT fk_faixacantor_faixa
        FOREIGN KEY (Codigo_Faixa) REFERENCES Faixa (idFaixa)
        ON DELETE CASCADE,
    CONSTRAINT fk_faixacantor_cantor
        FOREIGN KEY (Codigo_Cantor) REFERENCES Cantor (Codigo_Cantor)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Faixa_Compositor (
    Codigo_Faixa INT NOT NULL,
    Codigo_Compositor INT NOT NULL,
    PRIMARY KEY (Codigo_Faixa, Codigo_Compositor),
    KEY (Codigo_Compositor),
    CONSTRAINT fk_faixacompositor_faixa
        FOREIGN KEY (Codigo_Faixa) REFERENCES Faixa (idFaixa)
        ON DELETE CASCADE,
    CONSTRAINT fk_faixacompositor_compositor
        FOREIGN KEY (Codigo_Compositor) REFERENCES Compositor (Codigo_Compositor)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Faixa_Musico (
    Codigo_Faixa INT NOT NULL,
    Codigo_Musico INT NOT NULL,
    PRIMARY KEY (Codigo_Faixa, Codigo_Musico),
    KEY (Codigo_Musico),
    CONSTRAINT fk_faixamusico_faixa
        FOREIGN KEY (Codigo_Faixa) REFERENCES Faixa (idFaixa)
        ON DELETE CASCADE,
    CONSTRAINT fk_faixamusico_musico
        FOREIGN KEY (Codigo_Musico) REFERENCES Musico (Codigo_Musico)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Faixa_Produtor (
    Codigo_Faixa INT NOT NULL,
    Codigo_Produtor INT NOT NULL,
    PRIMARY KEY (Codigo_Faixa, Codigo_Produtor),
    KEY (Codigo_Produtor),
    CONSTRAINT fk_faixaprodutor_faixa
        FOREIGN KEY (Codigo_Faixa) REFERENCES Faixa (idFaixa)
        ON DELETE CASCADE,
    CONSTRAINT fk_faixaprodutor_produtor
        FOREIGN KEY (Codigo_Produtor) REFERENCES Produtor (Codigo_Prod)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE GravadoraDisco (
    Codigo_Disco INT NOT NULL,
    Codigo_Gravadora INT NOT NULL,
    PRIMARY KEY (Codigo_Disco, Codigo_Gravadora),
    KEY (Codigo_Gravadora),
    CONSTRAINT fk_gravadoradisco_disco
        FOREIGN KEY (Codigo_Disco) REFERENCES Disco_Compacto (Codigo_Disco)
        ON DELETE CASCADE,
    CONSTRAINT fk_gravadoradisco_gravadora
        FOREIGN KEY (Codigo_Gravadora) REFERENCES Gravadora (Codigo_Gravadora)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Musico_DC (
    Codigo_Musico INT NOT NULL,
    Codigo_DC INT NOT NULL,
    PRIMARY KEY (Codigo_Musico, Codigo_DC),
    KEY (Codigo_DC),
    CONSTRAINT fk_musicodc_musico
        FOREIGN KEY (Codigo_Musico) REFERENCES Musico (Codigo_Musico)
        ON DELETE CASCADE,
    CONSTRAINT fk_musicodc_disco
        FOREIGN KEY (Codigo_DC) REFERENCES Disco_Compacto (Codigo_Disco)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Musico_Instrumento (
    Codigo_Musico INT NOT NULL,
    Codigo_Instr INT NOT NULL,
    PRIMARY KEY (Codigo_Musico, Codigo_Instr),
    KEY (Codigo_Instr),
    CONSTRAINT fk_musicoinstrumento_musico
        FOREIGN KEY (Codigo_Musico) REFERENCES Musico (Codigo_Musico)
        ON DELETE CASCADE,
    CONSTRAINT fk_musicoinstrumento_instrumento
        FOREIGN KEY (Codigo_Instr) REFERENCES Instrumento (Codigo)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE ProDC (
    Codigo_Disco INT NOT NULL,
    Codigo_Produtor INT NOT NULL,
    PRIMARY KEY (Codigo_Disco, Codigo_Produtor),
    KEY (Codigo_Produtor),
    CONSTRAINT fk_prodc_disco
        FOREIGN KEY (Codigo_Disco) REFERENCES Disco_Compacto (Codigo_Disco)
        ON DELETE CASCADE,
    CONSTRAINT fk_prodc_produtor
        FOREIGN KEY (Codigo_Produtor) REFERENCES Produtor (Codigo_Prod)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
