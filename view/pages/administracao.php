<?php
require_once __DIR__ . '/../../model/sessao.php';
require_once __DIR__ . '/../../model/permissao.php';
require_once __DIR__ . '/../../controller/loginController.php';
require_once __DIR__ . '/../../controller/utilizadorController.php';
require_once __DIR__ . '/../../controller/logsController.php';
require_once __DIR__ . '/../../repository/nivelAcesso.php';

$utilizador = Sessao::getUtilizadorLogado();
if (!$utilizador) {
  header('Location: Login.php');
  exit;
}

// Painel de utilizadores: só quem tem a permissão "utilizadores" entra aqui.
if (!Permissao::pode($utilizador, 'utilizadores')) {
  header('Location: listagemdiscos.php');
  exit;
}
$podeUsers = true;
$podeLogs  = Permissao::pode($utilizador, 'logs');

$ctrl = new UtilizadorController();
$nivelDAO = new NivelAcessoDAO();

// Guarda a foto enviada em ../resources/fotos/ e devolve o nome do ficheiro (ou null)
function guardarFoto($campo)
{
  if (!isset($_FILES[$campo]) || $_FILES[$campo]['error'] !== UPLOAD_ERR_OK) return null;
  $ext = strtolower(pathinfo($_FILES[$campo]['name'], PATHINFO_EXTENSION));
  if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) return null;
  $pasta = __DIR__ . '/../resources/fotos/';
  if (!is_dir($pasta)) mkdir($pasta, 0777, true);
  $nome = uniqid('u_') . '.' . $ext;
  move_uploaded_file($_FILES[$campo]['tmp_name'], $pasta . $nome);
  return $nome;
}

// Mostra "Sim" ou "Não" na tabela de perfis
function sn($valor)
{
  return $valor ? 'Sim' : 'Não';
}

$msg = '';
$tab = 'cad';

/* ---------- Cadastrar / Atualizar / Remover ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  if ($_POST['acao'] === 'salvar') {
    $novo = new Utilizador(
      null,
      trim($_POST['nome']),
      trim($_POST['apelido']),
      trim($_POST['username']),
      $_POST['genero'],
      new NivelAcesso((int)$_POST['perfil'], ''),
      trim($_POST['email']),
      trim($_POST['telefone']),
      "PeixeFrito",
      true,   // primeiro acesso
      guardarFoto('foto')
    );
    $criado = $ctrl->cadastrarUtilizador($novo);
    if ($criado) {
      LogsController::registar('Criou o utilizador: ' . trim($_POST['nome']) . " " . trim($_POST['apelido']));
    }
    $msg = $criado
      ? 'Utilizador criado. '
      : 'Erro ao criar (o nome de utilizador já existe?).';
  }

  if ($_POST['acao'] === 'atualizar') {
    $tab   = 'lista';
    $id    = (int)$_POST['id'];
    $atual = $ctrl->listarPorId($id);
    $edit  = new Utilizador(
      null,
      null,
      null,
      null,
      null,
      new NivelAcesso((int)$_POST['perfil'], ''),
      trim($_POST['email']),
      trim($_POST['telefone']),
      null,
      null,
      guardarFoto('foto') ?? $atual->getFoto()
    );
    $ctrl->atualizarUser($id, $edit);
    LogsController::registar('Actualizou o utilizador: ' . $atual->getNomeCompleto());
    $msg = 'Utilizador atualizado.';
  }

  if ($_POST['acao'] === 'remover') {
    $tab = 'lista';
    $id  = (int)($_POST['sel'] ?? 0);
    if ($id === 0) {
      $msg = 'Seleccione um utilizador.';
    } elseif (($alvo = $ctrl->listarPorId($id)) && $alvo->getUser_name() === $utilizador->getUser_name()) {
      $msg = 'Não pode remover o seu próprio utilizador.';
    } else {
      $ctrl->suspenderUtilizador($id);
      LogsController::registar('Removeu o utilizador: ' . ($alvo ? $alvo->getNomeCompleto() : 'ID ' . $id)); //Econtrar um jeito melhor de colocar este log
      $msg = 'Utilizador removido.';
    }
  }

  if ($_POST['acao'] === 'resetar') {
    $tab = 'lista';
    $id  = (int)($_POST['sel'] ?? 0);
    if ($id === 0) {
      $msg = 'Seleccione um utilizador.';
    } else {
      $alvo = $ctrl->listarPorId($id);
      $nova = "Maguinhas123"; //VOU TROCAR
      $ctrl->resetarSenha($id, $nova);
      LogsController::registar('Resetou a senha do utilizador: ' . ($alvo ? $alvo->getNomeCompleto() : 'ID ' . $id)); //Econtrar um jeito melhor de colocar este log
      $msg = 'Senha resetada.';
    }
  }

  /* ----- Perfis ----- */
  if ($_POST['acao'] === 'criar_perfil') {
    $tab  = 'perfis';
    $nome = trim($_POST['nome_perfil'] ?? '');
    if ($nome === '') {
      $msg = 'O nome do perfil é obrigatório.';
    } elseif ($nivelDAO->criar($nome, $_POST['perm'] ?? [])) {
      LogsController::registar('Criou o perfil: ' . $nome);
      $msg = 'Perfil criado.';
    } else {
      $msg = 'Erro ao criar o perfil.';
    }
  }

  if ($_POST['acao'] === 'atualizar_perfil') {
    $tab  = 'perfis';
    $id   = (int)($_POST['id_perfil'] ?? 0);
    $nome = trim($_POST['nome_perfil'] ?? '');
    if ($nome === '') {
      $msg = 'O nome do perfil é obrigatório.';
    } elseif ($nivelDAO->atualizar($id, $nome, $_POST['perm'] ?? [])) {
      LogsController::registar('Actualizou o perfil: ' . $nome);
      $msg = 'Perfil atualizado.';
    } else {
      $msg = 'Não foi possível atualizar (os perfis base não se editam).';
    }
  }

  if ($_POST['acao'] === 'remover_perfil') {
    $tab = 'perfis';
    $id  = (int)($_POST['sel_perfil'] ?? 0);
    if ($id === 0) {
      $msg = 'Seleccione um perfil.';
    } elseif ($nivelDAO->remover($id)) {
      LogsController::registar('Removeu o perfil ID ' . $id);
      $msg = 'Perfil removido.';
    } else {
      $msg = 'Não foi possível remover (perfil base ou com utilizadores associados).';
    }
  }
}

/* ---------- Botão Editar: abre o modal preenchido ---------- */
$ed = null;
if (($_GET['acao'] ?? '') === 'editar') {
  $tab = 'lista';
  $ed  = $ctrl->listarPorId((int)($_GET['sel'] ?? 0));
  if (!$ed) $msg = 'Seleccione um utilizador.';
}

/* ---------- Botão Editar Perfil: abre o modal preenchido ---------- */
$edPerfil = null;
if (($_GET['acao'] ?? '') === 'editar_perfil') {
  $tab = 'perfis';
  $edPerfil = $nivelDAO->buscarPorCodigo((int)($_GET['sel_perfil'] ?? 0));
  if (!$edPerfil) {
    $msg = 'Seleccione um perfil.';
  } elseif ($edPerfil['CodigoNivel'] <= 4) {
    $msg = 'Os perfis base não se editam.';
    $edPerfil = null;
  }
}

$lista  = $ctrl->listarUtilizador();
$meuCodigo = 0;
foreach ($lista as $u) {
  if ($u->getUser_name() === $utilizador->getUser_name()) $meuCodigo = $u->getCodigo();
}
$fotoLogado = $utilizador->getFoto();
$niveis  = $nivelDAO->listarNiveis();
$perfis  = $nivelDAO->listarPerfis();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administração - DiscoGest</title>
    <link href="https://jsdelivr.net" rel="stylesheet">
    <link rel="stylesheet" href="https://jsdelivr.net">
</head>
<body class="bg-light text-dark">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="listagemdiscos.php"><i class="bi bi-disc me-2"></i>DiscoGest</a>
            <div class="d-flex gap-2">
                <a href="listagemdiscos.php" class="btn btn-outline-light btn-sm">Discos</a>
                <a href="logs.php" class="btn btn-outline-light btn-sm">Logs</a>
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

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 text-primary fw-bold">Gestão de Utilizadores</h5>
                <a href="registro.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-person-plus me-1"></i>Novo Utilizador
                </a>
            </div>
            <div class="card-body">
                <form method="post" action="administracao.php">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-primary">
                                <tr>
                                    <th style="width: 40px;"></th>
                                    <th>Código</th>
                                    <th>Nome Completo</th>
                                    <th>E-mail</th>
                                    <th>Género</th>
                                    <th>Perfil</th>
                                    <th>Contacto</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lista ?? [] as $u): ?>
                                    <tr class="linha-user" style="cursor: pointer;">
                                        <td><input class="form-check-input" type="radio" name="sel" value="<?= $u->getCodigo() ?>"></td>
                                        <td><?= $u->getCodigo() ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($u->getNomeCompleto()) ?></td>
                                        <td><?= htmlspecialchars($u->getEmail()) ?></td>
                                        <td><?= htmlspecialchars($u->getGenero()) ?></td>
                                        <td><span class="badge bg-info text-dark"><?= htmlspecialchars($u->getPerfil()->getNome()) ?></span></td>
                                        <td><?= htmlspecialchars($u->getContacto()) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                        <button type="submit" name="acao" value="remover" class="btn btn-outline-danger btn-sm btn-acao" id="btn-remover">
                            <i class="bi bi-trash me-1"></i>Remover
                        </button>
                        <button type="submit" name="acao" value="editar" formmethod="get" class="btn btn-outline-primary btn-sm btn-acao">
                            <i class="bi bi-pencil me-1"></i>Editar Perfil
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://jquery.com"></script>
    <script src="https://jsdelivr.net"></script>
    <script>
    $(document).ready(function() {
        $('.linha-user').on('click', function(e) {
            if (!$(e.target).is('input[type="radio"]')) {
                $(this).find('input[type="radio"]').prop('checked', true);
            }
            $('.linha-user').removeClass('table-primary');
            $(this).addClass('table-primary');
        });

        $('.btn-acao').on('click', function(e) {
            if ($('input[name="sel"]:checked').length === 0) {
                e.preventDefault();
                alert('Seleccione um utilizador primeiro.');
                return false;
            }
            if ($(this).attr('id') === 'btn-remover') {
                if (!confirm('Remover este utilizador do sistema?')) {
                    e.preventDefault();
                    return false;
                }
            }
        });
    });
    </script>
</body>
</html>
