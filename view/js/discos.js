/*
 * Página de discos e faixas.
 *
 * A lista vem de GET /discos. O detalhe vem de GET /discos/detalhe e inclui
 * os nomes enriquecidos das relações e as faixas. Os seletores dos modais
 * são preenchidos por /generos, /artistas/opcoes e /producao/opcoes.
 *
 * Esconder botões é apenas conforto visual: cada pedido continua a ser
 * autorizado pelo PermissionMiddleware.
 */
(function (window, $) {
    'use strict';

    var temporizadorBusca = null;
    var discoAtual = null;
    var opcoes = {
        generos: [],
        artistas: { musico: [], cantor: [], compositor: [] },
        producao: { produtor: [], gravadora: [], editora: [] }
    };

    function modal(id) {
        return window.bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
    }

    function mostrarErro($alvo, xhr, fallback) {
        var detalhes = Comum.detalhesErro(xhr);
        var mensagem = Comum.mensagemErro(xhr, fallback);

        if (detalhes && Object.keys(detalhes).length > 0) {
            mensagem = $.map(detalhes, function (valor) {
                return valor;
            }).join(' ');
        }

        $alvo.removeClass('d-none').text(mensagem);
    }

    function limparErro($alvo) {
        $alvo.addClass('d-none').text('');
    }

    function aplicarPermissoes() {
        if (!Auth.pode('discos.criar')) {
            $('#btn-novo-disco').addClass('d-none');
        }

        if (!Auth.pode('faixas.criar')) {
            $('#btn-nova-faixa').addClass('d-none');
        }
    }

    function carregarOpcoes() {
        var pedidos = [
            Api.get('/generos'),
            Api.get('/artistas/opcoes'),
            Api.get('/producao/opcoes')
        ];

        return $.when.apply($, pedidos).done(function (generos, artistas, producao) {
            opcoes.generos = generos && generos.dados ? generos.dados : [];
            opcoes.artistas = artistas && artistas.dados ? artistas.dados : opcoes.artistas;
            opcoes.producao = producao && producao.dados ? producao.dados : opcoes.producao;
        });
    }

    function preencherSelectsDisco() {
        Comum.preencherSelect(
            $('#disco-editora'),
            opcoes.producao.editora || [],
            '',
            'Sem editora'
        );

        Comum.preencherMultiplos($('#disco-generos'), opcoes.generos, []);
        Comum.preencherMultiplos($('#disco-gravadoras'), opcoes.producao.gravadora || [], []);
        Comum.preencherMultiplos($('#disco-musicos'), opcoes.artistas.musico || [], []);
        Comum.preencherMultiplos($('#disco-cantores'), opcoes.artistas.cantor || [], []);
        Comum.preencherMultiplos($('#disco-compositores'), opcoes.artistas.compositor || [], []);
        Comum.preencherMultiplos($('#disco-produtores'), opcoes.producao.produtor || [], []);
    }

    function preencherSelectsFaixa() {
        Comum.preencherMultiplos($('#faixa-cantores'), opcoes.artistas.cantor || [], []);
        Comum.preencherMultiplos($('#faixa-compositores'), opcoes.artistas.compositor || [], []);
        Comum.preencherMultiplos($('#faixa-musicos'), opcoes.artistas.musico || [], []);
        Comum.preencherMultiplos($('#faixa-produtores'), opcoes.producao.produtor || [], []);
    }

    function listaDiscos() {
        var q = $.trim($('#busca').val());
        var params = q ? { q: q } : {};

        return Api.get('/discos', params).done(function (resposta) {
            var lista = resposta && resposta.dados ? resposta.dados : [];
            var $corpo = $('#tabela-discos').empty();

            if (lista.length === 0) {
                $('<tr>').append(
                    $('<td>', { colspan: 8 })
                        .addClass('text-center text-muted py-4')
                        .text('Nenhum disco encontrado.')
                ).appendTo($corpo);

                return;
            }

            $.each(lista, function (_, disco) {
                var $linha = $('<tr>').addClass('linha-item').attr('data-codigo', disco.codigo);

                $('<td>').text(disco.codigo).appendTo($linha);
                $('<td>').addClass('fw-semibold').text(disco.titulo).appendTo($linha);
                $('<td>').text(Comum.textoOuTraco(disco.anoEdicao)).appendTo($linha);
                $('<td>').text(Comum.textoOuTraco(disco.generosNomes)).appendTo($linha);
                $('<td>').text(Comum.textoOuTraco(disco.editoraNome)).appendTo($linha);
                $('<td>').addClass('text-center').text(disco.totalFaixas || 0).appendTo($linha);
                $('<td>').text(Comum.formatarPreco(disco.preco)).appendTo($linha);

                var $acoes = $('<td>').addClass('text-end text-nowrap');

                if (Auth.pode('discos.editar')) {
                    $('<button>', { type: 'button', class: 'btn btn-outline-primary btn-sm me-1', title: 'Editar' })
                        .html('<i class="bi bi-pencil"></i>')
                        .attr('data-acao', 'editar')
                        .appendTo($acoes);
                }

                if (Auth.pode('discos.remover')) {
                    $('<button>', { type: 'button', class: 'btn btn-outline-danger btn-sm', title: 'Remover' })
                        .html('<i class="bi bi-trash"></i>')
                        .attr('data-acao', 'remover')
                        .appendTo($acoes);
                }

                $acoes.appendTo($linha);
                $corpo.append($linha);
            });
        });
    }

    function cartao(nome, valor) {
        return ''
            + '<div class="col-sm-6 col-lg-4">'
            + '  <div class="border rounded p-2 h-100">'
            + '    <div class="text-muted small text-uppercase">' + nome + '</div>'
            + '    <div class="fw-semibold">' + valor + '</div>'
            + '  </div>'
            + '</div>';
    }

    function nomes(lista) {
        if (!lista || lista.length === 0) {
            return '—';
        }

        return $.map(lista, function (item) {
            return item.nome;
        }).join(', ');
    }

    function listaFaixas(faixas) {
        var $corpo = $('#tabela-faixas').empty();

        if (!faixas || faixas.length === 0) {
            $('<tr>').append(
                $('<td>', { colspan: 7 })
                    .addClass('text-center text-muted py-4')
                    .text('Este disco ainda não tem faixas.')
            ).appendTo($corpo);

            return;
        }

        $.each(faixas, function (_, faixa) {
            var $linha = $('<tr>').attr('data-codigo', faixa.codigo);

            $('<td>').text(faixa.numero).appendTo($linha);
            $('<td>').addClass('fw-semibold').text(faixa.nome).appendTo($linha);
            $('<td>').text(Comum.textoOuTraco(faixa.artistaPrincipal)).appendTo($linha);
            $('<td>').text(Comum.textoOuTraco(faixa.duracao)).appendTo($linha);
            $('<td>').text(nomes(faixa.cantores)).appendTo($linha);
            $('<td>').text(nomes(faixa.musicos)).appendTo($linha);

            var $acoes = $('<td>').addClass('text-end text-nowrap');

            if (Auth.pode('faixas.editar')) {
                $('<button>', { type: 'button', class: 'btn btn-outline-primary btn-sm me-1', title: 'Editar faixa' })
                    .html('<i class="bi bi-pencil"></i>')
                    .attr('data-acao', 'editar-faixa')
                    .appendTo($acoes);
            }

            if (Auth.pode('faixas.remover')) {
                $('<button>', { type: 'button', class: 'btn btn-outline-danger btn-sm', title: 'Remover faixa' })
                    .html('<i class="bi bi-trash"></i>')
                    .attr('data-acao', 'remover-faixa')
                    .appendTo($acoes);
            }

            $acoes.appendTo($linha);
            $corpo.append($linha);
        });
    }

    function mostrarDetalhe(codigo) {
        return Api.get('/discos/detalhe', { codigo: codigo }).done(function (resposta) {
            var dados = resposta && resposta.dados ? resposta.dados : null;

            if (!dados) {
                return;
            }

            discoAtual = dados;
            var disco = dados.disco;
            var subtitulo = [];

            if (disco.anoEdicao) {
                subtitulo.push(disco.anoEdicao);
            }

            if (disco.editoraNome) {
                subtitulo.push(disco.editoraNome);
            }

            if (disco.generosNomes) {
                subtitulo.push(disco.generosNomes);
            }

            $('#detalhe-titulo').text(disco.titulo);
            $('#detalhe-subtitulo').text(subtitulo.join(' · '));

            var html = '<div class="row g-2">'
                + cartao('Preço', Comum.formatarPreco(disco.preco))
                + cartao('Data de edição', Comum.formatarData(disco.dataEdicao))
                + cartao('Editora', Comum.textoOuTraco(disco.editoraNome))
                + cartao('Géneros', nomes(dados.generos))
                + cartao('Gravadoras', nomes(dados.gravadoras))
                + cartao('Produtores', nomes(dados.produtores))
                + cartao('Cantores', nomes(dados.cantores))
                + cartao('Compositores', nomes(dados.compositores))
                + cartao('Músicos', nomes(dados.musicos))
                + '</div>';

            $('#detalhe-conteudo').html(html);
            listaFaixas(dados.faixas);

            if (!Auth.pode('discos.editar')) {
                $('#btn-editar-disco').addClass('d-none');
            } else {
                $('#btn-editar-disco').removeClass('d-none');
            }

            if (!Auth.pode('discos.remover')) {
                $('#btn-remover-disco').addClass('d-none');
            } else {
                $('#btn-remover-disco').removeClass('d-none');
            }

            $('#painel-detalhe').removeClass('d-none');
            $('#painel-detalhe')[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
        }).fail(function (xhr) {
            Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível carregar o disco.'));
        });
    }

    function abrirNovoDisco() {
        limparErro($('#erro-disco'));
        $('#form-disco')[0].reset();
        $('#disco-codigo').val('');
        $('#titulo-modal-disco').text('Novo Disco');
        preencherSelectsDisco();
        modal('modal-disco').show();
    }

    function abrirEdicaoDisco() {
        if (!discoAtual) {
            return;
        }

        var disco = discoAtual.disco;
        limparErro($('#erro-disco'));
        $('#form-disco')[0].reset();
        $('#disco-codigo').val(disco.codigo);
        $('#disco-titulo').val(disco.titulo);
        $('#disco-genero').val(disco.genero);
        $('#disco-preco').val(disco.preco);
        $('#disco-ano').val(disco.anoEdicao);
        $('#disco-data').val(disco.dataEdicao);
        $('#titulo-modal-disco').text('Editar Disco');

        preencherSelectsDisco();
        $('#disco-editora').val(disco.editora ? String(disco.editora) : '');
        Comum.preencherMultiplos($('#disco-generos'), opcoes.generos, disco.generos || []);
        Comum.preencherMultiplos($('#disco-gravadoras'), opcoes.producao.gravadora || [], disco.gravadoras || []);
        Comum.preencherMultiplos($('#disco-musicos'), opcoes.artistas.musico || [], disco.musicos || []);
        Comum.preencherMultiplos($('#disco-cantores'), opcoes.artistas.cantor || [], disco.cantores || []);
        Comum.preencherMultiplos($('#disco-compositores'), opcoes.artistas.compositor || [], disco.compositores || []);
        Comum.preencherMultiplos($('#disco-produtores'), opcoes.producao.produtor || [], disco.produtores || []);

        modal('modal-disco').show();
    }

    function recolherDisco() {
        var editora = $('#disco-editora').val();
        var preco = $.trim($('#disco-preco').val());
        var ano = $.trim($('#disco-ano').val());
        var data = $.trim($('#disco-data').val());

        return {
            titulo: $.trim($('#disco-titulo').val()),
            genero: $.trim($('#disco-genero').val()),
            preco: preco === '' ? null : Number(preco),
            anoEdicao: ano === '' ? null : parseInt(ano, 10),
            dataEdicao: data === '' ? null : data,
            editora: editora === '' || editora === null ? null : parseInt(editora, 10),
            generos: Comum.valoresMultiplos($('#disco-generos')),
            gravadoras: Comum.valoresMultiplos($('#disco-gravadoras')),
            musicos: Comum.valoresMultiplos($('#disco-musicos')),
            cantores: Comum.valoresMultiplos($('#disco-cantores')),
            compositores: Comum.valoresMultiplos($('#disco-compositores')),
            produtores: Comum.valoresMultiplos($('#disco-produtores'))
        };
    }

    function proximoNumero(faixas) {
        var maximo = 0;

        $.each(faixas || [], function (_, faixa) {
            var numero = parseInt(faixa.numero, 10);

            if (!isNaN(numero) && numero > maximo) {
                maximo = numero;
            }
        });

        return maximo + 1;
    }

    function abrirNovaFaixa() {
        if (!discoAtual) {
            return;
        }

        limparErro($('#erro-faixa'));
        $('#form-faixa')[0].reset();
        $('#faixa-codigo').val('');
        $('#faixa-disco').val(discoAtual.disco.codigo);
        $('#faixa-numero').val(proximoNumero(discoAtual.faixas));
        $('#titulo-modal-faixa').text('Nova Faixa');
        preencherSelectsFaixa();
        modal('modal-faixa').show();
    }

    function abrirEdicaoFaixa(codigo) {
        Api.get('/faixas/detalhe', { codigo: codigo }).done(function (resposta) {
            var faixa = resposta && resposta.dados ? resposta.dados : null;

            if (!faixa) {
                return;
            }

            limparErro($('#erro-faixa'));
            $('#form-faixa')[0].reset();
            $('#faixa-codigo').val(faixa.codigo);
            $('#faixa-disco').val(faixa.idDisco);
            $('#faixa-numero').val(faixa.numero);
            $('#faixa-nome').val(faixa.nome);
            $('#faixa-duracao').val(faixa.duracao);
            $('#faixa-artista').val(faixa.artistaPrincipal);
            $('#titulo-modal-faixa').text('Editar Faixa');

            preencherSelectsFaixa();
            Comum.preencherMultiplos($('#faixa-cantores'), opcoes.artistas.cantor || [], codigos(faixa.cantores));
            Comum.preencherMultiplos($('#faixa-compositores'), opcoes.artistas.compositor || [], codigos(faixa.compositores));
            Comum.preencherMultiplos($('#faixa-musicos'), opcoes.artistas.musico || [], codigos(faixa.musicos));
            Comum.preencherMultiplos($('#faixa-produtores'), opcoes.producao.produtor || [], codigos(faixa.produtores));

            modal('modal-faixa').show();
        }).fail(function (xhr) {
            Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível carregar a faixa.'));
        });
    }

    function codigos(lista) {
        return $.map(lista || [], function (item) {
            return item.codigo;
        });
    }

    function recolherFaixa() {
        var duracao = $.trim($('#faixa-duracao').val());

        return {
            idDisco: parseInt($('#faixa-disco').val(), 10),
            numero: parseInt($('#faixa-numero').val(), 10),
            nome: $.trim($('#faixa-nome').val()),
            artistaPrincipal: $.trim($('#faixa-artista').val()),
            duracao: duracao === '' ? '' : duracao,
            cantores: Comum.valoresMultiplos($('#faixa-cantores')),
            compositores: Comum.valoresMultiplos($('#faixa-compositores')),
            musicos: Comum.valoresMultiplos($('#faixa-musicos')),
            produtores: Comum.valoresMultiplos($('#faixa-produtores'))
        };
    }

    function ligarEventos() {
        $('#btn-novo-disco').on('click', abrirNovoDisco);
        $('#btn-editar-disco').on('click', abrirEdicaoDisco);
        $('#btn-nova-faixa').on('click', abrirNovaFaixa);

        $('#btn-remover-disco').on('click', function () {
            if (!discoAtual || !window.confirm('Remover o disco "' + discoAtual.disco.titulo + '"?')) {
                return;
            }

            var codigo = discoAtual.disco.codigo;

            Api.delete('/discos', { codigo: codigo }).done(function () {
                Comum.alerta('success', 'Disco removido.');
                discoAtual = null;
                $('#painel-detalhe').addClass('d-none');
                listaDiscos();
            }).fail(function (xhr) {
                Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível remover o disco.'));
            });
        });

        $('#tabela-discos').on('click', 'tr[data-codigo]', function (event) {
            var $botao = $(event.target).closest('button');

            if ($botao.length > 0) {
                return;
            }

            mostrarDetalhe(parseInt($(this).attr('data-codigo'), 10));
        });

        $('#tabela-discos').on('click', 'button[data-acao]', function (event) {
            event.stopPropagation();

            var codigo = parseInt($(this).closest('tr').attr('data-codigo'), 10);

            if ($(this).attr('data-acao') === 'editar') {
                Api.get('/discos/detalhe', { codigo: codigo }).done(function (resposta) {
                    discoAtual = resposta && resposta.dados ? resposta.dados : null;
                    abrirEdicaoDisco();
                }).fail(function (xhr) {
                    Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível abrir o disco.'));
                });
                return;
            }

            if (!window.confirm('Remover este disco?')) {
                return;
            }

            Api.delete('/discos', { codigo: codigo }).done(function () {
                Comum.alerta('success', 'Disco removido.');

                if (discoAtual && discoAtual.disco.codigo === codigo) {
                    discoAtual = null;
                    $('#painel-detalhe').addClass('d-none');
                }

                listaDiscos();
            }).fail(function (xhr) {
                Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível remover o disco.'));
            });
        });

        $('#tabela-faixas').on('click', 'button[data-acao]', function () {
            var codigo = parseInt($(this).closest('tr').attr('data-codigo'), 10);

            if ($(this).attr('data-acao') === 'editar-faixa') {
                abrirEdicaoFaixa(codigo);
                return;
            }

            if (!window.confirm('Remover esta faixa?')) {
                return;
            }

            Api.delete('/faixas', { codigo: codigo }).done(function () {
                Comum.alerta('success', 'Faixa removida.');
                mostrarDetalhe(discoAtual.disco.codigo);
                listaDiscos();
            }).fail(function (xhr) {
                Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível remover a faixa.'));
            });
        });

        $('#form-disco').on('submit', function (event) {
            event.preventDefault();
            limparErro($('#erro-disco'));

            var dados = recolherDisco();
            var codigo = $('#disco-codigo').val();
            var pedido = codigo
                ? Api.put('/discos', $.extend({ codigo: parseInt(codigo, 10) }, dados))
                : Api.post('/discos', dados);

            pedido.done(function (resposta) {
                var disco = resposta && resposta.dados ? resposta.dados : null;

                modal('modal-disco').hide();
                Comum.alerta('success', codigo ? 'Disco atualizado.' : 'Disco criado.');
                listaDiscos();

                if (disco) {
                    mostrarDetalhe(disco.codigo);
                } else if (discoAtual) {
                    mostrarDetalhe(discoAtual.disco.codigo);
                }
            }).fail(function (xhr) {
                mostrarErro($('#erro-disco'), xhr, 'Não foi possível guardar o disco.');
            });
        });

        $('#form-faixa').on('submit', function (event) {
            event.preventDefault();
            limparErro($('#erro-faixa'));

            var dados = recolherFaixa();
            var codigo = $('#faixa-codigo').val();
            var pedido = codigo
                ? Api.put('/faixas', $.extend({ codigo: parseInt(codigo, 10) }, dados))
                : Api.post('/faixas', dados);

            pedido.done(function () {
                modal('modal-faixa').hide();
                Comum.alerta('success', codigo ? 'Faixa atualizada.' : 'Faixa criada.');
                mostrarDetalhe(dados.idDisco);
                listaDiscos();
            }).fail(function (xhr) {
                mostrarErro($('#erro-faixa'), xhr, 'Não foi possível guardar a faixa.');
            });
        });

        $('#busca').on('input', function () {
            var q = $.trim($(this).val());

            window.clearTimeout(temporizadorBusca);
            temporizadorBusca = window.setTimeout(function () {
                listaDiscos(q);
            }, 300);
        });
    }

    $(function () {
        Auth.exigirSessao().done(function () {
            Nav.render();
            aplicarPermissoes();
            ligarEventos();

            carregarOpcoes().always(function () {
                listaDiscos();
            });
        });
    });
})(window, jQuery);
