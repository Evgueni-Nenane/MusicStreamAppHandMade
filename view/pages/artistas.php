<?php
require_once __DIR__ . '/../../model/sessao.php';
require_once __DIR__ . '/../../model/permissao.php';
require_once __DIR__ . '/../../controller/loginController.php';
require_once __DIR__ . '/../../controller/logsController.php';
require_once __DIR__ . '/../../repository/musico.php';
require_once __DIR__ . '/../../repository/cantor.php';
require_once __DIR__ . '/../../repository/compositor.php';
require_once __DIR__ . '/../../repository/instrumento.php';

$utilizador = Sessao::getUtilizadorLogado();
if (!$utilizador) { header('Location: Login.php'); exit; }
$username = $utilizador->getUser_name();
$podeAdicionar = Permissao::pode($utilizador, 'adicionar');
$podeEditar    = Permissao::pode($utilizador, 'editar');
$podeRemover   = Permissao::pode($utilizador, 'remover');
$podeUsers     = Permissao::pode($utilizador, 'utilizadores');
$podeLogs      = Permissao::pode($utilizador, 'logs');

$musicoDAO = new MusicoDAO();
$cantorDAO = new CantorDAO();
$compositorDAO = new CompositorDAO();
$instrDAO = new InstrumentoDAO();

// Botões de acção de uma aba. Cada aba tem o seu formulário (form-musico,
// form-compositor, form-cantor), por isso o Editar envia o rádio seleccionado
// por GET e o Remover abre o modal de confirmação dessa aba.
function acoes($tipo, $podeRemover, $podeEditar, $podeAdicionar)
{
    echo '<div class="table-actions">';
    if ($podeRemover) {
        echo '<label for="m-rem-' . $tipo . '" class="btn btn-secondary btn-sm" style="cursor:pointer; margin:0;">Remover</label>';
    }
    if ($podeEditar) {
        echo '<button type="submit" name="acao" value="editar" formmethod="get" class="btn btn-secondary btn-sm">Editar</button>';
    }
    if ($podeAdicionar) {
        echo '<label for="modal-adicionar-artista-toggle" class="btn btn-primary btn-sm" style="cursor:pointer; margin:0;">Adicionar</label>';
    }
    echo '</div>';
}

/* ---------- Cadastrar / Atualizar / Remover (POST) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $tipo = $_POST['tipo'] ?? '';

    if ($acao === 'cadastrar') {
        if (($bloq = Permissao::bloquear($utilizador, 'adicionar'))) { $msg = $bloq; }
        else {
        $nome     = trim($_POST['nome'] ?? '');
        $apelido  = trim($_POST['apelido'] ?? '');
        $contacto = trim($_POST['contacto'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $id = -1;

        if ($nome === '' || $apelido === '') {
            $msg = 'Preencha pelo menos o nome e o apelido.';
        } elseif ($tipo === 'musico') {
            $id = $musicoDAO->inserir(new Musico(0, $nome, $apelido, [], $contacto, $email));
            if ($id > 0) {
                foreach (($_POST['instrumentos'] ?? []) as $cod) {
                    $instrDAO->inserirRelacaoMusicoInstrumento($id, (int)$cod);
                }
            }
            $msg = $id > 0 ? 'Artista cadastrado.' : 'Erro ao cadastrar.';
        } elseif ($tipo === 'cantor') {
            $id = $cantorDAO->inserir(new Cantor(0, $nome, $apelido, $contacto, $email));
            $msg = $id > 0 ? 'Artista cadastrado.' : 'Erro ao cadastrar.';
        } elseif ($tipo === 'compositor') {
            $id = $compositorDAO->inserir(new Compositor(0, $nome, $apelido, $contacto, $email));
            $msg = $id > 0 ? 'Artista cadastrado.' : 'Erro ao cadastrar.';
        } else {
            $msg = 'Escolha o tipo de artista.';
        }

        if ($id > 0) {
            LogsController::registar('Registou o artista (' . $tipo . '): ' . $nome . ' ' . $apelido);
        }
        }
    }

    if ($acao === 'atualizar') {
        if (($bloq = Permissao::bloquear($utilizador, 'editar'))) { $msg = $bloq; }
        else {
        $id       = (int)($_POST['id'] ?? 0);
        $nome     = trim($_POST['nome'] ?? '');
        $apelido  = trim($_POST['apelido'] ?? '');
        $contacto = trim($_POST['contacto'] ?? '');
        $email    = trim($_POST['email'] ?? '');

        if ($id === 0 || $nome === '' || $apelido === '') {
            $msg = 'Dados inválidos para atualizar.';
        } elseif ($tipo === 'musico') {
            $ok = $musicoDAO->atualizar(new Musico($id, $nome, $apelido, [], $contacto, $email));
            $instrDAO->removerRelacoesPorMusico($id);
            foreach (($_POST['instrumentos'] ?? []) as $cod) {
                $instrDAO->inserirRelacaoMusicoInstrumento($id, (int)$cod);
            }
            $msg = $ok ? 'Músico atualizado.' : 'Sem alterações.';
        } elseif ($tipo === 'cantor') {
            $ok = $cantorDAO->atualizar(new Cantor($id, $nome, $apelido, $contacto, $email));
            $msg = $ok ? 'Cantor atualizado.' : 'Sem alterações.';
        } elseif ($tipo === 'compositor') {
            $ok = $compositorDAO->atualizar(new Compositor($id, $nome, $apelido, $contacto, $email));
            $msg = $ok ? 'Compositor atualizado.' : 'Sem alterações.';
        } else {
            $msg = 'Dados inválidos para atualizar.';
        }
        }
    }

    if ($acao === 'remover') {
        if (($bloq = Permissao::bloquear($utilizador, 'remover'))) { $msg = $bloq; }
        else {
        // Cada aba selecciona pelo seu próprio name; mantém-se o formato antigo "tipo:id".
        $id = (int)($_POST['sel_' . $tipo] ?? 0);
        if ($id === 0) {
            [$tipoAntigo, $idAntigo] = array_pad(explode(':', $_POST['sel'] ?? ''), 2, '');
            if ($tipo === '' && $tipoAntigo !== '') $tipo = $tipoAntigo;
            $id = (int)$idAntigo;
        }
        if ($tipo === 'musico')          $ok = $id > 0 && $musicoDAO->remover($id);
        elseif ($tipo === 'cantor')      $ok = $id > 0 && $cantorDAO->remover($id);
        elseif ($tipo === 'compositor')  $ok = $id > 0 && $compositorDAO->remover($id);
        else                             $ok = false;

        if ($ok) {
            LogsController::registar('Removeu o artista (' . $tipo . ') ID ' . $id);
        }

        $msg = $ok ? 'Artista removido.' : 'Não foi possível remover (seleccione um artista que não esteja em discos).';
        }
    }

    // Volta para a mesma aba depois de gravar (padrão POST-Redirect-GET).
    $aba = ['musico' => 'musicos', 'compositor' => 'compositores', 'cantor' => 'cantores'][$tipo] ?? 'musicos';
    header('Location: artistas.php?tab=' . $aba . '&msg=' . urlencode($msg));
    exit;
}

$msg = $_GET['msg'] ?? '';

/* ---------- Aba visível ---------- */
$tab = $_GET['tab'] ?? 'musicos';
if (!in_array($tab, ['musicos', 'compositores', 'cantores'], true)) $tab = 'musicos';

/* ---------- Botão Editar (GET): carrega o artista seleccionado ---------- */
$ed = null;             // artista a editar
$edTipo = '';           // 'musico' | 'compositor' | 'cantor'
$edInstrumentos = [];   // instrumentos do músico em edição
if (($_GET['acao'] ?? '') === 'editar') {
    $edTipo = $_GET['tipo'] ?? '';
    // fica na aba onde o utilizador estava, mesmo que não tenha seleccionado ninguém
    $tab = ['musico' => 'musicos', 'compositor' => 'compositores', 'cantor' => 'cantores'][$edTipo] ?? $tab;
    $edId = (int)($_GET['sel_' . $edTipo] ?? 0);
    if ($edId === 0) { // compatibilidade com o formato antigo "tipo:id"
        [$tipoAntigo, $idAntigo] = array_pad(explode(':', $_GET['sel'] ?? ''), 2, '');
        if ($edTipo === '' && $tipoAntigo !== '') $edTipo = $tipoAntigo;
        $edId = (int)$idAntigo;
    }
    if ($edId > 0 && $edTipo === 'musico') {
        $ed = $musicoDAO->buscarPorCodigo($edId);
        if ($ed->getCodigoMusico()) {
            foreach ($musicoDAO->buscarInstrumentosDoMusico($edId) as $i) $edInstrumentos[] = $i->getCodigo();
            $tab = 'musicos';
        } else {
            $ed = null;
        }
    } elseif ($edId > 0 && $edTipo === 'compositor') {
        $ed = $compositorDAO->buscarPorCodigo($edId);
        if ($ed->getCodigoCompositor()) $tab = 'compositores';
        else $ed = null;
    } elseif ($edId > 0 && $edTipo === 'cantor') {
        $ed = $cantorDAO->buscarPorCodigo($edId);
        if ($ed->getCodigoCantor()) $tab = 'cantores';
        else $ed = null;
    } else {
        $edTipo = '';
    }
    if (!$ed && $msg === '') $msg = 'Seleccione um artista.';
}
$musicos      = $musicoDAO->listarTodos();
$cantores     = $cantorDAO->listarTodos();
$compositores = $compositorDAO->listarTodos();
$instrumentos = $instrDAO->listarTodos();

/* ---------- Pesquisa simples (filtra em memória as 3 listas) ---------- */
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $qMin = mb_strtolower($q);

    $musicos = array_values(array_filter($musicos, function ($m) use ($qMin, $musicoDAO) {
        $nomesInstr = array_map(fn($i) => $i->getNome(), $musicoDAO->buscarInstrumentosDoMusico($m->getCodigoMusico()));
        $alvo = mb_strtolower(
            $m->getCodigoMusico() . ' ' . $m->getNomeMusico() . ' ' . $m->getApelidoMusico() . ' ' .
            implode(' ', $nomesInstr) . ' ' . $m->getEmailMusico() . ' ' . $m->getContactoMusico()
        );
        return str_contains($alvo, $qMin);
    }));

    $compositores = array_values(array_filter($compositores, function ($c) use ($qMin) {
        $alvo = mb_strtolower(
            $c->getCodigoCompositor() . ' ' . $c->getNomeCompositor() . ' ' . $c->getApelidoCompositor() . ' ' .
            $c->getEmailCompositor() . ' ' . $c->getContactoCompositor()
        );
        return str_contains($alvo, $qMin);
    }));

    $cantores = array_values(array_filter($cantores, function ($c) use ($qMin) {
        $alvo = mb_strtolower(
            $c->getCodigoCantor() . ' ' . $c->getNomeCantor() . ' ' . $c->getApelidoCantor() . ' ' .
            $c->getEmailCantor() . ' ' . $c->getContactoCantor()
        );
        return str_contains($alvo, $qMin);
    }));

    // Se a aba actual ficou sem resultados, abre a primeira que tenha
    if (($_GET['acao'] ?? '') !== 'editar') {
        $listasPorAba = ['musicos' => $musicos, 'compositores' => $compositores, 'cantores' => $cantores];
        if (empty($listasPorAba[$tab])) {
            foreach ($listasPorAba as $nomeAba => $lista) {
                if ($lista) { $tab = $nomeAba; break; }
            }
        }
    }
}

/* ---------- Cabeçalho: foto e perfil do utilizador com sessão ---------- */
$fotoLogado = $utilizador->getFoto();

/* ---------- Campos do modal de edição (normaliza os 3 tipos de artista) ---------- */
$edId = $edNome = $edApelido = $edContacto = $edEmail = '';
if ($ed) {
    if ($edTipo === 'musico') {
        $edId = $ed->getCodigoMusico();
        $edNome = $ed->getNomeMusico();
        $edApelido = $ed->getApelidoMusico();
        $edContacto = $ed->getContactoMusico();
        $edEmail = $ed->getEmailMusico();
    } elseif ($edTipo === 'compositor') {
        $edId = $ed->getCodigoCompositor();
        $edNome = $ed->getNomeCompositor();
        $edApelido = $ed->getApelidoCompositor();
        $edContacto = $ed->getContactoCompositor();
        $edEmail = $ed->getEmailCompositor();
    } else {
        $edId = $ed->getCodigoCantor();
        $edNome = $ed->getNomeCantor();
        $edApelido = $ed->getApelidoCantor();
        $edContacto = $ed->getContactoCantor();
        $edEmail = $ed->getEmailCantor();
    }
}
$edTitulo = ['musico' => 'Músico', 'compositor' => 'Compositor', 'cantor' => 'Cantor'][$edTipo] ?? 'Artista';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artistas - DiscoGest</title>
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

        <!-- Abas de Navegação -->
        <ul class="nav nav-tabs mb-4" id="abasArtistas" role="tablist">
            <li class="nav-item">
                <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-compositores" type="button">Compositores</button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-musicos" type="button">Músicos</button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-cantores" type="button">Cantores</button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- ABA 1: COMPOSITORES -->
            <div class="tab-pane fade show active" id="tab-compositores">
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3"><h6 class="mb-0 text-primary fw-bold">Novo Compositor</h6></div>
                            <div class="card-body">
                                <form method="post" action="artistas.php">
                                    <input type="hidden" name="acao" value="inserir_compositor">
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
                            <div class="card-header bg-white py-3"><h6 class="mb-0 text-primary fw-bold">Compositores Registados</h6></div>
                            <div class="card-body">
                                <form method="post" action="artistas.php">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="table-primary">
                                                <tr><th style="width:40px;"></th><th>ID</th><th>Nome Completo</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($compositores ?? [] as $c): ?>
                                                    <tr class="linha-item" style="cursor:pointer;">
                                                        <td><input class="form-check-input" type="radio" name="sel" value="<?= $c->getCodigoCompositor() ?>"></td>
                                                        <td><?= $c->getCodigoCompositor() ?></td>
                                                        <td class="fw-semibold"><?= htmlspecialchars($c->getNomeCompositor() . ' ' . $c->getApelidoCompositor()) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="mt-3 pt-3 border-top">
                                        <button type="submit" name="acao" value="remover_compositor" class="btn btn-outline-danger btn-sm btn-acao">Remover</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ABA 2: MÚSICOS -->
            <div class="tab-pane fade" id="tab-musicos">
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3"><h6 class="mb-0 text-primary fw-bold">Novo Músico</h6></div>
                            <div class="card-body">
                                <form method="post" action="artistas.php">
                                    <input type="hidden" name="acao" value="inserir_musico">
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
                            <div class="card-header bg-white py-3"><h6 class="mb-0 text-primary fw-bold">Músicos Registados</h6></div>
                            <div class="card-body">
                                <form method="post" action="artistas.php">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="table-primary">
                                                <tr><th style="width:40px;"></th><th>ID</th><th>Nome Completo</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($musicos ?? [] as $m): ?>
                                                    <tr class="linha-item" style="cursor:pointer;">
                                                        <td><input class="form-check-input" type="radio" name="sel" value="<?= $m->getCodigoMusico() ?>"></td>
                                                        <td><?= $m->getCodigoMusico() ?></td>
                                                        <td class="fw-semibold"><?= htmlspecialchars($m->getNomeMusico() . ' ' . $m->getApelidoMusico()) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="mt-3 pt-3 border-top">
                                        <button type="submit" name="acao" value="remover_musico" class="btn btn-outline-danger btn-sm btn-acao">Remover</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

                        <!-- ABA 3: CANTORES -->
            <div class="tab-pane fade" id="tab-cantores">
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3"><h6 class="mb-0 text-primary fw-bold">Novo Cantor</h6></div>
                            <div class="card-body">
                                <form method="post" action="artistas.php">
                                    <input type="hidden" name="acao" value="inserir_cantor">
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
                            <div class="card-header bg-white py-3"><h6 class="mb-0 text-primary fw-bold">Cantores Registados</h6></div>
                            <div class="card-body">
                                <form method="post" action="artistas.php">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="table-primary">
                                                <tr><th style="width:40px;"></th><th>ID</th><th>Nome Completo</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($cantores ?? [] as $c): ?>
                                                    <tr class="linha-item" style="cursor:pointer;">
                                                        <td><input class="form-check-input" type="radio" name="sel" value="<?= $c->getCodigoCantor() ?>"></td>
                                                        <td><?= $c->getCodigoCantor() ?></td>
                                                        <td class="fw-semibold"><?= htmlspecialchars($c->getNomeCantor() . ' ' . $c->getApelidoCantor()) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="mt-3 pt-3 border-top">
                                        <button type="submit" name="acao" value="remover_cantor" class="btn btn-outline-danger btn-sm btn-acao">Remover</button>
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
                alert('Seleccione um artista primeiro.');
            } else if (!confirm('Remover este registo?')) {
                e.preventDefault();
            }
        });
    });
    </script>
</body>
</html>


            