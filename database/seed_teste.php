<?php

    /**
     * Seed de teste.
     *
     * Cria utilizadores de teste, instrumentos e géneros. É idempotente e
     * aditivo: pode correr várias vezes sem duplicar registos e não apaga
     * dados existentes.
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

        $conn->commit();
    } catch (Throwable $e) {
        if ($emTransacao) {
            $conn->rollback();
        }

        fwrite(STDERR, "Falha no seed de teste: " . $e->getMessage() . "\n");
        exit(1);
    }

    echo "Seed de teste aplicado.\n\n";

    echo "Utilizadores de teste (password: " . PASSWORD_TESTE . "):\n";
    foreach ($resultadoUtilizadores as $username => $estado) {
        $email = $username . '@local.test';
        echo "  {$username} <{$email}> - {$estado}\n";
    }

    echo "\nInstrumentos: " . count($resultadoInstrumentos) . "\n";
    foreach ($resultadoInstrumentos as $nome => $estado) {
        echo "  {$nome} - {$estado}\n";
    }

    echo "\nGéneros: " . count($resultadoGeneros) . "\n";
    foreach ($resultadoGeneros as $nome => $estado) {
        echo "  {$nome} - {$estado}\n";
    }

    echo "\nO administrador existente não foi alterado.\n";
    echo "Este seed é exclusivo para desenvolvimento. Não usar em produção.\n";
