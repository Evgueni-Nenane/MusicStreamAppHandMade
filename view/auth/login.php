<?php
    /**
     * view/auth/login.php
     *
     * Variável disponível:
     *   $erro — string|null
     */
    $erro = $erro ?? null;
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar — Disco Compacto</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #f4f5f7;
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            color: #1f2933;
        }
        .cartao {
            width: 100%;
            max-width: 420px;
            background: #fff;
            border: 1px solid #e1e5ea;
            border-radius: 12px;
            padding: 32px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .08);
        }
        h1 { margin: 0 0 4px; font-size: 24px; }
        .subtitulo { margin: 0 0 24px; color: #667085; }
        label { display: block; margin: 16px 0 6px; font-weight: 600; font-size: 14px; }
        input[type="email"], input[type="password"] {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd2d9;
            border-radius: 8px;
            font: inherit;
        }
        input:focus { outline: 2px solid #1f2933; outline-offset: 1px; }
        button {
            width: 100%;
            margin-top: 24px;
            padding: 11px 16px;
            border: 0;
            border-radius: 8px;
            background: #1f2933;
            color: #fff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }
        .erro {
            margin: 16px 0 0;
            padding: 10px 12px;
            border-radius: 8px;
            background: #fef3f2;
            border: 1px solid #fecdca;
            color: #b42318;
            font-size: 14px;
        }
        .rodape { margin: 20px 0 0; color: #667085; font-size: 13px; }
    </style>
</head>
<body>
<main class="cartao">
    <h1>Disco Compacto</h1>
    <p class="subtitulo">Entre com a sua conta para continuar.</p>

    <?php if (!empty($erro)): ?>
        <p class="erro" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="login.php" autocomplete="on">
        <?= Csrf::campo() ?>

        <label for="email">Email</label>
        <input id="email" name="email" type="email" required autofocus
               value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <label for="password">Senha</label>
        <input id="password" name="password" type="password" required>

        <button type="submit">Entrar</button>
    </form>

    <p class="rodape">O acesso é atribuído por perfil. Contacte o administrador se não conseguir entrar.</p>
</main>
</body>
</html>
