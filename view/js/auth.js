/*
 * Estado de autenticação do frontend.
 *
 * A fonte de verdade é sempre o servidor: /auth/me devolve o utilizador e a
 * lista de permissões efetivas. O frontend guarda isso apenas em memória para
 * esconder botões. A decisão real continua a ser feita nos middlewares.
 */
(function (window, $) {
    'use strict';

    var estado = {
        utilizador: null,
        permissoes: []
    };

    function carregar() {
        return Api.get('/auth/me').done(function (resposta) {
            var dados = resposta && resposta.dados ? resposta.dados : {};

            estado.utilizador = dados.utilizador || null;
            estado.permissoes = dados.permissoes || [];
        });
    }

    function exigirSessao() {
        return carregar().fail(function (xhr) {
            if (xhr.status === 401) {
                window.location.href = 'login.html';
            }
        });
    }

    function pode(chave) {
        return estado.permissoes.indexOf(chave) !== -1;
    }

    window.Auth = {
        carregar: carregar,
        exigirSessao: exigirSessao,
        pode: pode,
        utilizador: function () {
            return estado.utilizador;
        },
        permissoes: function () {
            return estado.permissoes.slice();
        }
    };
})(window, jQuery);
