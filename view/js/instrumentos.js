/*
 * Página de instrumentos.
 *
 * 1. /auth/me decide se há sessão e quais as permissões.
 * 2. A lista vem de GET /instrumentos.
 * 3. Criar e remover usam POST e DELETE.
 *
 * Os botões são escondidos por permissão apenas para melhorar a experiência.
 * Quem tentar o pedido diretamente continua a receber 403 do middleware.
 */
(function ($) {
    'use strict';

    var temporizadorBusca = null;
    var temporizadorAlerta = null;

    function mostrarAlerta(tipo, mensagem) {
        var $alerta = $('#alerta');

        $alerta
            .removeClass('d-none alert-success alert-danger alert-info')
            .addClass('alert-' + tipo)
            .text(mensagem);

        window.clearTimeout(temporizadorAlerta);
        temporizadorAlerta = window.setTimeout(function () {
            $alerta.addClass('d-none');
        }, 4000);
    }

    function aplicarPermissoes() {
        if (!Auth.pode('instrumentos.criar')) {
            $('#card-novo').addClass('d-none');
            $('#card-lista').removeClass('col-md-8').addClass('col-12');
        }

        if (!Auth.pode('instrumentos.remover')) {
            $('#btn-remover').addClass('d-none');
        }
    }

    function mostrarUtilizador() {
        var utilizador = Auth.utilizador();

        if (!utilizador) {
            return;
        }

        var perfil = utilizador.perfil && utilizador.perfil.nome
            ? utilizador.perfil.nome
            : 'sem perfil';

        $('#utilizador-info').text(utilizador.nome + ' (' + perfil + ')');
    }

    function criarLinha(instrumento) {
        var $linha = $('<tr>').addClass('linha-item');

        $('<td>').append(
            $('<input>', {
                type: 'radio',
                name: 'sel',
                class: 'form-check-input',
                value: instrumento.codigo
            })
        ).appendTo($linha);

        $('<td>').text(instrumento.codigo).appendTo($linha);
        $('<td>').addClass('fw-semibold').text(instrumento.nome).appendTo($linha);

        return $linha;
    }

    function carregar(q) {
        var params = q ? { q: q } : {};

        return Api.get('/instrumentos', params).done(function (resposta) {
            var lista = resposta && resposta.dados ? resposta.dados : [];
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
                $corpo.append(criarLinha(instrumento));
            });
        });
    }

    function instrumentoSelecionado() {
        var valor = $('input[name="sel"]:checked').val();

        return valor ? parseInt(valor, 10) : null;
    }

    $(function () {
        Auth.exigirSessao()
            .done(function () {
                mostrarUtilizador();
                aplicarPermissoes();
                carregar('');

                $('#form-instrumento').on('submit', function (event) {
                    event.preventDefault();

                    var nome = $.trim($('#nome_instrumento').val());

                    if (nome === '') {
                        mostrarAlerta('danger', 'O nome do instrumento é obrigatório.');
                        return;
                    }

                    Api.post('/instrumentos', { nome: nome })
                        .done(function () {
                            $('#nome_instrumento').val('');
                            mostrarAlerta('success', 'Instrumento adicionado com sucesso.');
                            carregar($.trim($('#busca').val()));
                        })
                        .fail(function (xhr) {
                            var mensagem = xhr.responseJSON && xhr.responseJSON.mensagem
                                ? xhr.responseJSON.mensagem
                                : 'Não foi possível adicionar o instrumento.';

                            mostrarAlerta('danger', mensagem);
                        });
                });

                $('#btn-remover').on('click', function () {
                    var id = instrumentoSelecionado();

                    if (id === null) {
                        mostrarAlerta('info', 'Selecione um instrumento primeiro.');
                        return;
                    }

                    if (!window.confirm('Remover este instrumento?')) {
                        return;
                    }

                    Api.delete('/instrumentos', { codigo: id })
                        .done(function () {
                            mostrarAlerta('success', 'Instrumento removido.');
                            carregar($.trim($('#busca').val()));
                        })
                        .fail(function (xhr) {
                            var mensagem = xhr.responseJSON && xhr.responseJSON.mensagem
                                ? xhr.responseJSON.mensagem
                                : 'Não foi possível remover o instrumento.';

                            mostrarAlerta('danger', mensagem);
                        });
                });

                $('#tabela-instrumentos').on('click', '.linha-item', function (event) {
                    if (!$(event.target).is('input[type="radio"]')) {
                        $(this).find('input[type="radio"]').prop('checked', true);
                    }

                    $('.linha-item').removeClass('table-primary');
                    $(this).addClass('table-primary');
                });

                $('#busca').on('input', function () {
                    var q = $.trim($(this).val());

                    window.clearTimeout(temporizadorBusca);
                    temporizadorBusca = window.setTimeout(function () {
                        carregar(q);
                    }, 300);
                });

                $('#btn-logout').on('click', function () {
                    Api.post('/auth/logout').always(function () {
                        window.location.href = 'login.html';
                    });
                });
            })
            .fail(function (xhr) {
                if (xhr.status !== 401) {
                    mostrarAlerta('danger', 'Não foi possível contactar a API. As rotas ainda não estão implementadas.');
                }
            });
    });
})(jQuery);
