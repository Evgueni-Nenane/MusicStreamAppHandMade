/*
 * Página de alteração da própria palavra-passe.
 *
 * O servidor valida a palavra-passe atual e volta a validar a nova; o
 * frontend apenas confirma que os dois campos novos coincidem.
 */
(function (window, $) {
    'use strict';

    function mostrarErro(xhr, fallback) {
        var detalhes = Comum.detalhesErro(xhr);
        var mensagem = Comum.mensagemErro(xhr, fallback);

        if (detalhes && Object.keys(detalhes).length > 0) {
            mensagem = $.map(detalhes, function (valor) {
                return valor;
            }).join(' ');
        }

        $('#erro-senha').removeClass('d-none').text(mensagem);
    }

    $(function () {
        Auth.exigirSessao().done(function () {
            Nav.render();

            if (!Auth.pode('conta.mudar_senha')) {
                $('#form-senha :input').prop('disabled', true);
                Comum.alerta('info', 'Não tem permissão para alterar a palavra-passe.');
            }

            $('#form-senha').on('submit', function (event) {
                event.preventDefault();
                $('#erro-senha').addClass('d-none').text('');

                var atual = $('#senha-atual').val();
                var nova = $('#senha-nova').val();
                var confirmar = $('#senha-confirmar').val();

                if (nova !== confirmar) {
                    $('#erro-senha').removeClass('d-none').text('A confirmação não coincide com a nova palavra-passe.');
                    return;
                }

                var $botao = $('#btn-guardar').prop('disabled', true);

                Api.put('/conta/senha', { atual: atual, nova: nova })
                    .done(function () {
                        $('#form-senha')[0].reset();
                        Comum.alerta('success', 'Palavra-passe alterada com sucesso.');
                    })
                    .fail(function (xhr) {
                        mostrarErro(xhr, 'Não foi possível alterar a palavra-passe.');
                    })
                    .always(function () {
                        $botao.prop('disabled', false);
                    });
            });
        });
    });
})(window, jQuery);
