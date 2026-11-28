<?php
    /**
     * view/erros/403.php
     *
     * Variáveis disponíveis:
     *   $utilizador  — Utilizador|null
     *   $chaveNegada — string
     */
    $nomePerfil = $utilizador !== null && $utilizador->getPerfil() !== null
        ? $utilizador->getPerfil()->getNomeNivel()
        : 'sem perfil';
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acesso negado</title>
    <style>
        :root { color-scheme: light; }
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
            max-width: 620px;
            background: #fff;
            border: 1px solid #e1e5ea;
            border-radius: 12px;
            padding: 32px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .08);
        }
        .etiqueta {
            margin: 0 0 8px;
            color: #b42318;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        h1 { margin: 0 0 16px; font-size: 24px; }
        p { line-height: 1.6; }
        code {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 6px;
            background: #eef2f6;
            font-size: 14px;
        }
        .acoes { display: flex; gap: 12px; margin-top: 24px; flex-wrap: wrap; }
        .botao {
            display: inline-block;
            padding: 10px 18px;
            border-radius: 8px;
            border: 1px solid #1f2933;
            background: #1f2933;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
        }
        .botao.secundario { background: #fff; color: #1f2933; }
        .nota { color: #667085; font-size: 14px; }
    </style>
</head>
<body>
<main class="cartao">
    <p class="etiqueta">Erro 403</p>
    <h1>Não tem permissão para esta ação</h1>

    <p>
        A sua conta (<strong><?= htmlspecialchars($nomePerfil, ENT_QUOTES, 'UTF-8') ?></strong>)
        não possui a permissão necessária:
    </p>

    <p><code><?= htmlspecialchars($chaveNegada, ENT_QUOTES, 'UTF-8') ?></code></p>

    <p class="nota">
        Se precisa desta ação para o seu trabalho, peça ao administrador
        para atribuir a permissão ao seu perfil.
    </p>

    <div class="acoes">
        <a class="botao" href="index.php">Voltar ao início</a>
        <a class="botao secundario" href="logout.php">Terminar sessão</a>
    </div>
</main>
</body>
</html>
