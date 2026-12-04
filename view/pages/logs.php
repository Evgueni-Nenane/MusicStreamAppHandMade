<?php
require_once __DIR__ . '/../../model/sessao.php';
require_once __DIR__ . '/../../model/permissao.php';
require_once __DIR__ . '/../../controller/loginController.php';
require_once __DIR__ . '/../../controller/logsController.php';

$utilizador = Sessao::getUtilizadorLogado();
if (!$utilizador) { header('Location: Login.php'); exit; }

// Auditoria: só Administrador e Auditor vêem os logs.
if (!Permissao::pode($utilizador, 'logs')) {
    header('Location: listagemdiscos.php');
    exit;
}
$podeUsers = Permissao::pode($utilizador, 'utilizadores');
$podeLogs  = true;

$logsController = new LogsController();
$logs = $logsController->listarLogs();

// Pesquisa simples (filtra em memória pelo texto introduzido)
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $logs = array_filter($logs, function ($l) use ($q) {
        $alvo = strtolower(
            $l->getCodigo() . ' ' . $l->getNome() . ' ' . $l->getApelido() . ' ' .
            $l->getEmail() . ' ' . $l->getPerfil() . ' ' . $l->getAccao() . ' ' . $l->getDataHora()
        );
        return str_contains($alvo, strtolower($q));
    });
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logs do Sistema - DiscoGest</title>
    <link href="https://jsdelivr.net" rel="stylesheet">
    <link rel="stylesheet" href="https://jsdelivr.net">
</head>
<body class="bg-light text-dark">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="listagemdiscos.php"><i class="bi bi-disc me-2"></i>DiscoGest</a>
            <div class="d-flex gap-2">
                <a href="listagemdiscos.php" class="btn btn-outline-light btn-sm">Discos</a>
                <a href="administracao.php" class="btn btn-outline-light btn-sm">Utilizadores</a>
                <a href="LogOut.php" class="btn btn-light btn-sm text-primary fw-semibold">Sair</a>
            </div>
        </div>
    </nav>

    <div class="container mb-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="mb-0 text-primary fw-bold">Registo de Actividades (Logs)</h5>
                <div class="input-group input-group-sm" style="max-width: 280px;">
                    <span class="input-group-text bg-light text-primary"><i class="bi bi-search"></i></span>
                    <input type="text" id="pesquisa-log" class="form-control" placeholder="Filtrar logs...">
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0" id="tabela-logs">
                        <thead class="table-primary">
                            <tr>
                                <th>ID</th>
                                <th>Utilizador</th>
                                <th>Acção</th>
                                <th>Data / Hora</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs ?? [] as $l): ?>
                                <tr>
                                    <td><?= $l->getId() ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($l->getUtilizador()) ?></td>
                                    <td><?= htmlspecialchars($l->getAcao()) ?></td>
                                    <td class="text-muted small"><?= htmlspecialchars($l->getDataHora()) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://jquery.com"></script>
    <script src="https://jsdelivr.net"></script>
    <script>
    $(document).ready(function() {
        $('#pesquisa-log').on('keyup', function() {
            const termo = $(this).val().toLowerCase();
            $('#tabela-logs tbody tr').filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(termo) > -1);
            });
        });
    });
    </script>
</body>
</html>
