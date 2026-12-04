/*
 * Utilitários partilhados pelas páginas AJAX.
 *
 * Mantém as páginas pequenas: alertas, leitura de erros da API, selects
 * simples, selects múltiplos e formatação de valores.
 */
(function (window, $) {
    'use strict';

    var temporizadorAlerta = null;

    function alerta(tipo, mensagem) {
        var $alerta = $('#alerta');

        if (!$alerta.length) {
            window.alert(mensagem);
            return;
        }

        $alerta
            .removeClass('d-none alert-success alert-danger alert-info alert-warning')
            .addClass('alert-' + tipo)
            .text(mensagem);

        window.clearTimeout(temporizadorAlerta);
        temporizadorAlerta = window.setTimeout(function () {
            $alerta.addClass('d-none');
        }, 5000);
    }

    function mensagemErro(xhr, fallback) {
        if (xhr && xhr.responseJSON) {
            if (xhr.responseJSON.mensagem) {
                return xhr.responseJSON.mensagem;
            }

            if (xhr.responseJSON.erro === 'SEM_PERMISSAO') {
                return 'Não tem permissão para esta ação.';
            }
        }

        return fallback || 'Não foi possível concluir a operação.';
    }

    function detalhesErro(xhr) {
        return xhr && xhr.responseJSON && xhr.responseJSON.detalhes
            ? xhr.responseJSON.detalhes
            : {};
    }

    function preencherSelect($select, itens, valor, placeholder) {
        $select.empty();

        if (placeholder) {
            $('<option>', { value: '', text: placeholder }).appendTo($select);
        }

        $.each(itens || [], function (_, item) {
            $('<option>', {
                value: item.codigo,
                text: item.nome
            }).appendTo($select);
        });

        if (valor !== undefined && valor !== null) {
            $select.val(String(valor));
        }
    }

    function preencherMultiplos($select, itens, valores) {
        $select.empty();

        $.each(itens || [], function (_, item) {
            $('<option>', {
                value: item.codigo,
                text: item.nome
            }).appendTo($select);
        });

        var selecionados = $.map(valores || [], function (valor) {
            return String(valor);
        });

        $select.val(selecionados);
    }

    function valoresMultiplos($select) {
        var valores = $select.val();

        if (!valores) {
            return [];
        }

        return $.map(valores, function (valor) {
            return parseInt(valor, 10);
        });
    }

    function formatarPreco(valor) {
        if (valor === null || valor === undefined || valor === '') {
            return '—';
        }

        return Number(valor).toFixed(2) + ' €';
    }

    function formatarData(valor) {
        if (!valor) {
            return '—';
        }

        var partes = String(valor).split('-');

        if (partes.length !== 3) {
            return valor;
        }

        return partes[2] + '/' + partes[1] + '/' + partes[0];
    }

    function formatarHora(valor) {
        if (!valor) {
            return '—';
        }

        return String(valor).replace('T', ' ').substring(0, 19);
    }

    function textoOuTraco(valor) {
        return valor === null || valor === undefined || valor === '' ? '—' : valor;
    }

    window.Comum = {
        alerta: alerta,
        mensagemErro: mensagemErro,
        detalhesErro: detalhesErro,
        preencherSelect: preencherSelect,
        preencherMultiplos: preencherMultiplos,
        valoresMultiplos: valoresMultiplos,
        formatarPreco: formatarPreco,
        formatarData: formatarData,
        formatarHora: formatarHora,
        textoOuTraco: textoOuTraco
    };
})(window, jQuery);
