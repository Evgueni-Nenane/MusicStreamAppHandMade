/*
 * Página de administração.
 *
 * Duas áreas: utilizadores e perfis/permissões. As regras de negócio
 * (auto-remoção, último administrador, perfis de sistema, próprio perfil)
 * são impostas pelo servidor; a interface apenas evita ações impossíveis.
 */
(function (window, $) {
    'use strict';

    var temporizadorBusca = null;
    var utilizadores = [];
    var perfis = [];
    var permissoes = [];
    var perfilPermissoes = null;

    function modal(id) {
        return window.bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
    }

    function mostrarErro($alvo, xhr, fallback) {
        var detalhes = Comum.detalhesErro(xhr);
        var mensagem = Comum.mensagemErro(xhr, fallback);

        if (detalhes && Object.keys(detalhes).length > 0) {
            mensagem = $.map(detalhes, function (valor) {
                return valor;
            }).join(' ');
        }

        $alvo.removeClass('d-none').text(mensagem);
    }

    function meuPerfil() {
        var utilizador = Auth.utilizador();

        return utilizador && utilizador.perfil ? utilizador.perfil.codigo : null;
    }

    function meuCodigo() {
        var utilizador = Auth.utilizador();

        return utilizador ? utilizador.codigo : null;
    }

    /* ---------------------------------------------------------------- */
    /* Utilizadores                                                     */
    /* ---------------------------------------------------------------- */

    function renderizarUtilizadores(lista) {
        var $corpo = $('#tabela-utilizadores').empty();

        if (lista.length === 0) {
            $('<tr>').append(
                $('<td>', { colspan: 6 })
                    .addClass('text-center text-muted py-4')
                    .text('Nenhum utilizador encontrado.')
            ).appendTo($corpo);

            return;
        }

        $.each(lista, function (_, utilizador) {
            var $linha = $('<tr>').attr('data-codigo', utilizador.codigo);

            $('<td>').text(utilizador.codigo).appendTo($linha);
            $('<td>').addClass('fw-semibold').text(utilizador.nomeCompleto).appendTo($linha);
            $('<td>').text(utilizador.username).appendTo($linha);
            $('<td>').text(Comum.textoOuTraco(utilizador.email)).appendTo($linha);
            $('<td>').text(utilizador.perfil ? utilizador.perfil.nome : '—').appendTo($linha);

            var $acoes = $('<td>').addClass('text-end text-nowrap');

            if (Auth.pode('utilizadores.editar')) {
                $('<button>', { type: 'button', class: 'btn btn-outline-primary btn-sm me-1', title: 'Editar' })
                    .html('<i class="bi bi-pencil"></i>')
                    .attr('data-acao', 'editar')
                    .appendTo($acoes);
            }

            if (Auth.pode('utilizadores.resetar_senha')) {
                $('<button>', { type: 'button', class: 'btn btn-outline-secondary btn-sm me-1', title: 'Redefinir palavra-passe' })
                    .html('<i class="bi bi-key"></i>')
                    .attr('data-acao', 'senha')
                    .appendTo($acoes);
            }

            if (Auth.pode('utilizadores.remover')) {
                $('<button>', { type: 'button', class: 'btn btn-outline-danger btn-sm', title: 'Remover' })
                    .html('<i class="bi bi-trash"></i>')
                    .attr('data-acao', 'remover')
                    .appendTo($acoes);
            }

            $acoes.appendTo($linha);
            $corpo.append($linha);
        });
    }

    function carregarUtilizadores() {
        var q = $.trim($('#busca-utilizadores').val());
        var params = q !== '' ? { q: q } : {};

        return Api.get('/utilizadores', params).done(function (resposta) {
            utilizadores = resposta && resposta.dados ? resposta.dados : [];
            renderizarUtilizadores(utilizadores);
        }).fail(function (xhr) {
            Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível carregar os utilizadores.'));
        });
    }

    function preencherSelectPerfis(valor) {
        Comum.preencherSelect($('#utilizador-perfil'), perfis, valor, 'Selecione um perfil');
    }

    function abrirNovoUtilizador() {
        $('#form-utilizador')[0].reset();
        $('#utilizador-codigo').val('');
        $('#erro-utilizador').addClass('d-none').text('');
        $('#titulo-modal-utilizador').text('Novo Utilizador');
        $('#campo-password').removeClass('d-none');
        preencherSelectPerfis('');
        modal('modal-utilizador').show();
    }

    function abrirEdicaoUtilizador(codigo) {
        var utilizador = null;

        $.each(utilizadores, function (_, item) {
            if (item.codigo === codigo) {
                utilizador = item;
                return false;
            }
        });

        if (!utilizador) {
            return;
        }

        $('#form-utilizador')[0].reset();
        $('#utilizador-codigo').val(utilizador.codigo);
        $('#utilizador-nome').val(utilizador.nome);
        $('#utilizador-apelido').val(utilizador.apelido);
        $('#utilizador-username').val(utilizador.username);
        $('#utilizador-genero').val(utilizador.genero);
        $('#utilizador-email').val(utilizador.email);
        $('#utilizador-contacto').val(utilizador.contacto);
        $('#erro-utilizador').addClass('d-none').text('');
        $('#titulo-modal-utilizador').text('Editar Utilizador');
        $('#campo-password').addClass('d-none');
        preencherSelectPerfis(utilizador.perfil ? utilizador.perfil.codigo : '');
        modal('modal-utilizador').show();
    }

    function recolherUtilizador() {
        var dados = {
            nome: $.trim($('#utilizador-nome').val()),
            apelido: $.trim($('#utilizador-apelido').val()),
            username: $.trim($('#utilizador-username').val()),
            genero: $.trim($('#utilizador-genero').val()),
            email: $.trim($('#utilizador-email').val()),
            contacto: $.trim($('#utilizador-contacto').val()),
            perfil: parseInt($('#utilizador-perfil').val(), 10)
        };

        if ($('#utilizador-codigo').val() === '') {
            dados.password = $('#utilizador-password').val();
        }

        return dados;
    }

    function abrirSenha(codigo) {
        var utilizador = null;

        $.each(utilizadores, function (_, item) {
            if (item.codigo === codigo) {
                utilizador = item;
                return false;
            }
        });

        if (!utilizador) {
            return;
        }

        $('#form-senha')[0].reset();
        $('#senha-codigo').val(utilizador.codigo);
        $('#senha-utilizador').text('Utilizador: ' + utilizador.nomeCompleto + ' (' + utilizador.username + ')');
        $('#erro-senha').addClass('d-none').text('');
        modal('modal-senha').show();
    }

    /* ---------------------------------------------------------------- */
    /* Perfis e permissões                                              */
    /* ---------------------------------------------------------------- */

    function renderizarPerfis() {
        var $corpo = $('#tabela-perfis').empty();

        if (perfis.length === 0) {
            $('<tr>').append(
                $('<td>', { colspan: 6 })
                    .addClass('text-center text-muted py-4')
                    .text('Nenhum perfil encontrado.')
            ).appendTo($corpo);

            return;
        }

        $.each(perfis, function (_, perfil) {
            var $linha = $('<tr>').attr('data-codigo', perfil.codigo);

            $('<td>').text(perfil.codigo).appendTo($linha);
            $('<td>').addClass('fw-semibold').text(perfil.nome).appendTo($linha);
            $('<td>').text(Comum.textoOuTraco(perfil.descricao)).appendTo($linha);
            $('<td>').html(
                perfil.sistema
                    ? '<span class="badge bg-secondary">Sistema</span>'
                    : '<span class="badge bg-info text-dark">Personalizado</span>'
            ).appendTo($linha);
            $('<td>').addClass('text-center').text((perfil.permissoes || []).length).appendTo($linha);

            var $acoes = $('<td>').addClass('text-end text-nowrap');

            if (Auth.pode('perfis.editar')) {
                $('<button>', { type: 'button', class: 'btn btn-outline-primary btn-sm me-1', title: 'Editar' })
                    .html('<i class="bi bi-pencil"></i>')
                    .attr('data-acao', 'editar')
                    .appendTo($acoes);
            }

            if (Auth.pode('perfis.gerir_permissoes')) {
                var $permissoes = $('<button>', {
                    type: 'button',
                    class: 'btn btn-outline-secondary btn-sm me-1',
                    title: 'Gerir permissões'
                }).html('<i class="bi bi-sliders"></i>').attr('data-acao', 'permissoes');

                if (perfil.codigo === meuPerfil()) {
                    $permissoes
                        .prop('disabled', true)
                        .attr('title', 'Não pode alterar as permissões do seu próprio perfil.');
                }

                $permissoes.appendTo($acoes);
            }

            if (Auth.pode('perfis.remover') && !perfil.sistema) {
                $('<button>', { type: 'button', class: 'btn btn-outline-danger btn-sm', title: 'Remover' })
                    .html('<i class="bi bi-trash"></i>')
                    .attr('data-acao', 'remover')
                    .appendTo($acoes);
            }

            $acoes.appendTo($linha);
            $corpo.append($linha);
        });
    }

    function carregarPerfis() {
        return Api.get('/perfis').done(function (resposta) {
            perfis = resposta && resposta.dados ? resposta.dados : [];
            renderizarPerfis();
        }).fail(function (xhr) {
            Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível carregar os perfis.'));
        });
    }

    function carregarPermissoes() {
        return Api.get('/permissoes').done(function (resposta) {
            permissoes = resposta && resposta.dados ? resposta.dados : [];
        }).fail(function (xhr) {
            Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível carregar as permissões.'));
        });
    }

    function abrirNovoPerfil() {
        $('#form-perfil')[0].reset();
        $('#perfil-codigo').val('');
        $('#erro-perfil').addClass('d-none').text('');
        $('#titulo-modal-perfil').text('Novo Perfil');
        $('#perfil-nome').prop('readonly', false);
        modal('modal-perfil').show();
    }

    function abrirEdicaoPerfil(codigo) {
        var perfil = null;

        $.each(perfis, function (_, item) {
            if (item.codigo === codigo) {
                perfil = item;
                return false;
            }
        });

        if (!perfil) {
            return;
        }

        $('#form-perfil')[0].reset();
        $('#perfil-codigo').val(perfil.codigo);
        $('#perfil-nome').val(perfil.nome).prop('readonly', !!perfil.sistema);
        $('#perfil-descricao').val(perfil.descricao);
        $('#erro-perfil').addClass('d-none').text('');
        $('#titulo-modal-perfil').text('Editar Perfil');
        modal('modal-perfil').show();
    }

    function renderizarMatriz(perfil) {
        var porModulo = {};
        var selecionadas = perfil.permissoes || [];

        $.each(permissoes, function (_, permissao) {
            if (!porModulo[permissao.modulo]) {
                porModulo[permissao.modulo] = [];
            }

            porModulo[permissao.modulo].push(permissao);
        });

        var html = '';

        $.each(porModulo, function (modulo, lista) {
            html += '<div class="card mb-3">'
                + '<div class="card-header bg-light d-flex justify-content-between align-items-center">'
                + '  <span class="fw-semibold text-capitalize">' + modulo + '</span>'
                + '  <label class="form-check-label small">'
                + '    <input type="checkbox" class="form-check-input me-1 selecionar-modulo" data-modulo="' + modulo + '">Todos'
                + '  </label>'
                + '</div>'
                + '<div class="card-body row g-2">';

            $.each(lista, function (_, permissao) {
                var marcada = selecionadas.indexOf(permissao.codigo) !== -1;
                var id = 'permissao-' + permissao.codigo;

                html += '<div class="col-md-6">'
                    + '  <div class="form-check">'
                    + '    <input class="form-check-input permissao-item" type="checkbox" value="' + permissao.codigo + '" id="' + id + '" data-modulo="' + modulo + '"' + (marcada ? ' checked' : '') + '>'
                    + '    <label class="form-check-label" for="' + id + '">'
                    + '      <span class="fw-semibold">' + permissao.chave + '</span><br>'
                    + '      <small class="text-muted">' + permissao.descricao + '</small>'
                    + '    </label>'
                    + '  </div>'
                    + '</div>';
            });

            html += '</div></div>';
        });

        $('#lista-permissoes').html(html);
    }

    function abrirPermissoes(codigo) {
        var perfil = null;

        $.each(perfis, function (_, item) {
            if (item.codigo === codigo) {
                perfil = item;
                return false;
            }
        });

        if (!perfil) {
            return;
        }

        perfilPermissoes = perfil;
        $('#erro-permissoes').addClass('d-none').text('');
        $('#titulo-modal-permissoes').text('Permissões — ' + perfil.nome);
        $('#permissoes-perfil').text(
            perfil.descricao || 'Sem descrição.'
        );

        var abrir = function () {
            renderizarMatriz(perfil);
            modal('modal-permissoes').show();
        };

        if (permissoes.length === 0) {
            carregarPermissoes().always(abrir);
            return;
        }

        abrir();
    }

    /* ---------------------------------------------------------------- */
    /* Eventos                                                          */
    /* ---------------------------------------------------------------- */

    function configurarAbas() {
        var podeUtilizadores = Auth.pode('utilizadores.ler');
        var podePerfis = Auth.pode('perfis.ler');

        if (!podeUtilizadores) {
            $('#tabs-admin button[data-aba="utilizadores"]').addClass('d-none');
        }

        if (!podePerfis) {
            $('#tabs-admin button[data-aba="perfis"]').addClass('d-none');
        }

        if (!podeUtilizadores && podePerfis) {
            $('#tabs-admin button[data-aba="perfis"]').trigger('click');
        }

        $('#tabs-admin').on('click', 'button[data-aba]', function () {
            var aba = $(this).attr('data-aba');

            $('#tabs-admin button').removeClass('active');
            $(this).addClass('active');
            $('#aba-utilizadores, #aba-perfis').addClass('d-none');
            $('#aba-' + aba).removeClass('d-none');
        });
    }

    function ligarEventos() {
        $('#btn-novo-utilizador').on('click', abrirNovoUtilizador);
        $('#btn-novo-perfil').on('click', abrirNovoPerfil);

        $('#tabela-utilizadores').on('click', 'button[data-acao]', function () {
            var codigo = parseInt($(this).closest('tr').attr('data-codigo'), 10);
            var acao = $(this).attr('data-acao');

            if (acao === 'editar') {
                abrirEdicaoUtilizador(codigo);
                return;
            }

            if (acao === 'senha') {
                abrirSenha(codigo);
                return;
            }

            if (!window.confirm('Remover este utilizador?')) {
                return;
            }

            Api.delete('/utilizadores', { codigo: codigo }).done(function () {
                Comum.alerta('success', 'Utilizador removido.');
                carregarUtilizadores();
            }).fail(function (xhr) {
                Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível remover o utilizador.'));
            });
        });

        $('#tabela-perfis').on('click', 'button[data-acao]', function () {
            var codigo = parseInt($(this).closest('tr').attr('data-codigo'), 10);
            var acao = $(this).attr('data-acao');

            if (acao === 'editar') {
                abrirEdicaoPerfil(codigo);
                return;
            }

            if (acao === 'permissoes') {
                abrirPermissoes(codigo);
                return;
            }

            if (!window.confirm('Remover este perfil?')) {
                return;
            }

            Api.delete('/perfis', { codigo: codigo }).done(function () {
                Comum.alerta('success', 'Perfil removido.');
                carregarPerfis();
            }).fail(function (xhr) {
                Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível remover o perfil.'));
            });
        });

        $('#form-utilizador').on('submit', function (event) {
            event.preventDefault();
            $('#erro-utilizador').addClass('d-none').text('');

            var dados = recolherUtilizador();
            var codigo = $('#utilizador-codigo').val();
            var pedido = codigo
                ? Api.put('/utilizadores', $.extend({ codigo: parseInt(codigo, 10) }, dados))
                : Api.post('/utilizadores', dados);

            pedido.done(function () {
                modal('modal-utilizador').hide();
                Comum.alerta('success', codigo ? 'Utilizador atualizado.' : 'Utilizador criado.');
                carregarUtilizadores();

                if (codigo && parseInt(codigo, 10) === meuCodigo()) {
                    Auth.carregar().done(Nav.render);
                }
            }).fail(function (xhr) {
                mostrarErro($('#erro-utilizador'), xhr, 'Não foi possível guardar o utilizador.');
            });
        });

        $('#form-senha').on('submit', function (event) {
            event.preventDefault();
            $('#erro-senha').addClass('d-none').text('');

            Api.put('/utilizadores/senha', {
                codigo: parseInt($('#senha-codigo').val(), 10),
                password: $('#senha-nova').val()
            }).done(function () {
                modal('modal-senha').hide();
                Comum.alerta('success', 'Palavra-passe redefinida.');
            }).fail(function (xhr) {
                mostrarErro($('#erro-senha'), xhr, 'Não foi possível redefinir a palavra-passe.');
            });
        });

        $('#form-perfil').on('submit', function (event) {
            event.preventDefault();
            $('#erro-perfil').addClass('d-none').text('');

            var codigo = $('#perfil-codigo').val();
            var dados = {
                nome: $.trim($('#perfil-nome').val()),
                descricao: $.trim($('#perfil-descricao').val())
            };
            var pedido = codigo
                ? Api.put('/perfis', $.extend({ codigo: parseInt(codigo, 10) }, dados))
                : Api.post('/perfis', dados);

            pedido.done(function () {
                modal('modal-perfil').hide();
                Comum.alerta('success', codigo ? 'Perfil atualizado.' : 'Perfil criado.');
                carregarPerfis();
            }).fail(function (xhr) {
                mostrarErro($('#erro-perfil'), xhr, 'Não foi possível guardar o perfil.');
            });
        });

        $('#lista-permissoes').on('change', '.selecionar-modulo', function () {
            var modulo = $(this).attr('data-modulo');
            var marcado = $(this).prop('checked');

            $('#lista-permissoes .permissao-item[data-modulo="' + modulo + '"]').prop('checked', marcado);
        });

        $('#btn-guardar-permissoes').on('click', function () {
            if (!perfilPermissoes) {
                return;
            }

            $('#erro-permissoes').addClass('d-none').text('');

            var codigos = $.map($('#lista-permissoes .permissao-item:checked'), function (item) {
                return parseInt($(item).val(), 10);
            });

            var $botao = $(this).prop('disabled', true);

            Api.put('/perfis/permissoes', {
                codigo: perfilPermissoes.codigo,
                permissoes: codigos
            }).done(function () {
                modal('modal-permissoes').hide();
                Comum.alerta('success', 'Permissões atualizadas.');
                carregarPerfis();
            }).fail(function (xhr) {
                mostrarErro($('#erro-permissoes'), xhr, 'Não foi possível guardar as permissões.');
            }).always(function () {
                $botao.prop('disabled', false);
            });
        });

        $('#busca-utilizadores').on('input', function () {
            window.clearTimeout(temporizadorBusca);
            temporizadorBusca = window.setTimeout(carregarUtilizadores, 300);
        });
    }

    $(function () {
        Auth.exigirSessao().done(function () {
            Nav.render();
            configurarAbas();
            ligarEventos();

            var pedidos = [];

            if (Auth.pode('perfis.ler')) {
                pedidos.push(carregarPerfis());
            }

            if (Auth.pode('utilizadores.ler')) {
                pedidos.push(carregarUtilizadores());
            }

            if (pedidos.length > 0) {
                $.when.apply($, pedidos).always(function () {
                    if (Auth.pode('utilizadores.ler')) {
                        preencherSelectPerfis('');
                    }
                });
            }
        });
    });
})(window, jQuery);
