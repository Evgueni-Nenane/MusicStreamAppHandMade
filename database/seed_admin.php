<?php

    /**
     * Cria o administrador inicial com uma senha temporária aleatória.
     *
     * Uso:
     *   php database/seed_admin.php
     *
     * A senha é impressa UMA vez no terminal e nunca é guardada em claro.
     * No primeiro login, o sistema obriga à alteração.
     */

    require_once __DIR__ . '/../dao/Connection.php';
    require_once __DIR__ . '/../configs/PasswordHasher.php';

    $conn = Connection::connectionDB();

    // Se já existir um administrador, não cria outro.
    $sql = "SELECT COUNT(*) AS total
            FROM Utilizador u
            INNER JOIN NivelAcesso n ON n.CodigoNivel = u.Perfil
            WHERE n.NomeNivel = 'Administrador'";
    $total = (int) $conn->query($sql)->fetch_assoc()['total'];

    if ($total > 0) {
        echo "Já existe {$total} administrador(es). Nada a fazer.\n";
        exit(0);
    }

    // Senha temporária: 16 caracteres seguros, sem caracteres ambíguos.
    $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $senha = '';
    for ($i = 0; $i < 16; $i++) {
        $senha .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
    }

    $hash = PasswordHasher::hashPassword($senha);

    $sql = "INSERT INTO Utilizador
                (Nome, Apelido, UserName, Genero, Perfil, Email, Contacto,
                 Senha, Primeiro_Acesso, foto, foto_tipo)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL)";
    $stmt = $conn->prepare($sql);

    $nome      = 'Administrador';
    $apelido   = 'Inicial';
    $username  = 'admin';
    $genero    = 'Outro';
    $perfil    = 3; // Administrador
    $email     = 'admin@local.test';
    $contacto  = '';
    $primeiro  = 1;

    $stmt->bind_param(
        'ssssisssi',
        $nome, $apelido, $username, $genero, $perfil,
        $email, $contacto, $hash, $primeiro
    );

    if (!$stmt->execute()) {
        fwrite(STDERR, "Falha ao criar o administrador: " . $stmt->error . "\n");
        exit(1);
    }

    echo "Administrador criado.\n";
    echo "  Utilizador: admin\n";
    echo "  Email:      {$email}\n";
    echo "  Senha temporária: {$senha}\n";
    echo "  (altere no primeiro acesso)\n";
