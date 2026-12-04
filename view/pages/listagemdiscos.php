<?php
require_once __DIR__ . '/../../model/sessao.php';
require_once __DIR__ . '/../../model/permissao.php';
require_once __DIR__ . '/../../controller/loginController.php';
require_once __DIR__ . '/../../controller/utilizadorController.php';
require_once __DIR__ . '/../../repository/disco.php';
require_once __DIR__ . '/../../repository/faixa.php';
require_once __DIR__ . '/../../repository/generorepository.php';
require_once __DIR__ . '/../../repository/compositor.php';
require_once __DIR__ . '/../../repository/musico.php';
require_once __DIR__ . '/../../repository/cantor.php';

//----------------- Verificar sessão e permissões -----------------//
$utilizador = Sessao::getUtilizadorLogado();
if (!$utilizador) {
    header('Location: Login.php');
    exit;
}

//----------------- Verificar permissões -----------------//
$podeAdicionar = Permissao::pode($utilizador, 'adicionar');
$podeEditar    = Permissao::pode($utilizador, 'editar');
$podeRemover   = Permissao::pode($utilizador, 'remover');
$podeUsers     = Permissao::pode($utilizador, 'utilizadores');
$podeLogs      = Permissao::pode($utilizador, 'logs');

//----------------- Instanciar DAOs -----------------//
// Instanciar DAOs. para cada entidade, cria-se uma instância do DAO correspondente.com o objetivo de interagir com o banco de dados e realizar operações CRUD para cada entidade.
$discoDAO      = new DiscoDAO();
$faixaDAO      = new FaixaDAO();
$generoDAO     = new GeneroDAO();
$compositorDAO = new CompositorDAO();
$musicoDAO     = new MusicoDAO();
$cantorDAO     = new CantorDAO();

//----------------- Variáveis de estado -----------------//
// Variáveis de estado para controlar a exibição de mensagens, detalhes do disco, edição de discos e faixas, e listas de participantes.
$msg = '';
$det = null;
$edF = null;
$edFDisco = 0;
$edFComp = $edFMus = $edFCant = [];

/* ---------- Acções (POST) ---------- */
// O bloco de código a seguir lida com as ações enviadas via POST, como remover discos, atualizar discos, adicionar faixas, atualizar faixas e remover faixas. 
//Ele verifica as permissões do usuário antes de executar cada ação e define mensagens de sucesso ou erro conforme necessário.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    //se a ação for 'remover', verifica se o usuário tem permissão para remover discos. Se tiver, tenta remover o disco selecionado e define uma mensagem de sucesso ou erro.
    if ($acao === 'remover') {
        if (($bloq = Permissao::bloquear($utilizador, 'remover'))) {
            $msg = $bloq;
        } else {
            $id = (int)($_POST['sel'] ?? 0);
            if ($id > 0) {
                $removido = $discoDAO->remover($id);
                $msg = $removido ? 'Disco removido.' : 'Erro ao remover o disco.';
            } else {
                $msg = 'Seleccione um disco.';
            }
        }
    }

    //se a ação for 'atualizar', verifica se o usuário tem permissão para editar discos. Se tiver, atualiza os detalhes do disco selecionado e suas relações de gênero, definindo uma mensagem de sucesso.
    if ($acao === 'atualizar') {
        if (($bloq = Permissao::bloquear($utilizador, 'editar'))) {
            $msg = $bloq;
        } else {// Atualizar disco, incluindo título, preço, ano de edição e relações de gênero.
            $id = (int)$_POST['id'];
            $discoDAO->atualizar(new DiscoCompacto(
                $id,
                trim($_POST['titulo']),
                (float)$_POST['preco'],
                (int)substr($_POST['ano_edicao'], 0, 4),
                [],
                [],
                [],
                [],
                [],
                [],
                [],
                null,
                []
            ));

            // Remover relações de gênero existentes e inserir novas relações com base nos gêneros selecionados no formulário.
            $generoDAO->removerRelacoesPorDisco($id);
            foreach (($_POST['generos'] ?? []) as $g) {
                $generoDAO->inserirRelacaoGeneroDisco($id, (int)$g);
            }
            $msg = 'Disco atualizado.';
        }
    }

    //se a ação for 'addfaixa', verifica se o usuário tem permissão para adicionar faixas. Se tiver, adiciona uma nova faixa ao disco selecionado e define uma mensagem de sucesso ou erro.
    if ($acao === 'addfaixa') {
        if (($bloq = Permissao::bloquear($utilizador, 'adicionar'))) {
            $msg = $bloq;
        } else {
            $id  = (int)$_POST['id'];
            $dur = sprintf('%02d:%02d', (int)$_POST['min'], (int)$_POST['seg']);
            $num = count($faixaDAO->listarPorCodigo($id)) + 1;

            $idFaixa = $faixaDAO->inserir(
                new Faixa(trim($_POST['nome']), trim($_POST['artista']), $dur, $num),
                $id
            );

            //se a faixa foi adicionada com sucesso, ha um loop para inserir as relações de compositores, músicos e cantores associados à faixa recém-adicionada.
            if ($idFaixa > 0) {
                foreach (($_POST['compositores'] ?? []) as $c) {
                    $faixaDAO->InserRelacaoCompositor($idFaixa, (int)$c);
                }
                foreach (($_POST['musicos'] ?? []) as $m) {
                    $faixaDAO->InserRelacaoMusico($idFaixa, (int)$m);
                }
                foreach (($_POST['cantores'] ?? []) as $c) {
                    $faixaDAO->InserRelacaoCantor($idFaixa, (int)$c);
                }
                $msg = 'Faixa adicionada.';
            } else {
                $msg = 'Erro ao adicionar a faixa.';
            }
        }
    }

    //se a ação for 'atualizarfaixa', verifica se o usuário tem permissão para editar faixas. Se tiver, atualiza os detalhes da faixa selecionada e suas relações de compositores, músicos e cantores, definindo uma mensagem de sucesso.
    if ($acao === 'atualizarfaixa') {
        if (($bloq = Permissao::bloquear($utilizador, 'editar'))) {
            $msg = $bloq;
        } else {// Atualizar faixa, incluindo nome, artista principal, duração e relações de compositores, músicos e cantores.
            $id  = (int)$_POST['id'];
            $f   = (int)$_POST['id_faixa'];
            $dur = sprintf('%02d:%02d', (int)$_POST['min'], (int)$_POST['seg']);

            // Atualiza a faixa com os novos dados fornecidos no formulário.
            $faixaDAO->atualizar(
                new Faixa(trim($_POST['nome']), trim($_POST['artista']), $dur, (int)$_POST['num']),
                $f
            );

            // Obtém as listas de compositores, músicos e cantores selecionados no formulário e converte os valores para inteiros.
            // Em seguida, compara essas listas com as relações atuais da faixa no banco de dados para determinar quais relações precisam ser removidas ou adicionadas.
            $novosComp = array_map('intval', $_POST['compositores'] ?? []);
            $novosMus  = array_map('intval', $_POST['musicos'] ?? []);
            $novosCant = array_map('intval', $_POST['cantores'] ?? []);

            // separa as relações atuais da faixa em arrays separados para compositores, músicos e cantores.para cada tipo de relação, 
            // //ele percorre as relações atuais da faixa no banco de dados e armazena os códigos correspondentes em arrays separados.
            $atualComp = $atualMus = $atualCant = [];
            foreach ($faixaDAO->listarCompositoresPorFaixa($f) as $c) {
                $atualComp[] = $c->getCodigoCompositor();
            }
            // loop para obter os músicos associados à faixa atual e armazenar seus códigos em um array separado.
            foreach ($faixaDAO->listarMusicosPorFaixa($f) as $m) {
                $atualMus[] = $m->getCodigoMusico();
            }
            foreach ($faixaDAO->listarCantoresPorFaixa($f) as $c) {
                $atualCant[] = $c->getCodigoCantor();
            }

            // Compara as listas de relações atuais e novas para determinar quais relações precisam ser removidas ou adicionadas.
            // //array_diff() é usado para encontrar os elementos que estão presentes em uma lista, mas não na outra.
            foreach (array_diff($atualComp, $novosComp) as $c) {
                $faixaDAO->removerCompositor($f, $c);
            }

            
            foreach (array_diff($atualMus, $novosMus) as $m) {
                $faixaDAO->removerMusico($f, $m);
            }

            //
            foreach (array_diff($atualCant, $novosCant) as $c) {
                $faixaDAO->removerCantor($f, $c);
            }
            foreach (array_diff($novosComp, $atualComp) as $c) {
                $faixaDAO->InserRelacaoCompositor($f, $c);
            }
            foreach (array_diff($novosMus, $atualMus) as $m) {
                $faixaDAO->InserRelacaoMusico($f, $m);
            }
            foreach (array_diff($novosCant, $atualCant) as $c) {
                $faixaDAO->InserRelacaoCantor($f, $c);
            }

            $msg = 'Faixa atualizada.';
            $det = $discoDAO->buscarPorCodigo($id);
        }
    }

    if ($acao === 'removerfaixa') {
        if (($bloq = Permissao::bloquear($utilizador, 'remover'))) {
            $msg = $bloq;
        } else {
            $id = (int)$_POST['id'];
            $f  = (int)($_POST['sel_faixa'] ?? 0);
            if ($f === 0) {
                $msg = 'Seleccione uma faixa.';
            } else {
                foreach ($faixaDAO->listarCompositoresPorFaixa($f) as $c) {
                    $faixaDAO->removerCompositor($f, $c->getCodigoCompositor());
                }
                foreach ($faixaDAO->listarMusicosPorFaixa($f) as $m) {
                    $faixaDAO->removerMusico($f, $m->getCodigoMusico());
                }
                foreach ($faixaDAO->listarCantoresPorFaixa($f) as $c) {
                    $faixaDAO->removerCantor($f, $c->getCodigoCantor());
                }
                $msg = $faixaDAO->remover($f) ? 'Faixa removida.' : 'Não foi possível remover a faixa.';
            }
            $det = $discoDAO->buscarPorCodigo($id);
        }
    }
}

/* ---------- Botões Editar / Adicionar Faixas / Ver Detalhes / Editar Faixa (GET) ---------- */
$ed = null;
$fx = null;
$acaoGet = $_GET['acao'] ?? '';

//
if ($acaoGet !== '') {
    $d = $discoDAO->buscarPorCodigo((int)($_GET['sel'] ?? 0));

    if ($acaoGet === 'editarfaixa') {
        $edFDisco = (int)($_GET['id'] ?? 0);
        $fId = (int)($_GET['sel_faixa'] ?? 0);
        if ($fId > 0) {
            $edF = $faixaDAO->listarFaixaPorCodigo($fId);
            if ($edFDisco === 0 && $edF && method_exists($edF, 'getIdDisco')) {
                $edFDisco = (int)$edF->getIdDisco();
            }
            foreach ($faixaDAO->listarCompositoresPorFaixa($fId) as $c) {
                $edFComp[] = $c->getCodigoCompositor();
            }
            foreach ($faixaDAO->listarMusicosPorFaixa($fId) as $m) {
                $edFMus[] = $m->getCodigoMusico();
            }
            foreach ($faixaDAO->listarCantoresPorFaixa($fId) as $c) {
                $edFCant[] = $c->getCodigoCantor();
            }
        }
        $det = $edFDisco > 0 ? $discoDAO->buscarPorCodigo($edFDisco) : null;
        if (!$edF && $msg === '') {
            $msg = 'Seleccione uma faixa.';
        }
    } elseif (!$d) {
        if ($msg === '') {
            $msg = 'Seleccione um disco.';
        }
    } elseif ($acaoGet === 'editar') {
        $ed = $d;
    } elseif ($acaoGet === 'faixas') {
        $fx = $d;
    } elseif ($acaoGet === 'detalhes') {
        $det = $d;
    }
}

$discos = $discoDAO->listarTodos();
$todosGeneros = $generoDAO->listarTodos();

$utilizadorController = new UtilizadorController();
$fotoLogado = $utilizador->getFoto();

function h($v)
{
    return htmlspecialchars((string)$v);
}

function nomes($lista, $g1, $g2)
{
    $r = [];
    foreach ($lista as $p) {
        $r[] = $p->$g1() . ' ' . $p->$g2();
    }
    return implode(', ', $r);
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listagem de Discos - PirateSpotify</title>
    <link href="https://jsdelivr.net" rel="stylesheet">
    <link rel="stylesheet" href="https://jsdelivr.net">
</head>
<body class="bg-light text-dark">

    <!-- Barra Superior (Navbar) -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="listagemdiscos.php">
                <i class="bi bi-disc me-2"></i>DiscoGest
            </a>
            <div class="d-flex align-items-center gap-3 text-white">
                <?php if ($podeUsers): ?>
                    <a href="utilizadores.php" class="btn btn-outline-light btn-sm">Utilizadores</a>
                <?php endif; ?>
                <?php if ($podeLogs): ?>
                    <a href="logs.php" class="btn btn-outline-light btn-sm">Logs</a>
                <?php endif; ?>
                <a href="LogOut.php" class="btn btn-light btn-sm text-primary fw-semibold">Sair</a>
            </div>
        </div>
    </nav>

    <!-- Conteúdo Principal -->
    <div class="container">
        
        <!-- Alertas de Feedback -->
        <?php if ($msg !== ''): ?>
            <div class="alert alert-info alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-info-circle me-2"></i><?= h($msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        <?php endif; ?>

        <!-- Cartão da Tabela Principal -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 text-primary fw-bold">Catálogo de Discos</h5>
                <?php if ($podeAdicionar): ?>
                    <a href="cadastrodisco.php" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg me-1"></i>Novo Disco
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <form id="form-discos" method="post" action="listagemdiscos.php">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="tabela-discos">
                            <thead class="table-primary">
                                <tr>
                                    <th style="width: 40px;"></th>
                                    <th>Título</th>
                                    <th>Género</th>
                                    <th>Preço</th>
                                    <th>Ano Edição</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($discos as $d): ?>
                                    <tr class="linha-disco" style="cursor: pointer;">
                                        <td>
                                            <input class="form-check-input" type="radio" name="sel" value="<?= $d->getCodigoDisco() ?>">
                                        </td>
                                        <td class="fw-semibold"><?= h($d->getTitulo()) ?></td>
                                        <td><span class="badge bg-info text-dark"><?= h($d->getGeneroMusicalTxt()) ?></span></td>
                                        <td><?= number_format($d->getPreco(), 2, ',', '.') ?> MT</td>
                                        <td><?= h($d->getAnoEdicao()) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Botões de Ação -->
                    <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                        <?php if ($podeRemover): ?>
                            <button class="btn btn-outline-danger btn-sm btn-acao" type="submit" name="acao" value="remover" id="btn-remover">
                                <i class="bi bi-trash me-1"></i>Remover
                            </button>
                        <?php endif; ?>

                        <?php if ($podeAdicionar): ?>
                            <button class="btn btn-outline-primary btn-sm btn-acao" type="submit" name="acao" value="faixas" formmethod="get">
                                <i class="bi bi-music-note-plus me-1"></i>Adicionar Faixas
                            </button>
                        <?php endif; ?>

                        <?php if ($podeEditar): ?>
                            <button class="btn btn-outline-primary btn-sm btn-acao" type="submit" name="acao" value="editar" formmethod="get">
                                <i class="bi bi-pencil me-1"></i>Editar
                            </button>
                        <?php endif; ?>

                        <button class="btn btn-primary btn-sm btn-acao" type="submit" name="acao" value="detalhes" formmethod="get">
                            <i class="bi bi-eye me-1"></i>Ver Detalhes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- MODAL 1: EDITAR DISCO                      -->
    <!-- ========================================== -->
    <div class="modal fade" id="modalEditarDisco" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Editar Disco</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <?php
                $generosDoDisco = [];
                if ($ed) {
                    foreach ($generoDAO->listarPorDisco($ed->getCodigoDisco()) as $g) {
                        $generosDoDisco[] = $g->getCodigoGenero();
                    }
                }
                ?>
                <form method="post" action="listagemdiscos.php">
                    <input type="hidden" name="acao" value="atualizar">
                    <input type="hidden" name="id" value="<?= $ed ? $ed->getCodigoDisco() : '' ?>">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold">Título</label>
                                <input type="text" class="form-control" name="titulo" required value="<?= h($ed ? $ed->getTitulo() : '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Preço (MT)</label>
                                <input type="number" class="form-control" name="preco" min="0" step="0.01" value="<?= $ed ? $ed->getPreco() : '' ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Data de Edição</label>
                                <input type="date" class="form-control" name="ano_edicao" required value="<?= $ed ? $ed->getAnoEdicao() . '-01-01' : '' ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Géneros</label>
                                <div class="border rounded p-2 bg-light" style="max-height:140px; overflow-y:auto;">
                                    <?php foreach ($generoDAO->listarTodos() as $g): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="generos[]" id="eg<?= $g->getCodigoGenero() ?>" value="<?= $g->getCodigoGenero() ?>"
                                                <?= in_array($g->getCodigoGenero(), $generosDoDisco) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="eg<?= $g->getCodigoGenero() ?>"><?= h($g->getNomeGenero()) ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button class="btn btn-primary" type="submit">Salvar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

       <!-- ========================================== -->
    <!-- MODAL 2: ADICIONAR FAIXA                   -->
    <!-- ========================================== -->
    <div class="modal fade" id="modalAdicionarFaixa" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Nova Faixa<?= $fx ? ' — ' . h($fx->getTitulo()) : '' ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" action="listagemdiscos.php">
                    <input type="hidden" name="acao" value="addfaixa">
                    <input type="hidden" name="id" value="<?= $fx ? $fx->getCodigoDisco() : '' ?>">
                    <div class="modal-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-5">
                                <label class="form-label fw-semibold">Nome da Faixa</label>
                                <input type="text" class="form-control" name="nome" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Artista Principal</label>
                                <input type="text" class="form-control" name="artista" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Duração (mm:ss)</label>
                                <div class="input-group">
                                    <input type="number" class="form-control text-center" name="min" min="0" max="99" value="0">
                                    <span class="input-group-text">:</span>
                                    <input type="number" class="form-control text-center" name="seg" min="0" max="59" value="0">
                                </div>
                            </div>
                        </div>

                        <h6 class="text-primary border-bottom pb-2 mb-3">Participantes do Disco</h6>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Compositores</label>
                                <div class="border rounded p-2 bg-light" style="max-height:120px; overflow-y:auto;">
                                    <?php if ($fx): foreach ($compositorDAO->listarPorCodigo($fx->getCodigoDisco()) as $c): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="compositores[]" id="fc<?= $c->getCodigoCompositor() ?>" value="<?= $c->getCodigoCompositor() ?>">
                                            <label class="form-check-label small" for="fc<?= $c->getCodigoCompositor() ?>"><?= h($c->getNomeCompositor() . ' ' . $c->getApelidoCompositor()) ?></label>
                                        </div>
                                    <?php endforeach; endif; ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Músicos</label>
                                <div class="border rounded p-2 bg-light" style="max-height:120px; overflow-y:auto;">
                                    <?php if ($fx): foreach ($musicoDAO->listarPorCodigo($fx->getCodigoDisco()) as $m): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="musicos[]" id="fm<?= $m->getCodigoMusico() ?>" value="<?= $m->getCodigoMusico() ?>">
                                            <label class="form-check-label small" for="fm<?= $m->getCodigoMusico() ?>"><?= h($m->getNomeMusico() . ' ' . $m->getApelidoMusico()) ?></label>
                                        </div>
                                    <?php endforeach; endif; ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Cantores</label>
                                <div class="border rounded p-2 bg-light" style="max-height:120px; overflow-y:auto;">
                                    <?php if ($fx): foreach ($cantorDAO->listarPorCodigo($fx->getCodigoDisco()) as $c): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="cantores[]" id="fv<?= $c->getCodigoCantor() ?>" value="<?= $c->getCodigoCantor() ?>">
                                            <label class="form-check-label small" for="fv<?= $c->getCodigoCantor() ?>"><?= h($c->getNomeCantor() . ' ' . $c->getApelidoCantor()) ?></label>
                                        </div>
                                    <?php endforeach; endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button class="btn btn-primary" type="submit">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- ========================================== -->
    <!-- MODAL 3: EDITAR FAIXA                      -->
    <!-- ========================================== -->
    <div class="modal fade" id="modalEditarFaixa" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Editar Faixa</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <?php
                $edFMin = $edFSeg = 0;
                if ($edF) {
                    [$edFMin, $edFSeg] = array_pad(array_map('intval', explode(':', (string)$edF->getDuracao())), 2, 0);
                }
                ?>
                <form method="post" action="listagemdiscos.php">
                    <input type="hidden" name="acao" value="atualizarfaixa">
                    <input type="hidden" name="id" value="<?= $edF ? $edFDisco : '' ?>">
                    <input type="hidden" name="id_faixa" value="<?= $edF ? $edF->getIdFaixa() : '' ?>">
                    <input type="hidden" name="num" value="<?= $edF ? $edF->getNumeroFaixa() : '' ?>">
                    <div class="modal-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-5">
                                <label class="form-label fw-semibold">Nome da Faixa</label>
                                <input type="text" class="form-control" name="nome" required value="<?= $edF ? h($edF->getNomeFaixa()) : '' ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Artista Principal</label>
                                <input type="text" class="form-control" name="artista" required value="<?= $edF ? h($edF->getArtistaPrincipal()) : '' ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Duração (mm:ss)</label>
                                <div class="input-group">
                                    <input type="number" class="form-control text-center" name="min" min="0" max="99" value="<?= $edFMin ?>">
                                    <span class="input-group-text">:</span>
                                    <input type="number" class="form-control text-center" name="seg" min="0" max="59" value="<?= $edFSeg ?>">
                                </div>
                            </div>
                        </div>

                        <h6 class="text-primary border-bottom pb-2 mb-3">Participantes do Disco</h6>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Compositores</label>
                                <div class="border rounded p-2 bg-light" style="max-height:120px; overflow-y:auto;">
                                    <?php if ($edFDisco): foreach ($compositorDAO->listarPorCodigo($edFDisco) as $c): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="compositores[]" id="efc<?= $c->getCodigoCompositor() ?>" value="<?= $c->getCodigoCompositor() ?>" <?= in_array($c->getCodigoCompositor(), $edFComp) ? 'checked' : '' ?>>
                                            <label class="form-check-label small" for="efc<?= $c->getCodigoCompositor() ?>"><?= h($c->getNomeCompositor() . ' ' . $c->getApelidoCompositor()) ?></label>
                                        </div>
                                    <?php endforeach; endif; ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Músicos</label>
                                <div class="border rounded p-2 bg-light" style="max-height:120px; overflow-y:auto;">
                                    <?php if ($edFDisco): foreach ($musicoDAO->listarPorCodigo($edFDisco) as $m): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="musicos[]" id="efm<?= $m->getCodigoMusico() ?>" value="<?= $m->getCodigoMusico() ?>" <?= in_array($m->getCodigoMusico(), $edFMus) ? 'checked' : '' ?>>
                                            <label class="form-check-label small" for="efm<?= $m->getCodigoMusico() ?>"><?= h($m->getNomeMusico() . ' ' . $m->getApelidoMusico()) ?></label>
                                        </div>
                                    <?php endforeach; endif; ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Cantores</label>
                                <div class="border rounded p-2 bg-light" style="max-height:120px; overflow-y:auto;">
                                    <?php if ($edFDisco): foreach ($cantorDAO->listarPorCodigo($edFDisco) as $c): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="cantores[]" id="efv<?= $c->getCodigoCantor() ?>" value="<?= $c->getCodigoCantor() ?>" <?= in_array($c->getCodigoCantor(), $edFCant) ? 'checked' : '' ?>>
                                            <label class="form-check-label small" for="efv<?= $c->getCodigoCantor() ?>"><?= h($c->getNomeCantor() . ' ' . $c->getApelidoCantor()) ?></label>
                                        </div>
                                    <?php endforeach; endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button class="btn btn-primary" type="submit">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
        <!-- ========================================== -->
    <!-- MODAL 4: DETALHES DO DISCO                 -->
    <!-- ========================================== -->
    <div class="modal fade" id="modalDetalhesDisco" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Detalhes do Disco: <?= $det ? h($det->getTitulo()) : '' ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if ($det): ?>
                        <?php $codDet = $det->getCodigoDisco(); ?>
                        <div class="row mb-4">
                            <div class="col-md-4"><strong>Preço:</strong> <?= number_format($det->getPreco(), 2, ',', '.') ?> MT</div>
                            <div class="col-md-4"><strong>Ano:</strong> <?= h($det->getAnoEdicao()) ?></div>
                            <div class="col-md-4"><strong>Géneros:</strong> <?= h(nomes($generoDAO->listarPorDisco($codDet), 'getNomeGenero', 'getNomeGenero')) ?></div>
                        </div>

                        <h6 class="text-primary border-bottom pb-2">Faixas do Álbum</h6>
                        <form method="post" action="listagemdiscos.php">
                            <input type="hidden" name="id" value="<?= $codDet ?>">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 35px;"></th>
                                            <th>#</th>
                                            <th>Faixa</th>
                                            <th>Artista Principal</th>
                                            <th>Duração</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($faixaDAO->listarPorCodigo($codDet) as $f): ?>
                                            <tr>
                                                <td><input class="form-check-input" type="radio" name="sel_faixa" value="<?= $f->getIdFaixa() ?>"></td>
                                                <td><?= $f->getNumeroFaixa() ?></td>
                                                <td><?= h($f->getNomeFaixa()) ?></td>
                                                <td><?= h($f->getArtistaPrincipal()) ?></td>
                                                <td><?= h($f->getDuracao()) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex gap-2 mt-2">
                                <?php if ($podeRemover): ?>
                                    <button type="submit" name="acao" value="removerfaixa" class="btn btn-outline-danger btn-sm">Remover Faixa</button>
                                <?php endif; ?>
                                <?php if ($podeEditar): ?>
                                    <button type="submit" name="acao" value="editarfaixa" formmethod="get" class="btn btn-outline-primary btn-sm">Editar Faixa</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts jQuery e Bootstrap -->
    <script src="https://jquery.com"></script>
    <script src="https://jsdelivr.net"></script>

    <script>
    $(document).ready(function() {
        // 1. Selecionar linha da tabela ao clicar
        $('.linha-disco').on('click', function(e) {
            if (!$(e.target).is('input[type="radio"]')) {
                $(this).find('input[type="radio"]').prop('checked', true);
            }
            $('.linha-disco').removeClass('table-primary');
            $(this).addClass('table-primary');
        });

        // 2. Validar seleção antes de submeter ações da tabela
        $('.btn-acao').on('click', function(e) {
            if ($('input[name="sel"]:checked').length === 0) {
                e.preventDefault();
                alert('Seleccione um disco na tabela primeiro.');
                return false;
            }
            if ($(this).attr('id') === 'btn-remover') {
                if (!confirm('Remover o disco seleccionado e as suas faixas?')) {
                    e.preventDefault();
                    return false;
                }
            }
        });

        // 3. Gatilhos automáticos das Modais baseados nas variáveis do PHP
        <?php if ($ed): ?>
            new bootstrap.Modal('#modalEditarDisco').show();
        <?php endif; ?>

        <?php if ($fx): ?>
            new bootstrap.Modal('#modalAdicionarFaixa').show();
        <?php endif; ?>

        <?php if ($edF): ?>
            new bootstrap.Modal('#modalEditarFaixa').show();
        <?php endif; ?>

        <?php if ($det && !$edF): ?>
            new bootstrap.Modal('#modalDetalhesDisco').show();
        <?php endif; ?>
    });
    </script>

</body>
</html>


