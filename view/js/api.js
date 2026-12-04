    /*
 * Cliente AJAX da API.
 *
 * Todos os pedidos passam por aqui para que o endereço base e os cabeçalhos
 * fiquem num único sítio. O backend ainda não tem rotas: este ficheiro define
 * o contrato que a próxima fase vai implementar.
 */
(function (window, $) {
    'use strict';

    var BASE = '/api/v1';

    function pedido(method, caminho, opcoes) {
        opcoes = opcoes || {};

        var configuracao = {
            url: BASE + caminho,
            method: method,
            dataType: 'json',
            headers: { Accept: 'application/json' }
        };

        if (opcoes.params) {
            configuracao.data = opcoes.params;
        }

        if (opcoes.body !== undefined) {
            configuracao.contentType = 'application/json; charset=utf-8';
            configuracao.data = JSON.stringify(opcoes.body);
        }

        return $.ajax(configuracao);
    }

    window.Api = {
        base: BASE,

        get: function (caminho, params) {
            return pedido('GET', caminho, { params: params });
        },

        post: function (caminho, body) {
            return pedido('POST', caminho, { body: body });
        },

        put: function (caminho, body) {
            return pedido('PUT', caminho, { body: body });
        },

        delete: function (caminho, params) {
            return pedido('DELETE', caminho, { params: params });
        }
    };
})(window, jQuery);
