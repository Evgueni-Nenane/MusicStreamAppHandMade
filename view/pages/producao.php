<?php
require_once __DIR__ . '/../../model/sessao.php';
require_once __DIR__ . '/../../model/permissao.php';
require_once __DIR__ . '/../../controller/loginController.php';
require_once __DIR__ . '/../../controller/logsController.php';
require_once __DIR__ . '/../../controller/produtorController.php';
require_once __DIR__ . '/../../controller/gravadoraController.php';
require_once __DIR__ . '/../../controller/editoraController.php';
require_once __DIR__ . '/../../model/produtor.php';
require_once __DIR__ . '/../../model/gravadora.php';
require_once __DIR__ . '/../../model/editora.php';

$utilizador = Sessao::getUtilizadorLogado();
if (!$utilizador) { header('Location: Login.php'); exit; }
$podeAdicionar = Permissao::pode($utilizador, 'adicionar');
$podeEditar    = Permissao::pode($utilizador, 'editar');
$podeRemover   = Permissao::pode($utilizador, 'remover');
$podeUsers     = Permissao::pode($utilizador, 'utilizadores');
$podeLogs      = Permissao::pode($utilizador, 'logs');

$prodController = new ProdutorController();
$gravController = new GravadoraController();
$editController = new EditoraController();

$msg = '';
$edProd = $edGrav = $edEdit = null;

/* ---------- Acções (POST) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = $_POST['tipo'] ?? '';
    $acao = $_POST['acao'] ?? '';

    // Níveis de acesso: adicionar / editar(atualizar) / remover.
    $permissaoPedido = $acao === 'adicionar' ? 'adicionar'
        : ($acao === 'atualizar' ? 'editar'
        : ($acao === 'remover' ? 'remover' : ''));
    if ($permissaoPedido === '' || ($bloq = Permissao::bloquear($utilizador, $permissaoPedido))) {
        $msg = $permissaoPedido === '' ? 'Acção inválida.' : $bloq;
    } elseif ($tipo === 'produtor') {
        if ($acao === 'adicionar') {
            $novo = $prodController->cadastrarProdutor(new Produtor(
                null, trim($_POST['nome'] ?? ''), trim($_POST['apelido'] ?? ''),
                trim($_POST['contacto'] ?? ''), trim($_POST['email'] ?? '')
            ));
            if ($novo > 0) {
                LogsController::registar('Registou o produtor: ' . trim($_POST['nome'] ?? '') . ' ' . trim($_POST['apelido'] ?? ''));
            }
            $msg = $novo > 0 ? 'Produtor adicionado.' : 'Erro ao adicionar produtor.';
        } elseif ($acao === 'atualizar') {
            $p = new Produtor(
                (int)$_POST['id'], trim($_POST['nome'] ?? ''), trim($_POST['apelido'] ?? ''),
                trim($_POST['contacto'] ?? ''), trim($_POST['email'] ?? '')
            );
            $msg = $prodController->atualizarProdutor($p) ? 'Produtor atualizado.' : 'Sem alterações.';
        } elseif ($acao === 'remover') {
            $id = (int)($_POST['sel'] ?? 0);
            $removido = $id > 0 && $prodController->removerProdutor($id);
            if ($removido) {
                LogsController::registar('Removeu o produtor ID ' . $id);
            }
            $msg = $removido
                ? 'Produtor removido.'
                : 'Seleccione um produtor que não esteja em discos.';
        }
    } elseif ($tipo === 'gravadora') {
        if ($acao === 'adicionar') {
            $novo = $gravController->cadastrarGravadora(new Gravadora(
                null, trim($_POST['nome'] ?? ''), trim($_POST['contacto'] ?? ''),
                trim($_POST['endereco'] ?? ''), trim($_POST['email'] ?? '')
            ));
            if ($novo > 0) {
                LogsController::registar('Registou a gravadora: ' . trim($_POST['nome'] ?? ''));
            }
            $msg = $novo > 0 ? 'Gravadora adicionada.' : 'Erro ao adicionar gravadora.';
        } elseif ($acao === 'atualizar') {
            $g = new Gravadora(
                (int)$_POST['id'], trim($_POST['nome'] ?? ''), trim($_POST['contacto'] ?? ''),
                trim($_POST['endereco'] ?? ''), trim($_POST['email'] ?? '')
            );
            $msg = $gravController->atualizarGravadora($g) ? 'Gravadora atualizada.' : 'Sem alterações.';
        } elseif ($acao === 'remover') {
            $id = (int)($_POST['sel'] ?? 0);
            $removido = $id > 0 && $gravController->removerGravadora($id);
            if ($removido) {
                LogsController::registar('Removeu a gravadora ID ' . $id);
            }
            $msg = $removido
                ? 'Gravadora removida.'
                : 'Seleccione uma gravadora que não esteja em discos.';
        }
    } elseif ($tipo === 'editora') {
        if ($acao === 'adicionar') {
            $novo = $editController->cadastrarEditora(new Editora(
                null, trim($_POST['nome'] ?? ''), trim($_POST['contacto'] ?? ''),
                trim($_POST['email'] ?? ''), trim($_POST['endereco'] ?? '')
            ));
            if ($novo > 0) {
                LogsController::registar('Registou a editora: ' . trim($_POST['nome'] ?? ''));
            }
            $msg = $novo > 0 ? 'Editora adicionada.' : 'Erro ao adicionar editora.';
        } elseif ($acao === 'atualizar') {
            $e = new Editora(
                (int)$_POST['id'], trim($_POST['nome'] ?? ''), trim($_POST['contacto'] ?? ''),
                trim($_POST['email'] ?? ''), trim($_POST['endereco'] ?? '')
            );
            $msg = $editController->atualizarEditora($e) ? 'Editora atualizada.' : 'Sem alterações.';
        } elseif ($acao === 'remover') {
            $id = (int)($_POST['sel'] ?? 0);
            $removido = $id > 0 && $editController->removerEditora($id);
            if ($removido) {
                LogsController::registar('Removeu a editora ID ' . $id);
            }
            $msg = $removido
                ? 'Editora removida.'
                : 'Seleccione uma editora que não esteja em discos.';
        } else {
            $msg = 'Tipo inválido.';
        }
    }

    header('Location: producao.php?msg=' . urlencode($msg));
    exit;
}

$msg = $_GET['msg'] ?? '';

/* ---------- Abrir o modal de edição preenchido ---------- */
$tab = 'prod';
if (($_GET['acao'] ?? '') === 'editar') {
    $sel  = (int)($_GET['sel'] ?? 0);
    $tipo = $_GET['tipo'] ?? '';

    if ($tipo === 'produtor') {
        $edProd = $prodController->buscarPorCodigo($sel);
        $tab = 'prod';
    } elseif ($tipo === 'gravadora') {
        $edGrav = $gravController->buscarPorCodigo($sel);
        $tab = 'grav';
    } elseif ($tipo === 'editora') {
        $edEdit = $editController->buscarPorCodigo($sel);
        $tab = 'edit';
    }
    if (!$edProd && !$edGrav && !$edEdit) $msg = 'Seleccione um registo para editar.';
}

$produtores = $prodController->listarProdutor();
$gravadoras = $gravController->listarGravadoras();
$editoras   = $editController->listarEditoras();

// Pesquisa simples (filtra em memória as 3 listas pelo texto introduzido)
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $qMin = mb_strtolower($q);

    $produtores = array_values(array_filter($produtores, function ($p) use ($qMin) {
        $alvo = mb_strtolower(
            $p->getCodigoProdutor() . ' ' . $p->getNomeCompleto() . ' ' .
            $p->getContactoProdutor() . ' ' . $p->getEmailProdutor()
        );
        return str_contains($alvo, $qMin);
    }));

    $gravadoras = array_values(array_filter($gravadoras, function ($g) use ($qMin) {
        $alvo = mb_strtolower(
            $g->getCodigoGravadora() . ' ' . $g->getNomeGravadora() . ' ' .
            $g->getContactoGravadora() . ' ' . $g->getEmailGravadora() . ' ' .
            $g->getEnderecoGravadora()
        );
        return str_contains($alvo, $qMin);
    }));

    $editoras = array_values(array_filter($editoras, function ($e) use ($qMin) {
        $alvo = mb_strtolower(
            $e->getCodigoEditora() . ' ' . $e->getNomeEditora() . ' ' .
            $e->getContactoEditora() . ' ' . $e->getEmailEditora() . ' ' .
            $e->getEndereco()
        );
        return str_contains($alvo, $qMin);
    }));

    // Abre automaticamente a primeira aba que tenha resultados
    if (($_GET['acao'] ?? '') !== 'editar') {
        if ($produtores)      $tab = 'prod';
        elseif ($gravadoras)  $tab = 'grav';
        elseif ($editoras)    $tab = 'edit';
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produção - DiscoGest</title>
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

    <div class="container mb-5">
        <?php if (!empty($msg)): ?>
            <div class="alert alert-info alert-dismissible fade show shadow-sm">
                <?= htmlspecialchars($msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <ul class="nav nav-tabs mb-4" id="abasProducao" role="tablist">
            <li class="nav-item">
                <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-editoras" type="button">Editoras</button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-gravadoras" type="button">Gravadoras</button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-produtores" type="button">Produtores</button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- ABA 1: EDITORAS -->
            <div class="tab-pane fade show active" id="tab-editoras">
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3"><h6 class="mb-0 text-primary fw-bold">Nova Editora</h6></div>
                            <div class="card-body">
                                <form method="post" action="producao.php">
                                    <input type="hidden" name="acao" value="inserir_editora">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Nome da Editora</label>
                                        <input type="text" class="form-control" name="nome" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100 fw-semibold">Guardar</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3"><h6 class="mb-0 text-primary fw-bold">Editoras Registadas</h6></div>
                            <div class="card-body">
                                <form method="post" action="producao.php">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="table-primary">
                                                <tr><th style="width:40px;"></th><th>ID</th><th>Nome</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($editoras ?? [] as $e): ?>
                                                    <tr class="linha-item" style="cursor:pointer;">
                                                        <td><input class="form-check-input" type="radio" name="sel" value="<?= $e->getCodigoEditora() ?>"></td>
                                                        <td><?= $e->getCodigoEditora() ?></td>
                                                        <td class="fw-semibold"><?= htmlspecialchars($e->getNomeEditora()) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="mt-3 pt-3 border-top">
                                        <button type="submit" name="acao" value="remover_editora" class="btn btn-outline-danger btn-sm btn-acao">Remover</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ABA 2: GRAVADORAS -->
            <div class="tab-pane fade" id="tab-gravadoras">
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3"><h6 class="mb-0 text-primary fw-bold">Nova Gravadora</h6></div>
                            <div class="card-body">
                                <form method="post" action="producao.php">
                                    <input type="hidden" name="acao" value="inserir_gravadora">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Nome da Gravadora</label>
                                        <input type="text" class="form-control" name="nome" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100 fw-semibold">Guardar</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3"><h6 class="mb-0 text-primary fw-bold">Gravadoras Registadas</h6></div>
                            <div class="card-body">
                                <form method="post" action="producao.php">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="table-primary">
                                                <tr><th style="width:40px;"></th><th>ID</th><th>Nome</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($gravadoras ?? [] as $g): ?>
                                                    <tr class="linha-item" style="cursor:pointer;">
                                                        <td><input class="form-check-input" type="radio" name="sel" value="<?= $g->getCodigoGravadora() ?>"></td>
                                                        <td><?= $g->getCodigoGravadora() ?></td>
                                                        <td class="fw-semibold"><?= htmlspecialchars($g->getNomeGravadora()) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="mt-3 pt-3 border-top">
                                        <button type="submit" name="acao" value="remover_gravadora" class="btn btn-outline-danger btn-sm btn-acao">Remover</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

                        <!-- ABA 3: PRODUTORES -->
            <div class="tab-pane fade" id="tab-produtores">
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3"><h6 class="mb-0 text-primary fw-bold">Novo Produtor</h6></div>
                            <div class="card-body">
                                <form method="post" action="producao.php">
                                    <input type="hidden" name="acao" value="inserir_produtor">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Nome</label>
                                        <input type="text" class="form-control" name="nome" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Apelido</label>
                                        <input type="text" class="form-control" name="apelido" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100 fw-semibold">Guardar</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3"><h6 class="mb-0 text-primary fw-bold">Produtores Registados</h6></div>
                            <div class="card-body">
                                <form method="post" action="producao.php">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="table-primary">
                                                <tr><th style="width:40px;"></th><th>ID</th><th>Nome Completo</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($produtores ?? [] as $p): ?>
                                                    <tr class="linha-item" style="cursor:pointer;">
                                                        <td><input class="form-check-input" type="radio" name="sel" value="<?= $p->getCodigoProdutor() ?>"></td>
                                                        <td><?= $p->getCodigoProdutor() ?></td>
                                                        <td class="fw-semibold"><?= htmlspecialchars($p->getNomeProdutor() . ' ' . $p->getApelidoProdutor()) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="mt-3 pt-3 border-top">
                                        <button type="submit" name="acao" value="remover_produtor" class="btn btn-outline-danger btn-sm btn-acao">Remover</button>
                                    </div>
                                </form>
                            </div>
                        </div>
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
            const tabela = $(this).closest('table');
            if (!$(e.target).is('input[type="radio"]')) {
                $(this).find('input[type="radio"]').prop('checked', true);
            }
            tabela.find('.linha-item').removeClass('table-primary');
            $(this).addClass('table-primary');
        });

        $('.btn-acao').on('click', function(e) {
            const form = $(this).closest('form');
            if (form.find('input[name="sel"]:checked').length === 0) {
                e.preventDefault();
                alert('Seleccione um item primeiro.');
            } else if (!confirm('Remover este registo?')) {
                e.preventDefault();
            }
        });
    });
    </script>
</body>
</html>

