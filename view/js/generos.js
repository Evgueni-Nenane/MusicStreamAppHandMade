/*
 * Página de géneros.
 *
 * CRUD simples sobre /generos. As permissões escondem botões; o servidor
 * continua a impor generos.criar, generos.editar e generos.remover.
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

        $('#erro-genero').removeClass('d-none').text(mensagem);
    }

    function aplicarPermissoes() {
        if (!Auth.pode('generos.criar')) {
            $('#btn-novo').addClass('d-none');
        }
    }

    function renderizar(lista) {
        var $corpo = $('#tabela-generos').empty();

        if (lista.length === 0) {
            $('<tr>').append(
                $('<td>', { colspan: 3 })
                    .addClass('text-center text-muted py-4')
                    .text('Nenhum género encontrado.')
            ).appendTo($corpo);

            return;
        }

        $.each(lista, function (_, genero) {
            var $linha = $('<tr>').attr('data-codigo', genero.codigo);

            $('<td>').text(genero.codigo).appendTo($linha);
            $('<td>').addClass('fw-semibold').text(genero.nome).appendTo($linha);

            var $acoes = $('<td>').addClass('text-end text-nowrap');

            if (Auth.pode('generos.editar')) {
                $('<button>', { type: 'button', class: 'btn btn-outline-primary btn-sm me-1', title: 'Editar' })
                    .html('<i class="bi bi-pencil"></i>')
                    .attr('data-acao', 'editar')
                    .appendTo($acoes);
            }

            if (Auth.pode('generos.remover')) {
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

        return Api.get('/generos', params).done(function (resposta) {
            cache = resposta && resposta.dados ? resposta.dados : [];
            renderizar(cache);
        }).fail(function (xhr) {
            Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível carregar os géneros.'));
        });
    }

    function abrirNovo() {
        $('#form-genero')[0].reset();
        $('#genero-codigo').val('');
        $('#erro-genero').addClass('d-none').text('');
        $('#titulo-modal-genero').text('Novo Género');
        modal('modal-genero').show();
    }

    function abrirEdicao(codigo) {
        var genero = null;

        $.each(cache, function (_, item) {
            if (item.codigo === codigo) {
                genero = item;
                return false;
            }
        });

        if (!genero) {
            return;
        }

        $('#form-genero')[0].reset();
        $('#genero-codigo').val(genero.codigo);
        $('#genero-nome').val(genero.nome);
        $('#erro-genero').addClass('d-none').text('');
        $('#titulo-modal-genero').text('Editar Género');
        modal('modal-genero').show();
    }

    function ligarEventos() {
        $('#btn-novo').on('click', abrirNovo);

        $('#tabela-generos').on('click', 'button[data-acao]', function () {
            var codigo = parseInt($(this).closest('tr').attr('data-codigo'), 10);

            if ($(this).attr('data-acao') === 'editar') {
                abrirEdicao(codigo);
                return;
            }

            if (!window.confirm('Remover este género?')) {
                return;
            }

            Api.delete('/generos', { codigo: codigo }).done(function () {
                Comum.alerta('success', 'Género removido.');
                carregar();
            }).fail(function (xhr) {
                Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível remover o género.'));
            });
        });

        $('#form-genero').on('submit', function (event) {
            event.preventDefault();
            $('#erro-genero').addClass('d-none').text('');

            var nome = $.trim($('#genero-nome').val());
            var codigo = $('#genero-codigo').val();
            var pedido = codigo
                ? Api.put('/generos', { codigo: parseInt(codigo, 10), nome: nome })
                : Api.post('/generos', { nome: nome });

            pedido.done(function () {
                modal('modal-genero').hide();
                Comum.alerta('success', codigo ? 'Género atualizado.' : 'Género criado.');
                carregar();
            }).fail(function (xhr) {
                mostrarErro(xhr, 'Não foi possível guardar o género.');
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
