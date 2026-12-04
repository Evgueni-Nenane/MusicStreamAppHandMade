<?php
require_once __DIR__ . '/../../model/sessao.php';
require_once __DIR__ . '/../../controller/loginController.php';

Sessao::iniciar();

// Só quem já fez login (mesmo que seja primeiro acesso) pode chegar aqui
if (!Sessao::estaLogado()) {
    header('Location: login.php');
    exit;
}

$utilizador = Sessao::getUtilizadorLogado();
$username = $utilizador->getUser_name();

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $senhaAtual = $_POST['senha_atual'] ?? '';
    $novaSenha = $_POST['nova_senha'] ?? '';
    $confirmarSenha = $_POST['confirmar_senha'] ?? '';

    if ($senhaAtual === '' || $novaSenha === '' || $confirmarSenha === '') {
        $erro = 'Preenche todos os campos.';
    } elseif ($novaSenha !== $confirmarSenha) {
        $erro = 'A nova senha e a confirmação não coincidem.';
    } elseif (strlen($novaSenha) < 6) {
        $erro = 'A nova senha deve ter pelo menos 6 caracteres.';
    } elseif ($novaSenha === $senhaAtual) {
        $erro = 'A nova senha não pode ser igual à senha atual.';
    } else {
        $loginController = new LoginController();
        $sucesso = $loginController->atualizarSenha($username, $senhaAtual, $novaSenha);

        if ($sucesso) {
            header('Location: administracao.php');
            exit;
        } else {
            $erro = 'Não foi possível atualizar a senha. Confirma a senha atual.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alterar Palavra-passe - DiscoGest</title>
    <link href="https://jsdelivr.net" rel="stylesheet">
    <link rel="stylesheet" href="https://jsdelivr.net">
</head>
<body class="bg-light text-dark">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="listagemdiscos.php"><i class="bi bi-disc me-2"></i>DiscoGest</a>
            <div class="d-flex gap-2">
                <a href="listagemdiscos.php" class="btn btn-outline-light btn-sm">Voltar</a>
                <a href="LogOut.php" class="btn btn-light btn-sm text-primary fw-semibold">Sair</a>
            </div>
        </div>
    </nav>

    <div class="container mb-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <?php if (!empty($msg)): ?>
                    <div class="alert alert-info alert-dismissible fade show shadow-sm">
                        <?= htmlspecialchars($msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0 text-primary fw-bold"><i class="bi bi-shield-lock me-2"></i>Alterar Palavra-passe</h5>
                    </div>
                    <div class="card-body p-4">
                        <form id="form-mudar-senha" method="post" action="mudar-senha.php">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Palavra-passe Actual</label>
                                <input type="password" class="form-control campo-senha" name="senha_atual" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Nova Palavra-passe</label>
                                <input type="password" class="form-control campo-senha" name="nova_senha" id="nova_senha" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Confirmar Nova Palavra-passe</label>
                                <input type="password" class="form-control campo-senha" name="confirmar_senha" id="confirmar_senha" required>
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="ver-senhas">
                                <label class="form-check-label small text-muted" for="ver-senhas">
                                    Mostrar palavras-passe
                                </label>
                            </div>

                            <div class="d-flex justify-content-end gap-2 border-top pt-3">
                                <a href="listagemdiscos.php" class="btn btn-secondary">Cancelar</a>
                                <button type="submit" class="btn btn-primary fw-semibold">Actualizar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://jquery.com"></script>
    <script src="https://jsdelivr.net"></script>
    <script>
    $(document).ready(function() {
        $('#ver-senhas').on('change', function() {
            const tipo = $(this).is(':checked') ? 'text' : 'password';
            $('.campo-senha').attr('type', tipo);
        });

        $('#form-mudar-senha').on('submit', function(e) {
            if ($('#nova_senha').val() !== $('#confirmar_senha').val()) {
                e.preventDefault();
                alert('A nova palavra-passe e a confirmação não coincidem.');
            }
        });
    });
    </script>
</body>
</html>
