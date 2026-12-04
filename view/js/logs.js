/*
 * Página de auditoria.
 *
 * GET /logs devolve as linhas da página, o total e os parâmetros usados.
 * A paginação é feita por limite/offset para não carregar a tabela toda.
 */
(function (window, $) {
    'use strict';

    var limite = 50;
    var offset = 0;
    var total = 0;

    function atualizarPaginacao() {
        var primeiro = total === 0 ? 0 : offset + 1;
        var ultimo = Math.min(offset + limite, total);

        $('#intervalo-logs').text(
            total === 0
                ? 'Sem registos.'
                : 'A mostrar ' + primeiro + '–' + ultimo + ' de ' + total + '.'
        );
        $('#total-logs').text(total + ' registos');
        $('#btn-anterior').prop('disabled', offset <= 0);
        $('#btn-seguinte').prop('disabled', offset + limite >= total);
    }

    function renderizar(lista) {
        var $corpo = $('#tabela-logs').empty();

        if (lista.length === 0) {
            $('<tr>').append(
                $('<td>', { colspan: 5 })
                    .addClass('text-center text-muted py-4')
                    .text('Nenhum registo encontrado.')
            ).appendTo($corpo);

            return;
        }

        $.each(lista, function (_, linha) {
            var $tr = $('<tr>');
            var nome = $.trim((linha.nome || '') + ' ' + (linha.apelido || ''));

            $('<td>').addClass('text-nowrap').text(Comum.formatarHora(linha.hora)).appendTo($tr);
            $('<td>').addClass('fw-semibold').text(Comum.textoOuTraco(nome)).appendTo($tr);
            $('<td>').text(Comum.textoOuTraco(linha.perfil)).appendTo($tr);
            $('<td>').text(Comum.textoOuTraco(linha.email)).appendTo($tr);
            $('<td>').text(linha.accao).appendTo($tr);
            $corpo.append($tr);
        });
    }

    function carregar() {
        var params = {
            limite: limite,
            offset: offset
        };
        var q = $.trim($('#filtro-q').val());
        var de = $('#filtro-de').val();
        var ate = $('#filtro-ate').val();

        if (q !== '') {
            params.q = q;
        }

        if (de) {
            params.de = de;
        }

        if (ate) {
            params.ate = ate;
        }

        return Api.get('/logs', params).done(function (resposta) {
            var lista = resposta && resposta.dados ? resposta.dados : [];
            total = resposta && resposta.total ? resposta.total : 0;
            renderizar(lista);
            atualizarPaginacao();
        }).fail(function (xhr) {
            Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível carregar a auditoria.'));
        });
    }

    $(function () {
        Auth.exigirSessao().done(function () {
            Nav.render();

            $('#form-filtros').on('submit', function (event) {
                event.preventDefault();
                offset = 0;
                carregar();
            });

            $('#btn-limpar').on('click', function () {
                $('#form-filtros')[0].reset();
                offset = 0;
                carregar();
            });

            $('#btn-anterior').on('click', function () {
                offset = Math.max(0, offset - limite);
                carregar();
            });

            $('#btn-seguinte').on('click', function () {
                if (offset + limite < total) {
                    offset += limite;
                    carregar();
                }
            });

            carregar();
        });
    });
})(window, jQuery);
