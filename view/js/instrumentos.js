/*
 * Página de instrumentos.
 *
 * CRUD simples sobre /instrumentos. As permissões escondem botões; o
 * servidor continua a impor instrumentos.criar, editar e remover.
 */
(function (window, $) {
    'use strict';

    var temporizadorBusca = null;
    var cache = [];

    function modal(id) {
        return window.bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
    }

    function mostrarErro(xhr, fallback) {
        var detalhes = Comum.detalhesErro(xhr);
        var mensagem = Comum.mensagemErro(xhr, fallback);

        if (detalhes && Object.keys(detalhes).length > 0) {
            mensagem = $.map(detalhes, function (valor) {
                return valor;
            }).join(' ');
        }

        $('#erro-instrumento').removeClass('d-none').text(mensagem);
    }

    function aplicarPermissoes() {
        if (!Auth.pode('instrumentos.criar')) {
            $('#btn-novo').addClass('d-none');
        }
    }

    function renderizar(lista) {
        var $corpo = $('#tabela-instrumentos').empty();

        if (lista.length === 0) {
            $('<tr>').append(
                $('<td>', { colspan: 3 })
                    .addClass('text-center text-muted py-4')
                    .text('Nenhum instrumento encontrado.')
            ).appendTo($corpo);

            return;
        }

        $.each(lista, function (_, instrumento) {
            var $linha = $('<tr>').attr('data-codigo', instrumento.codigo);

            $('<td>').text(instrumento.codigo).appendTo($linha);
            $('<td>').addClass('fw-semibold').text(instrumento.nome).appendTo($linha);

            var $acoes = $('<td>').addClass('text-end text-nowrap');

            if (Auth.pode('instrumentos.editar')) {
                $('<button>', { type: 'button', class: 'btn btn-outline-primary btn-sm me-1', title: 'Editar' })
                    .html('<i class="bi bi-pencil"></i>')
                    .attr('data-acao', 'editar')
                    .appendTo($acoes);
            }

            if (Auth.pode('instrumentos.remover')) {
                $('<button>', { type: 'button', class: 'btn btn-outline-danger btn-sm', title: 'Remover' })
                    .html('<i class="bi bi-trash"></i>')
                    .attr('data-acao', 'remover')
                    .appendTo($acoes);
            }

            $acoes.appendTo($linha);
            $corpo.append($linha);
        });
    }

    function carregar() {
        var q = $.trim($('#busca').val());
        var params = q !== '' ? { q: q } : {};

        return Api.get('/instrumentos', params).done(function (resposta) {
            cache = resposta && resposta.dados ? resposta.dados : [];
            renderizar(cache);
        }).fail(function (xhr) {
            Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível carregar os instrumentos.'));
        });
    }

    function abrirNovo() {
        $('#form-instrumento')[0].reset();
        $('#instrumento-codigo').val('');
        $('#erro-instrumento').addClass('d-none').text('');
        $('#titulo-modal-instrumento').text('Novo Instrumento');
        modal('modal-instrumento').show();
    }

    function abrirEdicao(codigo) {
        var instrumento = null;

        $.each(cache, function (_, item) {
            if (item.codigo === codigo) {
                instrumento = item;
                return false;
            }
        });

        if (!instrumento) {
            return;
        }

        $('#form-instrumento')[0].reset();
        $('#instrumento-codigo').val(instrumento.codigo);
        $('#instrumento-nome').val(instrumento.nome);
        $('#erro-instrumento').addClass('d-none').text('');
        $('#titulo-modal-instrumento').text('Editar Instrumento');
        modal('modal-instrumento').show();
    }

    function ligarEventos() {
        $('#btn-novo').on('click', abrirNovo);

        $('#tabela-instrumentos').on('click', 'button[data-acao]', function () {
            var codigo = parseInt($(this).closest('tr').attr('data-codigo'), 10);

            if ($(this).attr('data-acao') === 'editar') {
                abrirEdicao(codigo);
                return;
            }

            if (!window.confirm('Remover este instrumento?')) {
                return;
            }

            Api.delete('/instrumentos', { codigo: codigo }).done(function () {
                Comum.alerta('success', 'Instrumento removido.');
                carregar();
            }).fail(function (xhr) {
                Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível remover o instrumento.'));
            });
        });

        $('#form-instrumento').on('submit', function (event) {
            event.preventDefault();
            $('#erro-instrumento').addClass('d-none').text('');

            var nome = $.trim($('#instrumento-nome').val());
            var codigo = $('#instrumento-codigo').val();
            var pedido = codigo
                ? Api.put('/instrumentos', { codigo: parseInt(codigo, 10), nome: nome })
                : Api.post('/instrumentos', { nome: nome });

            pedido.done(function () {
                modal('modal-instrumento').hide();
                Comum.alerta('success', codigo ? 'Instrumento atualizado.' : 'Instrumento criado.');
                carregar();
            }).fail(function (xhr) {
                mostrarErro(xhr, 'Não foi possível guardar o instrumento.');
            });
        });

        $('#busca').on('input', function () {
            window.clearTimeout(temporizadorBusca);
            temporizadorBusca = window.setTimeout(carregar, 300);
        });
    }

    $(function () {
        Auth.exigirSessao().done(function () {
            Nav.render();
            aplicarPermissoes();
            ligarEventos();
            carregar();
        });
    });
})(window, jQuery);
