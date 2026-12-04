<?php
require_once __DIR__ . '/../../model/sessao.php';
require_once __DIR__ . '/../../model/genero.php';
require_once __DIR__ . '/../../controller/loginController.php';
require_once __DIR__ . '/../../controller/logsController.php';
require_once __DIR__ . '/../../controller/generoController.php';
require_once __DIR__ . '/../../model/permissao.php';


$utilizador = Sessao::getUtilizadorLogado();
if (!$utilizador) {
  header('Location: Login.php');
  exit;
}

$podeUsers     = Permissao::pode($utilizador, 'utilizadores');
$podeLogs      = Permissao::pode($utilizador, 'logs');

$generoController = new GeneroController();
$msg = '';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $acao = $_POST['acao'] ?? '';

  if ($acao === 'salvar') {
    $nome = trim($_POST['nome'] ?? '');
    if ($nome === '') {
      $erro = 'O nome do género é obrigatório.';
    } else {
      $novo = $generoController->adicionarGenero(new Genero(null, $nome));
      if ($novo > 0) {
        LogsController::registar('Registou o género: ' . $nome);
      }
      $msg = $novo > 0 ? 'Género adicionado com sucesso.' : 'Erro ao adicionar (já existe?).';
    }
  } elseif ($acao === 'remover') {
    $id = (int)($_POST['sel'] ?? 0);
    if ($id === 0) {
      $erro = 'Seleccione um género.';
    } else {
      $removido = $generoController->removerGenero($id);
      if ($removido) {
        LogsController::registar('Removeu o género ID ' . $id);
      }
      $msg = $removido
        ? 'Género removido.'
        : 'Não foi possível remover (o género está associado a discos).';
    }
  }
}

$generos = $generoController->listarGeneros();

// Pesquisa simples (filtra em memória pelo texto introduzido)
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
  $generos = array_values(array_filter($generos, function ($g) use ($q) {
    $alvo = mb_strtolower($g->getCodigoGenero() . ' ' . $g->getNomeGenero());
    return str_contains($alvo, mb_strtolower($q));
  }));
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Géneros Musicais - DiscoGest</title>
    <link href="https://jsdelivr.net" rel="stylesheet">
    <link rel="stylesheet" href="https://jsdelivr.net">
</head>
<body class="bg-light text-dark">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="listagemdiscos.php"><i class="bi bi-disc me-2"></i>DiscoGest</a>
            <div class="d-flex gap-2">
                <a href="listagemdiscos.php" class="btn btn-outline-light btn-sm">Discos</a>
                <a href="LogOut.php" class="btn btn-light btn-sm text-primary fw-semibold">Sair</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <?php if (!empty($msg)): ?>
            <div class="alert alert-info alert-dismissible fade show shadow-sm">
                <?= htmlspecialchars($msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Formulário de Cadastro -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 text-primary fw-bold">Novo Género</h6>
                    </div>
                    <div class="card-body">
                        <form id="form-genero" method="post" action="generos.php">
                            <input type="hidden" name="acao" value="inserir">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Nome do Género</label>
                                <input type="text" class="form-control" name="nome_genero" id="nome_genero" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-semibold">Guardar</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tabela de Listagem -->
            <div class="col-md-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 text-primary fw-bold">Géneros Registados</h6>
                    </div>
                    <div class="card-body">
                        <form method="post" action="generos.php">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-primary">
                                        <tr>
                                            <th style="width: 40px;"></th>
                                            <th>ID</th>
                                            <th>Nome do Género</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($generos ?? [] as $g): ?>
                                            <tr class="linha-item" style="cursor: pointer;">
                                                <td><input class="form-check-input" type="radio" name="sel" value="<?= $g->getCodigoGenero() ?>"></td>
                                                <td><?= $g->getCodigoGenero() ?></td>
                                                <td class="fw-semibold"><?= htmlspecialchars($g->getNomeGenero()) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="mt-3 pt-3 border-top">
                                <button type="submit" name="acao" value="remover" class="btn btn-outline-danger btn-sm btn-acao">
                                    <i class="bi bi-trash me-1"></i>Remover Seleccionado
                                </button>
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
        $('.linha-item').on('click', function(e) {
            if (!$(e.target).is('input[type="radio"]')) {
                $(this).find('input[type="radio"]').prop('checked', true);
            }
            $('.linha-item').removeClass('table-primary');
            $(this).addClass('table-primary');
        });

        $('.btn-acao').on('click', function(e) {
            if ($('input[name="sel"]:checked').length === 0) {
                e.preventDefault();
                alert('Seleccione um género primeiro.');
            } else if (!confirm('Remover este género?')) {
                e.preventDefault();
            }
        });
    });
    </script>
</body>
</html>
