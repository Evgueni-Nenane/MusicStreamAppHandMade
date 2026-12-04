/*
 * Página de login.
 *
 * O formulário não faz submit tradicional: envia JSON para /auth/login.
 * Em caso de sucesso, o servidor cria a sessão e a página segue para a
 * listagem de discos. Em caso de falha, mostra a mensagem devolvida pela API.
 */
(function ($) {
    'use strict';

    $(function () {
        $('#mostrar-senha').on('change', function () {
            $('#password').attr('type', this.checked ? 'text' : 'password');
        });

        $('#form-login').on('submit', function (event) {
            event.preventDefault();

            var $erro = $('#login-erro').addClass('d-none').text('');
            var email = $.trim($('#email').val());
            var password = $('#password').val();

            if (email === '' || password === '') {
                $erro.text('Preencha o email e a palavra-passe.').removeClass('d-none');
                return;
            }

            var $botao = $('#btn-entrar').prop('disabled', true);

            Api.post('/auth/login', { email: email, password: password })
                .done(function () {
                    window.location.href = 'discos.html';
                })
                .fail(function (xhr) {
                    var mensagem = xhr.responseJSON && xhr.responseJSON.mensagem
                        ? xhr.responseJSON.mensagem
                        : 'Não foi possível iniciar sessão.';

                    $erro.text(mensagem).removeClass('d-none');
                })
                .always(function () {
                    $botao.prop('disabled', false);
                });
        });
    });
})(jQuery);
