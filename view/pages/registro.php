<?php
require_once __DIR__ . '/../../model/sessao.php';
require_once __DIR__ . '/../../model/permissao.php';
require_once __DIR__ . '/../../controller/loginController.php';
require_once __DIR__ . '/../../repository/disco.php';
require_once __DIR__ . '/../../repository/generorepository.php';
require_once __DIR__ . '/../../repository/compositor.php';
require_once __DIR__ . '/../../repository/musico.php';
require_once __DIR__ . '/../../repository/cantor.php';
require_once __DIR__ . '/../../repository/produtor.php';
require_once __DIR__ . '/../../repository/gravadora.php';
require_once __DIR__ . '/../../repository/editora.php';
require_once __DIR__ . '/../../repository/edicao.php';
require_once __DIR__ . '/../../controller/logsController.php';

// Verifica se o utilizador está logado, se não estiver redireciona para a página de login
$utilizador = Sessao::getUtilizadorLogado();
if (!$utilizador) {
  header('Location: Login.php');
  exit;
}

// Verifica se o utilizador tem permissão para adicionar discos
$podeAdicionar = Permissao::pode($utilizador, 'adicionar');
$podeUsers     = Permissao::pode($utilizador, 'utilizadores');
$podeLogs      = Permissao::pode($utilizador, 'logs');

// Instancia os DAOs, que serão usados para registar o disco e listar os dados dos modais
$discoDAO      = new DiscoDAO();
$generoDAO     = new GeneroDAO();
$compositorDAO = new CompositorDAO();
$musicoDAO     = new MusicoDAO();
$cantorDAO     = new CantorDAO();
$produtorDAO   = new ProdutorDAO();
$gravadoraDAO  = new GravadoraDAO();
$editoraDAO    = new EditoraDAO();
$edicaoDAO     = new EdicaoDAO();
// Mensagens de sucesso ou erro, que serão mostradas na página
$msg  = '';
$erro = '';

// Mensagem de sucesso vem do redirect (padrão POST-Redirect-GET)
if (isset($_GET['ok'])) {
  $msg = 'Disco registado com sucesso';
}

/* ---------- Registar o disco (POST) ---------- */
//botao submit do formulario foi clicado,para registar o disco, verifica se o utilizador tem permissao para adicionar discos, se nao tiver, mostra a mensagem de erro, 
// //senao, pega os dados do formulario e valida, se estiver tudo certo, cria um novo objeto DiscoCompacto e chama o metodo inserir do DAO para registar o disco no banco de dados
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (($bloq = Permissao::bloquear($utilizador, 'adicionar'))) {
    $erro = $bloq;
  } else {
    $titulo     = trim($_POST['titulo'] ?? '');
    $preco      = ($_POST['preco'] ?? '') !== '' ? (float)$_POST['preco'] : 0;
    $dataEdicao = $_POST['ano_edicao'] ?? '';
    $ano        = $dataEdicao !== '' ? (int)substr($dataEdicao, 0, 4) : null;   // o disco guarda só o ano
    $codEditora = (int)($_POST['editora'] ?? 0);

// validação simples: título obrigatório, pelo menos um género, se houver editora tem de haver data de edição
    if ($titulo === '') {
      $erro = 'O título é obrigatório.';
      //mostra mensagem de erro se o campo de generos estiver vazio
    } elseif (empty($_POST['generos'])) {
      $erro = 'Escolha pelo menos um género.';
    } elseif ($codEditora > 0 && $dataEdicao === '') {
      $erro = 'Escolha a data de edição para associar a editora.';
    } else {

    // Regista o disco e as relações com os géneros, participantes e produção, usa o DAO para inserir o disco e as relações no banco de dados, se tudo correr bem, redireciona para a mesma página com a mensagem de sucesso, senao, mostra a mensagem de erro
      $disco  = new DiscoCompacto(0, $titulo, $preco, $ano, [], [], [], [], [], [], [], null, []);
      $codigo = $discoDAO->inserir($disco);

      // Se o registo do disco foi bem sucedido, regista as relações
      if ($codigo > 0) {
        // género(s)
        foreach ($_POST['generos'] as $g) $generoDAO->inserirRelacaoGeneroDisco($codigo, (int)$g);

        // participantes, os arrays podem não existir se o utilizador não tiver seleccionado nenhum participante, por isso usa-se o operador null coalescing (??) para garantir que sempre haverá um array vazio
        //laco de repeticao para cada compositor, musico e cantor selecionado, chama o metodo do DAO para inserir a relacao entre o disco e o compositor, musico ou cantor no banco de dados
        foreach (($_POST['compositores'] ?? []) as $c) $compositorDAO->inserirRelacaoDiscoCompositor($codigo, (int)$c);
        foreach (($_POST['musicos'] ?? [])      as $m) $musicoDAO->inserirRelacaoDiscoMusico($codigo, (int)$m);
        foreach (($_POST['cantores'] ?? [])     as $c) $cantorDAO->inserirRelacaoDiscoCantor($codigo, (int)$c);

        // produção, os arrays podem não existir se o utilizador não tiver seleccionado nenhum produtor ou gravadora, por isso usa-se o operador null coalescing (??) para garantir que sempre haverá um array vazio
        //laco de repeticao para cada produtor e gravadora selecionado, chama o metodo do DAO para inserir a relacao entre o disco e o produtor ou gravadora no banco de dados
        foreach (($_POST['produtores'] ?? []) as $p) $produtorDAO->inserirRelacaoDiscoProdutor($codigo, (int)$p);
        foreach (($_POST['gravadoras'] ?? []) as $g) $gravadoraDAO->inserirRelacaoDiscoGravadora($codigo, (int)$g);
        if ($codEditora > 0) $edicaoDAO->inserir(new Edicao($codigo, $codEditora, $dataEdicao));

        if ($codEditora > 0) $edicaoDAO->inserir(new Edicao($codigo, $codEditora, $dataEdicao));

        LogsController::registar('Registou o disco: ' . $titulo);

        // redireciona: o formulário volta vazio e o não regista outra vez
        header('Location: registro.php?ok=' . $codigo);
        exit;
      } else {
        $erro = 'Erro ao registar o disco.';
      }
    }
  }
}

/* ---------- Listas para os modais (código => texto) ---------- */

// Gera os arrays de opções para os modais, cada array tem o código como chave e o nome como valor, para que seja fácil gerar os inputs no HTML
$generos = [];
foreach ($generoDAO->listarTodos() as $g) $generos[$g->getCodigoGenero()] = $g->getNomeGenero();

$compositores = [];
foreach ($compositorDAO->listarTodos() as $c) $compositores[$c->getCodigoCompositor()] = $c->getNomeCompositor() . ' ' . $c->getApelidoCompositor();

$musicos = [];
foreach ($musicoDAO->listarTodos() as $m) $musicos[$m->getCodigoMusico()] = $m->getNomeMusico() . ' ' . $m->getApelidoMusico();

$cantores = [];
foreach ($cantorDAO->listarTodos() as $c) $cantores[$c->getCodigoCantor()] = $c->getNomeCantor() . ' ' . $c->getApelidoCantor();

$produtores = [];
foreach ($produtorDAO->listarTodos() as $p) $produtores[$p->getCodigoProdutor()] = $p->getNomeProdutor() . ' ' . $p->getApelidoProdutor();

$gravadoras = [];
foreach ($gravadoraDAO->listarTodos() as $g) $gravadoras[$g->getCodigoGravadora()] = $g->getNomeGravadora();

$editoras = [];
foreach ($editoraDAO->listarTodos() as $e) $editoras[$e->getCodigoEditora()] = $e->getNomeEditora();

// Desenha as linhas de uma lista. Os inputs usam form="form-registo" porque
// os modais ficam fora do <form>, mas os valores têm de ir com ele.
function itens($campo, $lista, $contador, $radio = false)
{
  foreach ($lista as $codigo => $texto) {
    $id   = $campo . $codigo;
    $tipo = $radio ? 'radio' : 'checkbox';
    $nome = $radio ? $campo : $campo . '[]';
    echo '<div class="list-item">';
    echo '<input type="' . $tipo . '" name="' . $nome . '" id="' . $id . '" value="' . $codigo . '"';
    echo ' form="form-registo" data-nome="' . htmlspecialchars($texto) . '" onchange="contar(this, \'' . $contador . '\')">';
    echo '<label for="' . $id . '">' . htmlspecialchars($texto) . '</label>';
    echo '</div>';
  }
  if (!$lista) echo '<div class="list-item text-muted">Sem registos.</div>';
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Utilizador - DiscoGest</title>
    <link href="https://jsdelivr.net" rel="stylesheet">
    <link rel="stylesheet" href="https://jsdelivr.net">
</head>
<body class="bg-light text-dark">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="listagemdiscos.php"><i class="bi bi-disc me-2"></i>DiscoGest</a>
            <div class="d-flex gap-2">
                <a href="administracao.php" class="btn btn-outline-light btn-sm">Voltar</a>
                <a href="LogOut.php" class="btn btn-light btn-sm text-primary fw-semibold">Sair</a>
            </div>
        </div>
    </nav>

    <div class="container mb-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php if (!empty($msg)): ?>
                    <div class="alert alert-info alert-dismissible fade show shadow-sm">
                        <?= htmlspecialchars($msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0 text-primary fw-bold">Registar Novo Utilizador</h5>
                    </div>
                    <div class="card-body p-4">
                        <form id="form-registro" method="post" action="registro.php">
                            <div class="row g-3 mb-3">
                                <div class="col-md-8">
                                    <label class="form-label fw-semibold">Nome Completo</label>
                                    <input type="text" class="form-control" name="nome_completo" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Género</label>
                                    <select class="form-select" name="genero" required>
                                        <option value="">Seleccione...</option>
                                        <option value="Masculino">Masculino</option>
                                        <option value="Feminino">Feminino</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">E-mail</label>
                                    <input type="email" class="form-control" name="email" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Contacto</label>
                                    <input type="text" class="form-control" name="contacto" required>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Nome de Utilizador (Login)</label>
                                    <input type="text" class="form-control" name="username" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Perfil de Acesso</label>
                                    <select class="form-select" name="perfil" required>
                                        <option value="">Seleccione o perfil...</option>
                                        <?php foreach ($perfis ?? [] as $p): ?>
                                            <option value="<?= $p->getCodigo() ?>"><?= htmlspecialchars($p->getNome()) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Palavra-passe</label>
                                    <input type="password" class="form-control" name="password" id="senha1" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Confirmar Palavra-passe</label>
                                    <input type="password" class="form-control" name="confirm_password" id="senha2" required>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 border-top pt-3">
                                <a href="administracao.php" class="btn btn-secondary">Cancelar</a>
                                <button type="submit" class="btn btn-primary fw-semibold">Criar Conta</button>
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
        $('#form-registro').on('submit', function(e) {
            if ($('#senha1').val() !== $('#senha2').val()) {
                e.preventDefault();
                alert('As palavras-passe não coincidem.');
            }
        });
    });
    </script>
</body>
</html>
