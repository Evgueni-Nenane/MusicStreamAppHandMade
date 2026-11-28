<?php
    /**
     * view/conta_senha.php
     *
     * Variáveis disponíveis:
     *   $utilizador — Utilizador
     *   $erro       — string|null
     */
    $erro = $erro ?? null;
    $primeiroAcesso = $utilizador->isPrimeiroAcesso();
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Alterar senha — Disco Compacto</title>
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
            max-width: 460px;
            background: #fff;
            border: 1px solid #e1e5ea;
            border-radius: 12px;
            padding: 32px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .08);
        }
        h1 { margin: 0 0 8px; font-size: 24px; }
        p { line-height: 1.6; }
        .aviso {
            padding: 12px 14px;
            border-radius: 8px;
            background: #fffaeb;
            border: 1px solid #fedf89;
            color: #93370d;
            font-size: 14px;
        }
        label { display: block; margin: 16px 0 6px; font-weight: 600; font-size: 14px; }
        input[type="password"] {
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
        .voltar { display: inline-block; margin-top: 18px; color: #475467; font-size: 14px; }
    </style>
</head>
<body>
<main class="cartao">
    <h1>Alterar senha</h1>

    <?php if ($primeiroAcesso): ?>
        <p class="aviso">
            Este é o seu primeiro acesso. Defina uma senha pessoal antes de continuar.
        </p>
    <?php else: ?>
        <p>Confirme a senha atual e escolha uma nova.</p>
    <?php endif; ?>

    <?php if (!empty($erro)): ?>
        <p class="erro" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="conta_senha.php" autocomplete="off">
        <?= Csrf::campo() ?>

        <label for="senha_atual">Senha atual</label>
        <input id="senha_atual" name="senha_atual" type="password" required autofocus>

        <label for="nova_senha">Nova senha (mínimo 8 caracteres)</label>
        <input id="nova_senha" name="nova_senha" type="password" required minlength="8">

        <label for="confirmar_senha">Confirmar nova senha</label>
        <input id="confirmar_senha" name="confirmar_senha" type="password" required minlength="8">

        <button type="submit">Guardar nova senha</button>
    </form>

    <?php if (!$primeiroAcesso): ?>
        <a class="voltar" href="index.php">Voltar ao início</a>
    <?php endif; ?>
</main>
</body>
</html>
