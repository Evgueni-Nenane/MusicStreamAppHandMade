<?php

    /**
     * Seed de teste completo.
     *
     * Cria utilizadores de teste, vocabulário e um catálogo pequeno com
     * músicos, cantores, compositores, produtores, editoras, gravadoras,
     * discos, faixas e respetivas relações.
     *
     * É idempotente e aditivo: pode correr várias vezes sem duplicar registos
     * e não apaga dados existentes.
     *
     * Uso:
     *   php database/seed_teste.php
     *
     * Requer que o schema base, o schema RBAC e o seed de permissões já
     * tenham sido aplicados. O administrador existente não é alterado.
     */

    if (PHP_SAPI !== 'cli') {
        http_response_code(403);
        exit("Este script só pode ser executado pela linha de comandos.\n");
    }

    require_once __DIR__ . '/../dao/Connection.php';
    require_once __DIR__ . '/../configs/PasswordHasher.php';

    const PASSWORD_TESTE = 'Teste123!';

    /**
     * Confirma que o RBAC está aplicado e que existe um administrador.
     */
    function validarPreRequisitos(mysqli $conn): void {
        $perfis = [
            'Operador' => 1,
            'SuperOperador' => 2,
            'Administrador' => 3,
            'Auditor' => 4,
        ];

        $sql = "SELECT NomeNivel FROM NivelAcesso WHERE NomeNivel IN (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $nomes = array_keys($perfis);
        $stmt->bind_param('ssss', ...$nomes);
        $stmt->execute();
        $resultado = $stmt->get_result();

        $existentes = [];

        while ($linha = $resultado->fetch_assoc()) {
            $existentes[] = $linha['NomeNivel'];
        }

        $emFalta = array_diff($nomes, $existentes);

        if ($emFalta !== []) {
            throw new RuntimeException(
                'Perfis em falta: ' . implode(', ', $emFalta)
                . '. Execute primeiro database/schema_rbac.sql e database/seed_permissoes.sql.'
            );
        }

        $sql = "SELECT COUNT(*) AS total
                FROM information_schema.statistics
                WHERE table_schema = DATABASE()
                  AND table_name = 'Instrumento'
                  AND index_name = 'uq_instrumento_nome'";
        $temIndice = (int) $conn->query($sql)->fetch_assoc()['total'];

        if ($temIndice === 0) {
            throw new RuntimeException(
                'O índice único de Instrumento não existe. Execute database/schema_rbac.sql.'
            );
        }

        $totalPermissoes = (int) $conn->query('SELECT COUNT(*) AS total FROM Permissao')
            ->fetch_assoc()['total'];

        if ($totalPermissoes < 37) {
            throw new RuntimeException(
                'O catálogo de permissões está incompleto. Execute database/seed_permissoes.sql.'
            );
        }

        $sql = "SELECT COUNT(*) AS total
                FROM Utilizador u
                INNER JOIN NivelAcesso n ON n.CodigoNivel = u.Perfil
                WHERE n.NomeNivel = 'Administrador'";
        $totalAdmins = (int) $conn->query($sql)->fetch_assoc()['total'];

        if ($totalAdmins === 0) {
            throw new RuntimeException(
                'Não existe administrador. Execute primeiro php database/seed_admin.php.'
            );
        }
    }

    function codigoNivel(mysqli $conn, string $nome): int {
        $stmt = $conn->prepare('SELECT CodigoNivel FROM NivelAcesso WHERE NomeNivel = ?');
        $stmt->bind_param('s', $nome);
        $stmt->execute();
        $linha = $stmt->get_result()->fetch_assoc();

        if (!$linha) {
            throw new RuntimeException('Perfil não encontrado: ' . $nome);
        }

        return (int) $linha['CodigoNivel'];
    }

    /**
     * @return string "criado" ou "atualizado"
     */
    function upsertUtilizador(
        mysqli $conn,
        string $nome,
        string $apelido,
        string $username,
        string $email,
        int $perfil
    ): string {
        $senha = PasswordHasher::hashPassword(PASSWORD_TESTE);

        if ($senha === null) {
            throw new RuntimeException('Não foi possível gerar a password de teste.');
        }

        $stmt = $conn->prepare('SELECT Codigo_User FROM Utilizador WHERE UserName = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $existente = $stmt->get_result()->fetch_assoc();

        $genero = 'Outro';
        $contacto = '';
        $primeiroAcesso = 0;

        if ($existente) {
            $codigo = (int) $existente['Codigo_User'];

            $sql = "UPDATE Utilizador
                    SET Nome = ?, Apelido = ?, Genero = ?, Perfil = ?,
                        Email = ?, Contacto = ?, Senha = ?, Primeiro_Acesso = ?
                    WHERE Codigo_User = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                'sssisssii',
                $nome,
                $apelido,
                $genero,
                $perfil,
                $email,
                $contacto,
                $senha,
                $primeiroAcesso,
                $codigo
            );
            $stmt->execute();

            return 'atualizado';
        }

        $sql = "INSERT INTO Utilizador
                    (Nome, Apelido, UserName, Genero, Perfil, Email, Contacto,
                     Senha, Primeiro_Acesso, foto, foto_tipo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            'ssssisssi',
            $nome,
            $apelido,
            $username,
            $genero,
            $perfil,
            $email,
            $contacto,
            $senha,
            $primeiroAcesso
        );
        $stmt->execute();

        return 'criado';
    }

    /**
     * @return string "criado", "atualizado" ou "igual"
     */
    function upsertInstrumento(mysqli $conn, string $nome): string {
        $sql = "INSERT INTO Instrumento (NomeInstrumento) VALUES (?)
                ON DUPLICATE KEY UPDATE NomeInstrumento = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $nome, $nome);
        $stmt->execute();

        return match ($stmt->affected_rows) {
            1 => 'criado',
            2 => 'atualizado',
            default => 'igual',
        };
    }

    /**
     * @return string "criado", "atualizado" ou "igual"
     */
    function upsertGenero(mysqli $conn, string $nome): string {
        $sql = "INSERT INTO Genero (Nome_Genero) VALUES (?)
                ON DUPLICATE KEY UPDATE Nome_Genero = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $nome, $nome);
        $stmt->execute();

        return match ($stmt->affected_rows) {
            1 => 'criado',
            2 => 'atualizado',
            default => 'igual',
        };
    }

    function idInstrumento(mysqli $conn, string $nome): int {
        $stmt = $conn->prepare('SELECT Codigo FROM Instrumento WHERE NomeInstrumento = ?');
        $stmt->bind_param('s', $nome);
        $stmt->execute();
        $linha = $stmt->get_result()->fetch_assoc();

        if (!$linha) {
            throw new RuntimeException('Instrumento não encontrado: ' . $nome);
        }

        return (int) $linha['Codigo'];
    }

    function idGenero(mysqli $conn, string $nome): int {
        $stmt = $conn->prepare('SELECT Codigo_Genero FROM Genero WHERE Nome_Genero = ?');
        $stmt->bind_param('s', $nome);
        $stmt->execute();
        $linha = $stmt->get_result()->fetch_assoc();

        if (!$linha) {
            throw new RuntimeException('Género não encontrado: ' . $nome);
        }

        return (int) $linha['Codigo_Genero'];
    }

    function obterOuCriarMusico(
        mysqli $conn,
        string $nome,
        string $apelido,
        string $artistico,
        string $contacto,
        string $email
    ): int {
        $sql = "SELECT Codigo_Musico FROM Musico
                WHERE Nome_Musico = ? AND Apelido_Musico = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $nome, $apelido);
        $stmt->execute();
        $linha = $stmt->get_result()->fetch_assoc();

        if ($linha) {
            return (int) $linha['Codigo_Musico'];
        }

        $sql = "INSERT INTO Musico
                    (Nome_Art_Musico, Nome_Musico, Apelido_Musico,
                     Contacto_Musico, Email_Musico)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sssss', $artistico, $nome, $apelido, $contacto, $email);
        $stmt->execute();

        return (int) $conn->insert_id;
    }

    function obterOuCriarCantor(
        mysqli $conn,
        string $nome,
        string $apelido,
        string $contacto,
        string $email
    ): int {
        $sql = "SELECT Codigo_Cantor FROM Cantor
                WHERE Nome_Cantor = ? AND Apelido_Cantor = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $nome, $apelido);
        $stmt->execute();
        $linha = $stmt->get_result()->fetch_assoc();

        if ($linha) {
            return (int) $linha['Codigo_Cantor'];
        }

        $sql = "INSERT INTO Cantor
                    (Nome_Cantor, Apelido_Cantor, Contacto_Cantor, Email_Cantor)
                VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssss', $nome, $apelido, $contacto, $email);
        $stmt->execute();

        return (int) $conn->insert_id;
    }

    function obterOuCriarCompositor(
        mysqli $conn,
        string $nome,
        string $apelido,
        string $contacto,
        string $email
    ): int {
        $sql = "SELECT Codigo_Compositor FROM Compositor
                WHERE Nome_Compositor = ? AND Apelido_Compositor = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $nome, $apelido);
        $stmt->execute();
        $linha = $stmt->get_result()->fetch_assoc();

        if ($linha) {
            return (int) $linha['Codigo_Compositor'];
        }

        $sql = "INSERT INTO Compositor
                    (Nome_Compositor, Apelido_Compositor,
                     Contacto_Compositor, Email_Compositor)
                VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssss', $nome, $apelido, $contacto, $email);
        $stmt->execute();

        return (int) $conn->insert_id;
    }

    function obterOuCriarProdutor(
        mysqli $conn,
        string $nome,
        string $apelido,
        string $artistico,
        string $contacto,
        string $email
    ): int {
        $sql = "SELECT Codigo_Prod FROM Produtor
                WHERE Nome_Prod = ? AND Apelido_Produtor = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $nome, $apelido);
        $stmt->execute();
        $linha = $stmt->get_result()->fetch_assoc();

        if ($linha) {
            return (int) $linha['Codigo_Prod'];
        }

        $sql = "INSERT INTO Produtor
                    (Nome_Prod, Apelido_Produtor, Nome_Art_Prod,
                     Contacto_Prod, Email_Prod)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sssss', $nome, $apelido, $artistico, $contacto, $email);
        $stmt->execute();

        return (int) $conn->insert_id;
    }

    function obterOuCriarEditora(
        mysqli $conn,
        string $nome,
        string $email,
        string $contacto,
        string $endereco
    ): int {
        $stmt = $conn->prepare('SELECT Codigo_Editora FROM Editora WHERE Nome_Editora = ?');
        $stmt->bind_param('s', $nome);
        $stmt->execute();
        $linha = $stmt->get_result()->fetch_assoc();

        if ($linha) {
            return (int) $linha['Codigo_Editora'];
        }

        $sql = "INSERT INTO Editora
                    (Nome_Editora, Email_Editora, Contacto_Editora, Endereco)
                VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssss', $nome, $email, $contacto, $endereco);
        $stmt->execute();

        return (int) $conn->insert_id;
    }

    function obterOuCriarGravadora(
        mysqli $conn,
        string $nome,
        string $email,
        string $endereco,
        string $contacto
    ): int {
        $stmt = $conn->prepare('SELECT Codigo_Gravadora FROM Gravadora WHERE Nome_Gravadora = ?');
        $stmt->bind_param('s', $nome);
        $stmt->execute();
        $linha = $stmt->get_result()->fetch_assoc();

        if ($linha) {
            return (int) $linha['Codigo_Gravadora'];
        }

        $sql = "INSERT INTO Gravadora
                    (Nome_Gravadora, Email_Gravadora, Endereco_Gravadora, Contacto_Gravadora)
                VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssss', $nome, $email, $endereco, $contacto);
        $stmt->execute();

        return (int) $conn->insert_id;
    }

    function obterOuCriarDisco(
        mysqli $conn,
        string $titulo,
        string $genero,
        float $preco,
        int $ano
    ): int {
        $stmt = $conn->prepare('SELECT Codigo_Disco FROM Disco_Compacto WHERE Titulo = ?');
        $stmt->bind_param('s', $titulo);
        $stmt->execute();
        $linha = $stmt->get_result()->fetch_assoc();

        if ($linha) {
            return (int) $linha['Codigo_Disco'];
        }

        $sql = "INSERT INTO Disco_Compacto (Titulo, Genero, Preco, Ano_Edicao)
                VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssdi', $titulo, $genero, $preco, $ano);
        $stmt->execute();

        return (int) $conn->insert_id;
    }

    function obterOuCriarFaixa(
        mysqli $conn,
        int $idDisco,
        int $numero,
        string $nome,
        string $artista,
        string $duracao
    ): int {
        $sql = "SELECT idFaixa FROM Faixa
                WHERE idDisco = ? AND Numero_Faixa = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ii', $idDisco, $numero);
        $stmt->execute();
        $linha = $stmt->get_result()->fetch_assoc();

        if ($linha) {
            return (int) $linha['idFaixa'];
        }

        $sql = "INSERT INTO Faixa
                    (Nome_Faixa, Artista_Principal, Duracao, Numero_Faixa, idDisco)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sssii', $nome, $artista, $duracao, $numero, $idDisco);
        $stmt->execute();

        return (int) $conn->insert_id;
    }

    function upsertEdicao(
        mysqli $conn,
        int $idDisco,
        string $dataEdicao,
        int $idEditora
    ): void {
        $sql = "INSERT INTO Edicao (Codigo_Disco, Data_Edicao, Codigo_Editora)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    Data_Edicao = ?,
                    Codigo_Editora = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('isisi', $idDisco, $dataEdicao, $idEditora, $dataEdicao, $idEditora);
        $stmt->execute();
    }

    function inserirRelacao(
        mysqli $conn,
        string $sql,
        string $tipos,
        ...$parametros
    ): void {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($tipos, ...$parametros);
        $stmt->execute();
    }

    $instrumentos = [
        'Violino',
        'Viola',
        'Violoncelo',
        'Contrabaixo',
        'Piano',
        'Guitarra',
        'Baixo',
        'Bateria',
        'Flauta',
        'Clarinete',
        'Saxofone',
        'Trompete',
    ];

    $generos = [
        'Rock',
        'Pop',
        'Jazz',
        'Clássico',
        'Blues',
        'Metal',
        'MPB',
        'Bossa Nova',
    ];

    $musicos = [
        'ana' => [
            'nome' => 'Ana',
            'apelido' => 'Silva',
            'artistico' => 'Ana Silva',
            'contacto' => '910000001',
            'email' => 'ana.silva@local.test',
            'instrumentos' => ['Violino', 'Piano'],
        ],
        'bruno' => [
            'nome' => 'Bruno',
            'apelido' => 'Costa',
            'artistico' => 'Bruno Costa',
            'contacto' => '910000002',
            'email' => 'bruno.costa@local.test',
            'instrumentos' => ['Guitarra', 'Baixo'],
        ],
        'carla' => [
            'nome' => 'Carla',
            'apelido' => 'Mendes',
            'artistico' => 'Carla Mendes',
            'contacto' => '910000003',
            'email' => 'carla.mendes@local.test',
            'instrumentos' => ['Bateria'],
        ],
        'diogo' => [
            'nome' => 'Diogo',
            'apelido' => 'Rocha',
            'artistico' => 'Diogo Rocha',
            'contacto' => '910000004',
            'email' => 'diogo.rocha@local.test',
            'instrumentos' => ['Saxofone', 'Flauta'],
        ],
        'elena' => [
            'nome' => 'Elena',
            'apelido' => 'Ferreira',
            'artistico' => 'Elena Ferreira',
            'contacto' => '910000005',
            'email' => 'elena.ferreira@local.test',
            'instrumentos' => ['Violoncelo'],
        ],
        'filipe' => [
            'nome' => 'Filipe',
            'apelido' => 'Santos',
            'artistico' => 'Filipe Santos',
            'contacto' => '910000006',
            'email' => 'filipe.santos@local.test',
            'instrumentos' => ['Trompete', 'Clarinete'],
        ],
    ];

    $cantores = [
        'mariana' => [
            'nome' => 'Mariana',
            'apelido' => 'Lopes',
            'contacto' => '920000001',
            'email' => 'mariana.lopes@local.test',
        ],
        'pedro' => [
            'nome' => 'Pedro',
            'apelido' => 'Almeida',
            'contacto' => '920000002',
            'email' => 'pedro.almeida@local.test',
        ],
        'rita' => [
            'nome' => 'Rita',
            'apelido' => 'Nunes',
            'contacto' => '920000003',
            'email' => 'rita.nunes@local.test',
        ],
        'tiago' => [
            'nome' => 'Tiago',
            'apelido' => 'Carvalho',
            'contacto' => '920000004',
            'email' => 'tiago.carvalho@local.test',
        ],
    ];

    $compositores = [
        'joao' => [
            'nome' => 'João',
            'apelido' => 'Pereira',
            'contacto' => '930000001',
            'email' => 'joao.pereira@local.test',
        ],
        'sofia' => [
            'nome' => 'Sofia',
            'apelido' => 'Martins',
            'contacto' => '930000002',
            'email' => 'sofia.martins@local.test',
        ],
        'miguel' => [
            'nome' => 'Miguel',
            'apelido' => 'Teixeira',
            'contacto' => '930000003',
            'email' => 'miguel.teixeira@local.test',
        ],
    ];

    $produtores = [
        'luis' => [
            'nome' => 'Luís',
            'apelido' => 'Gonçalves',
            'artistico' => 'Luís G.',
            'contacto' => '940000001',
            'email' => 'luis.goncalves@local.test',
        ],
        'ines' => [
            'nome' => 'Inês',
            'apelido' => 'Sousa',
            'artistico' => 'Inês S.',
            'contacto' => '940000002',
            'email' => 'ines.sousa@local.test',
        ],
        'rui' => [
            'nome' => 'Rui',
            'apelido' => 'Barbosa',
            'artistico' => 'Rui B.',
            'contacto' => '940000003',
            'email' => 'rui.barbosa@local.test',
        ],
    ];

    $editoras = [
        'aurora' => [
            'nome' => 'Editora Aurora',
            'email' => 'geral@aurora.local.test',
            'contacto' => '210000001',
            'endereco' => 'Rua das Flores, 1, Lisboa',
        ],
        'horizonte' => [
            'nome' => 'Editora Horizonte',
            'email' => 'geral@horizonte.local.test',
            'contacto' => '210000002',
            'endereco' => 'Avenida do Mar, 20, Porto',
        ],
        'atlantica' => [
            'nome' => 'Editora Atlântica',
            'email' => 'geral@atlantica.local.test',
            'contacto' => '210000003',
            'endereco' => 'Praça Central, 5, Coimbra',
        ],
    ];

    $gravadoras = [
        'norte' => [
            'nome' => 'Gravadora Norte',
            'email' => 'geral@norte.local.test',
            'endereco' => 'Rua do Norte, 10, Braga',
            'contacto' => '220000001',
        ],
        'sul' => [
            'nome' => 'Gravadora Sul',
            'email' => 'geral@sul.local.test',
            'endereco' => 'Rua do Sul, 15, Faro',
            'contacto' => '220000002',
        ],
        'central' => [
            'nome' => 'Gravadora Central',
            'email' => 'geral@central.local.test',
            'endereco' => 'Largo Central, 8, Coimbra',
            'contacto' => '220000003',
        ],
    ];

    $discos = [
        [
            'titulo' => 'Noite de Lisboa',
            'genero' => 'MPB',
            'preco' => 19.90,
            'ano' => 2020,
            'dataEdicao' => '2020-05-10',
            'editora' => 'aurora',
            'gravadora' => 'norte',
            'generos' => ['MPB', 'Jazz'],
            'cantores' => ['mariana'],
            'compositores' => ['joao', 'sofia'],
            'musicos' => ['ana', 'bruno', 'carla'],
            'produtores' => ['luis'],
            'faixas' => [
                [
                    'numero' => 1,
                    'nome' => 'Madrugada',
                    'artista' => 'Mariana Lopes',
                    'duracao' => '00:04:12',
                    'cantores' => ['mariana'],
                    'compositores' => ['joao'],
                    'musicos' => ['ana', 'bruno'],
                    'produtores' => ['luis'],
                ],
                [
                    'numero' => 2,
                    'nome' => 'Rua do Sol',
                    'artista' => 'Mariana Lopes',
                    'duracao' => '00:03:45',
                    'cantores' => ['mariana'],
                    'compositores' => ['sofia'],
                    'musicos' => ['bruno', 'carla'],
                    'produtores' => ['luis'],
                ],
            ],
        ],
        [
            'titulo' => 'Horizonte Elétrico',
            'genero' => 'Rock',
            'preco' => 24.50,
            'ano' => 2022,
            'dataEdicao' => '2022-09-15',
            'editora' => 'horizonte',
            'gravadora' => 'sul',
            'generos' => ['Rock', 'Pop'],
            'cantores' => ['pedro'],
            'compositores' => ['miguel'],
            'musicos' => ['bruno', 'carla', 'filipe'],
            'produtores' => ['ines'],
            'faixas' => [
                [
                    'numero' => 1,
                    'nome' => 'Sinal Aberto',
                    'artista' => 'Pedro Almeida',
                    'duracao' => '00:04:02',
                    'cantores' => ['pedro'],
                    'compositores' => ['miguel'],
                    'musicos' => ['bruno', 'carla'],
                    'produtores' => ['ines'],
                ],
                [
                    'numero' => 2,
                    'nome' => 'Depois da Chuva',
                    'artista' => 'Pedro Almeida',
                    'duracao' => '00:05:18',
                    'cantores' => ['pedro'],
                    'compositores' => ['miguel'],
                    'musicos' => ['bruno', 'filipe'],
                    'produtores' => ['ines'],
                ],
            ],
        ],
        [
            'titulo' => 'Clássicos em Movimento',
            'genero' => 'Clássico',
            'preco' => 29.00,
            'ano' => 2019,
            'dataEdicao' => '2019-03-20',
            'editora' => 'atlantica',
            'gravadora' => 'central',
            'generos' => ['Clássico'],
            'cantores' => [],
            'compositores' => ['sofia'],
            'musicos' => ['ana', 'elena', 'diogo'],
            'produtores' => ['rui'],
            'faixas' => [
                [
                    'numero' => 1,
                    'nome' => 'Prelúdio em Ré',
                    'artista' => 'Ana Silva',
                    'duracao' => '00:06:30',
                    'cantores' => [],
                    'compositores' => ['sofia'],
                    'musicos' => ['ana', 'elena'],
                    'produtores' => ['rui'],
                ],
                [
                    'numero' => 2,
                    'nome' => 'Variações',
                    'artista' => 'Elena Ferreira',
                    'duracao' => '00:07:15',
                    'cantores' => [],
                    'compositores' => ['sofia'],
                    'musicos' => ['elena', 'diogo'],
                    'produtores' => ['rui'],
                ],
            ],
        ],
        [
            'titulo' => 'Bossa Atlântica',
            'genero' => 'Bossa Nova',
            'preco' => 21.00,
            'ano' => 2021,
            'dataEdicao' => '2021-11-05',
            'editora' => 'aurora',
            'gravadora' => 'norte',
            'generos' => ['Bossa Nova', 'MPB'],
            'cantores' => ['rita'],
            'compositores' => ['joao', 'sofia'],
            'musicos' => ['ana', 'diogo', 'bruno'],
            'produtores' => ['luis'],
            'faixas' => [
                [
                    'numero' => 1,
                    'nome' => 'Maré Alta',
                    'artista' => 'Rita Nunes',
                    'duracao' => '00:03:58',
                    'cantores' => ['rita'],
                    'compositores' => ['joao'],
                    'musicos' => ['ana', 'diogo'],
                    'produtores' => ['luis'],
                ],
                [
                    'numero' => 2,
                    'nome' => 'Areia Fina',
                    'artista' => 'Rita Nunes',
                    'duracao' => '00:04:25',
                    'cantores' => ['rita'],
                    'compositores' => ['sofia'],
                    'musicos' => ['bruno', 'diogo'],
                    'produtores' => ['luis'],
                ],
            ],
        ],
        [
            'titulo' => 'Blues da Estrada',
            'genero' => 'Blues',
            'preco' => 18.75,
            'ano' => 2018,
            'dataEdicao' => '2018-06-01',
            'editora' => 'horizonte',
            'gravadora' => 'sul',
            'generos' => ['Blues'],
            'cantores' => ['tiago'],
            'compositores' => ['joao'],
            'musicos' => ['bruno', 'carla'],
            'produtores' => ['rui'],
            'faixas' => [
                [
                    'numero' => 1,
                    'nome' => 'Estrada Longa',
                    'artista' => 'Tiago Carvalho',
                    'duracao' => '00:04:40',
                    'cantores' => ['tiago'],
                    'compositores' => ['joao'],
                    'musicos' => ['bruno', 'carla'],
                    'produtores' => ['rui'],
                ],
            ],
        ],
    ];

    $conn = Connection::connectionDB();
    $conn->set_charset('utf8mb4');

    $emTransacao = false;

    try {
        validarPreRequisitos($conn);

        $perfis = [
            'Operador' => codigoNivel($conn, 'Operador'),
            'SuperOperador' => codigoNivel($conn, 'SuperOperador'),
            'Auditor' => codigoNivel($conn, 'Auditor'),
        ];

        $conn->begin_transaction();
        $emTransacao = true;

        $utilizadores = [
            [
                'nome' => 'Operador',
                'apelido' => 'Teste',
                'username' => 'operador',
                'email' => 'operador@local.test',
                'perfil' => $perfis['Operador'],
            ],
            [
                'nome' => 'Super',
                'apelido' => 'Teste',
                'username' => 'super',
                'email' => 'super@local.test',
                'perfil' => $perfis['SuperOperador'],
            ],
            [
                'nome' => 'Auditor',
                'apelido' => 'Teste',
                'username' => 'auditor',
                'email' => 'auditor@local.test',
                'perfil' => $perfis['Auditor'],
            ],
        ];

        $resultadoUtilizadores = [];

        foreach ($utilizadores as $utilizador) {
            $resultadoUtilizadores[$utilizador['username']] = upsertUtilizador(
                $conn,
                $utilizador['nome'],
                $utilizador['apelido'],
                $utilizador['username'],
                $utilizador['email'],
                $utilizador['perfil']
            );
        }

        $resultadoInstrumentos = [];

        foreach ($instrumentos as $instrumento) {
            $resultadoInstrumentos[$instrumento] = upsertInstrumento($conn, $instrumento);
        }

        $resultadoGeneros = [];

        foreach ($generos as $genero) {
            $resultadoGeneros[$genero] = upsertGenero($conn, $genero);
        }

        $instrumentosIds = [];

        foreach ($instrumentos as $instrumento) {
            $instrumentosIds[$instrumento] = idInstrumento($conn, $instrumento);
        }

        $generosIds = [];

        foreach ($generos as $genero) {
            $generosIds[$genero] = idGenero($conn, $genero);
        }

        $musicosIds = [];

        foreach ($musicos as $chave => $musico) {
            $musicosIds[$chave] = obterOuCriarMusico(
                $conn,
                $musico['nome'],
                $musico['apelido'],
                $musico['artistico'],
                $musico['contacto'],
                $musico['email']
            );

            foreach ($musico['instrumentos'] as $instrumento) {
                inserirRelacao(
                    $conn,
                    'INSERT IGNORE INTO Musico_Instrumento (Codigo_Musico, Codigo_Instr)
                     VALUES (?, ?)',
                    'ii',
                    $musicosIds[$chave],
                    $instrumentosIds[$instrumento]
                );
            }
        }

        $cantoresIds = [];

        foreach ($cantores as $chave => $cantor) {
            $cantoresIds[$chave] = obterOuCriarCantor(
                $conn,
                $cantor['nome'],
                $cantor['apelido'],
                $cantor['contacto'],
                $cantor['email']
            );
        }

        $compositoresIds = [];

        foreach ($compositores as $chave => $compositor) {
            $compositoresIds[$chave] = obterOuCriarCompositor(
                $conn,
                $compositor['nome'],
                $compositor['apelido'],
                $compositor['contacto'],
                $compositor['email']
            );
        }

        $produtoresIds = [];

        foreach ($produtores as $chave => $produtor) {
            $produtoresIds[$chave] = obterOuCriarProdutor(
                $conn,
                $produtor['nome'],
                $produtor['apelido'],
                $produtor['artistico'],
                $produtor['contacto'],
                $produtor['email']
            );
        }

        $editorasIds = [];

        foreach ($editoras as $chave => $editora) {
            $editorasIds[$chave] = obterOuCriarEditora(
                $conn,
                $editora['nome'],
                $editora['email'],
                $editora['contacto'],
                $editora['endereco']
            );
        }

        $gravadorasIds = [];

        foreach ($gravadoras as $chave => $gravadora) {
            $gravadorasIds[$chave] = obterOuCriarGravadora(
                $conn,
                $gravadora['nome'],
                $gravadora['email'],
                $gravadora['endereco'],
                $gravadora['contacto']
            );
        }

        foreach ($discos as $disco) {
            $idDisco = obterOuCriarDisco(
                $conn,
                $disco['titulo'],
                $disco['genero'],
                $disco['preco'],
                $disco['ano']
            );

            upsertEdicao(
                $conn,
                $idDisco,
                $disco['dataEdicao'],
                $editorasIds[$disco['editora']]
            );

            foreach ($disco['generos'] as $genero) {
                inserirRelacao(
                    $conn,
                    'INSERT IGNORE INTO Disco_Genero (Codigo_DC, Codigo_Genero)
                     VALUES (?, ?)',
                    'ii',
                    $idDisco,
                    $generosIds[$genero]
                );
            }

            foreach ($disco['cantores'] as $cantor) {
                inserirRelacao(
                    $conn,
                    'INSERT IGNORE INTO Cantor_DC (Codigo_Cantor, Codigo_DC)
                     VALUES (?, ?)',
                    'ii',
                    $cantoresIds[$cantor],
                    $idDisco
                );
            }

            foreach ($disco['compositores'] as $compositor) {
                inserirRelacao(
                    $conn,
                    'INSERT IGNORE INTO Compositor_DC (Codigo_Compositor, Codigo_DC)
                     VALUES (?, ?)',
                    'ii',
                    $compositoresIds[$compositor],
                    $idDisco
                );
            }

            foreach ($disco['musicos'] as $musico) {
                inserirRelacao(
                    $conn,
                    'INSERT IGNORE INTO Musico_DC (Codigo_Musico, Codigo_DC)
                     VALUES (?, ?)',
                    'ii',
                    $musicosIds[$musico],
                    $idDisco
                );
            }

            foreach ($disco['produtores'] as $produtor) {
                inserirRelacao(
                    $conn,
                    'INSERT IGNORE INTO ProDC (Codigo_Disco, Codigo_Produtor)
                     VALUES (?, ?)',
                    'ii',
                    $idDisco,
                    $produtoresIds[$produtor]
                );
            }

            inserirRelacao(
                $conn,
                'INSERT IGNORE INTO GravadoraDisco (Codigo_Disco, Codigo_Gravadora)
                 VALUES (?, ?)',
                'ii',
                $idDisco,
                $gravadorasIds[$disco['gravadora']]
            );

            foreach ($disco['faixas'] as $faixa) {
                $idFaixa = obterOuCriarFaixa(
                    $conn,
                    $idDisco,
                    $faixa['numero'],
                    $faixa['nome'],
                    $faixa['artista'],
                    $faixa['duracao']
                );

                foreach ($faixa['cantores'] as $cantor) {
                    inserirRelacao(
                        $conn,
                        'INSERT IGNORE INTO Faixa_Cantor (Codigo_Faixa, Codigo_Cantor)
                         VALUES (?, ?)',
                        'ii',
                        $idFaixa,
                        $cantoresIds[$cantor]
                    );
                }

                foreach ($faixa['compositores'] as $compositor) {
                    inserirRelacao(
                        $conn,
                        'INSERT IGNORE INTO Faixa_Compositor (Codigo_Faixa, Codigo_Compositor)
                         VALUES (?, ?)',
                        'ii',
                        $idFaixa,
                        $compositoresIds[$compositor]
                    );
                }

                foreach ($faixa['musicos'] as $musico) {
                    inserirRelacao(
                        $conn,
                        'INSERT IGNORE INTO Faixa_Musico (Codigo_Faixa, Codigo_Musico)
                         VALUES (?, ?)',
                        'ii',
                        $idFaixa,
                        $musicosIds[$musico]
                    );
                }

                foreach ($faixa['produtores'] as $produtor) {
                    inserirRelacao(
                        $conn,
                        'INSERT IGNORE INTO Faixa_Produtor (Codigo_Faixa, Codigo_Produtor)
                         VALUES (?, ?)',
                        'ii',
                        $idFaixa,
                        $produtoresIds[$produtor]
                    );
                }
            }
        }

        $conn->commit();
    } catch (Throwable $e) {
        if ($emTransacao) {
            $conn->rollback();
        }

        fwrite(STDERR, "Falha no seed de teste: " . $e->getMessage() . "\n");
        exit(1);
    }

    $totalFaixas = array_sum(
        array_map(
            static fn(array $disco): int => count($disco['faixas']),
            $discos
        )
    );

    echo "Seed de teste aplicado.\n\n";

    echo "Utilizadores de teste (password: " . PASSWORD_TESTE . "):\n";
    foreach ($resultadoUtilizadores as $username => $estado) {
        $email = $username . '@local.test';
        echo "  {$username} <{$email}> - {$estado}\n";
    }

    echo "\nVocabulário:\n";
    echo "  Instrumentos: " . count($resultadoInstrumentos) . "\n";
    echo "  Géneros: " . count($resultadoGeneros) . "\n";

    echo "\nCatálogo:\n";
    echo "  Músicos: " . count($musicosIds) . "\n";
    echo "  Cantores: " . count($cantoresIds) . "\n";
    echo "  Compositores: " . count($compositoresIds) . "\n";
    echo "  Produtores: " . count($produtoresIds) . "\n";
    echo "  Editoras: " . count($editorasIds) . "\n";
    echo "  Gravadoras: " . count($gravadorasIds) . "\n";
    echo "  Discos: " . count($discos) . "\n";
    echo "  Faixas: " . $totalFaixas . "\n";

    echo "\nO administrador existente não foi alterado.\n";
    echo "Este seed é exclusivo para desenvolvimento. Não usar em produção.\n";
