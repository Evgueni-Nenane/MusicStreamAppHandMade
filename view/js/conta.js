/*
 * Página da conta do próprio utilizador.
 *
 * GET /conta devolve o perfil completo. PUT /conta atualiza os dados
 * pessoais; a alteração de palavra-passe vive em mudar-senha.html.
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

        $('#erro-conta').removeClass('d-none').text(mensagem);
    }

    function preencher(utilizador) {
        $('#conta-nome').val(utilizador.nome);
        $('#conta-apelido').val(utilizador.apelido);
        $('#conta-genero').val(utilizador.genero);
        $('#conta-contacto').val(utilizador.contacto);
        $('#conta-email').val(utilizador.email);
        $('#conta-username').text(Comum.textoOuTraco(utilizador.username));
        $('#conta-perfil').text(utilizador.perfil ? utilizador.perfil.nome : '—');
        $('#conta-codigo').text(utilizador.codigo);
    }

    function carregar() {
        return Api.get('/conta').done(function (resposta) {
            if (resposta && resposta.dados) {
                preencher(resposta.dados);
            }
        }).fail(function (xhr) {
            Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível carregar a conta.'));
        });
    }

    $(function () {
        Auth.exigirSessao().done(function () {
            Nav.render();

            if (!Auth.pode('conta.editar')) {
                $('#form-conta :input').prop('disabled', true);
                $('#btn-guardar-conta').addClass('d-none');
            }

            carregar();

            $('#form-conta').on('submit', function (event) {
                event.preventDefault();
                $('#erro-conta').addClass('d-none').text('');

                var dados = {
                    nome: $.trim($('#conta-nome').val()),
                    apelido: $.trim($('#conta-apelido').val()),
                    genero: $.trim($('#conta-genero').val()),
                    contacto: $.trim($('#conta-contacto').val()),
                    email: $.trim($('#conta-email').val())
                };

                Api.put('/conta', dados).done(function (resposta) {
                    Comum.alerta('success', 'Conta atualizada.');
                    preencher(resposta && resposta.dados ? resposta.dados : dados);
                    Auth.carregar().done(Nav.render);
                }).fail(function (xhr) {
                    mostrarErro(xhr, 'Não foi possível atualizar a conta.');
                });
            });
        });
    });
})(window, jQuery);
