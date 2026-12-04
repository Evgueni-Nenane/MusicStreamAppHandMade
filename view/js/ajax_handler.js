/*
 * Tratamento global dos erros que fazem sentido em qualquer página.
 *
 * 401 -> volta ao login (exceto no próprio pedido de login).
 * 403 -> avisa que a ação não está autorizada.
 * 500 -> mensagem genérica; o detalhe fica no log do servidor.
 *
 * Erros de validação (422) são tratados pela página, que conhece os campos.
 */
(function ($) {
    'use strict';

    $(document).ajaxError(function (event, xhr, settings) {
        var url = settings && settings.url ? settings.url : '';
        var ehPedidoDeLogin = /\/auth\/login$/.test(url);

        if (xhr.status === 401 && !ehPedidoDeLogin) {
            window.location.href = 'login.html';
            return;
        }

        if (xhr.status === 403) {
            window.alert('Não tem permissão para esta ação.');
            return;
        }

        if (xhr.status === 500) {
            window.alert('Ocorreu um erro no servidor. Tente novamente mais tarde.');
        }
    });
})(jQuery);
