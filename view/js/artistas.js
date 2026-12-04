/*
 * Página de artistas.
 *
 * Músicos, cantores e compositores partilham o recurso /artistas. O tipo vai
 * sempre na query string ou no corpo do pedido. Apenas o músico tem nome
 * artístico e instrumentos.
 */
(function (window, $) {
    'use strict';

    var temporizadorBusca = null;
    var tipoAtual = 'musico';
    var instrumentos = [];
    var cacheArtistas = [];

    var rotulos = {
        musico: { singular: 'Músico', plural: 'Músicos' },
        cantor: { singular: 'Cantor', plural: 'Cantores' },
        compositor: { singular: 'Compositor', plural: 'Compositores' }
    };

    function modal(id) {
        return window.bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
    }

    function mostrarErro(xhr, fallback) {
        var detalhes = Comum.detalhesErro(xhr);
        var mensagem = Comum.mensagemErro(xhr, fallback);

        if (detalhes && Object.keys(detalhes).length > 0) {
            mensagem = $.map(detalhes, function (valor) {
                return valor;
            }).join(' ');
        }

        $('#erro-artista').removeClass('d-none').text(mensagem);
    }

    function aplicarPermissoes() {
        if (!Auth.pode('artistas.criar')) {
            $('#btn-novo').addClass('d-none');
        }
    }

    function atualizarColunas() {
        var musico = tipoAtual === 'musico';

        $('#th-artistico, #th-instrumentos').toggleClass('d-none', !musico);
        $('#campo-artistico, #campo-instrumentos').toggleClass('d-none', !musico);
    }

    function nomesInstrumentos(lista) {
        if (!lista || lista.length === 0) {
            return '—';
        }

        return $.map(lista, function (item) {
            return item.nome;
        }).join(', ');
    }

    function codigosInstrumentos(lista) {
        return $.map(lista || [], function (item) {
            return item.codigo;
        });
    }

    function criarLinha(artista) {
        var $linha = $('<tr>').attr('data-codigo', artista.codigo);

        $('<td>').text(artista.codigo).appendTo($linha);
        $('<td>').addClass('fw-semibold').text(artista.nome).appendTo($linha);
        $('<td>').text(Comum.textoOuTraco(artista.apelido)).appendTo($linha);

        if (tipoAtual === 'musico') {
            $('<td>').text(Comum.textoOuTraco(artista.nomeArtistico)).appendTo($linha);
        }

        $('<td>').text(Comum.textoOuTraco(artista.contacto)).appendTo($linha);
        $('<td>').text(Comum.textoOuTraco(artista.email)).appendTo($linha);

        if (tipoAtual === 'musico') {
            $('<td>').text(nomesInstrumentos(artista.instrumentos)).appendTo($linha);
        }

        var $acoes = $('<td>').addClass('text-end text-nowrap');

        if (Auth.pode('artistas.editar')) {
            $('<button>', { type: 'button', class: 'btn btn-outline-primary btn-sm me-1', title: 'Editar' })
                .html('<i class="bi bi-pencil"></i>')
                .attr('data-acao', 'editar')
                .appendTo($acoes);
        }

        if (Auth.pode('artistas.remover')) {
            $('<button>', { type: 'button', class: 'btn btn-outline-danger btn-sm', title: 'Remover' })
                .html('<i class="bi bi-trash"></i>')
                .attr('data-acao', 'remover')
                .appendTo($acoes);
        }

        $acoes.appendTo($linha);

        return $linha;
    }

    function renderizar(lista) {
        var $corpo = $('#tabela-artistas').empty();
        var colunas = tipoAtual === 'musico' ? 8 : 6;

        if (lista.length === 0) {
            $('<tr>').append(
                $('<td>', { colspan: colunas })
                    .addClass('text-center text-muted py-4')
                    .text('Nenhum ' + rotulos[tipoAtual].singular.toLowerCase() + ' encontrado.')
            ).appendTo($corpo);

            return;
        }

        $.each(lista, function (_, artista) {
            $corpo.append(criarLinha(artista));
        });
    }

    function carregar() {
        var q = $.trim($('#busca').val());
        var params = { tipo: tipoAtual };

        if (q !== '') {
            params.q = q;
        }

        return Api.get('/artistas', params).done(function (resposta) {
            cacheArtistas = resposta && resposta.dados ? resposta.dados : [];
            renderizar(cacheArtistas);
        }).fail(function (xhr) {
            Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível carregar os artistas.'));
        });
    }

    function artistaEmMemoria(codigo) {
        for (var i = 0; i < cacheArtistas.length; i += 1) {
            if (cacheArtistas[i].codigo === codigo) {
                return cacheArtistas[i];
            }
        }

        return null;
    }

    function abrirNovo() {
        $('#form-artista')[0].reset();
        $('#artista-codigo').val('');
        $('#erro-artista').addClass('d-none').text('');
        $('#titulo-modal-artista').text('Novo ' + rotulos[tipoAtual].singular);
        Comum.preencherMultiplos($('#artista-instrumentos'), instrumentos, []);
        modal('modal-artista').show();
    }

    function abrirEdicao(codigo) {
        var artista = artistaEmMemoria(codigo);

        if (!artista) {
            Comum.alerta('danger', 'Não foi possível abrir o artista.');
            return;
        }

        $('#form-artista')[0].reset();
        $('#artista-codigo').val(artista.codigo);
        $('#artista-nome').val(artista.nome);
        $('#artista-apelido').val(artista.apelido);
        $('#artista-artistico').val(artista.nomeArtistico);
        $('#artista-contacto').val(artista.contacto);
        $('#artista-email').val(artista.email);
        $('#erro-artista').addClass('d-none').text('');
        $('#titulo-modal-artista').text('Editar ' + rotulos[tipoAtual].singular);

        Comum.preencherMultiplos(
            $('#artista-instrumentos'),
            instrumentos,
            codigosInstrumentos(artista.instrumentos)
        );

        modal('modal-artista').show();
    }

    function recolher() {
        var dados = {
            tipo: tipoAtual,
            nome: $.trim($('#artista-nome').val()),
            apelido: $.trim($('#artista-apelido').val()),
            contacto: $.trim($('#artista-contacto').val()),
            email: $.trim($('#artista-email').val())
        };

        if (tipoAtual === 'musico') {
            dados.nomeArtistico = $.trim($('#artista-artistico').val());
            dados.instrumentos = Comum.valoresMultiplos($('#artista-instrumentos'));
        }

        return dados;
    }

    function carregarInstrumentos() {
        return Api.get('/instrumentos').done(function (resposta) {
            instrumentos = resposta && resposta.dados ? resposta.dados : [];
        });
    }

    function ligarEventos() {
        $('#tabs-artistas').on('click', 'button[data-tipo]', function () {
            tipoAtual = $(this).attr('data-tipo');
            $('#tabs-artistas button').removeClass('active');
            $(this).addClass('active');
            $('#busca').val('');
            atualizarColunas();
            carregar();
        });

        $('#btn-novo').on('click', abrirNovo);

        $('#tabela-artistas').on('click', 'button[data-acao]', function () {
            var codigo = parseInt($(this).closest('tr').attr('data-codigo'), 10);

            if ($(this).attr('data-acao') === 'editar') {
                abrirEdicao(codigo);
                return;
            }

            if (!window.confirm('Remover este ' + rotulos[tipoAtual].singular.toLowerCase() + '?')) {
                return;
            }

            Api.delete('/artistas', { tipo: tipoAtual, codigo: codigo }).done(function () {
                Comum.alerta('success', rotulos[tipoAtual].singular + ' removido.');
                carregar();
            }).fail(function (xhr) {
                Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível remover o artista.'));
            });
        });

        $('#form-artista').on('submit', function (event) {
            event.preventDefault();
            $('#erro-artista').addClass('d-none').text('');

            var dados = recolher();
            var codigo = $('#artista-codigo').val();
            var pedido = codigo
                ? Api.put('/artistas', $.extend({ codigo: parseInt(codigo, 10) }, dados))
                : Api.post('/artistas', dados);

            pedido.done(function () {
                modal('modal-artista').hide();
                Comum.alerta('success', rotulos[tipoAtual].singular + ' guardado.');
                carregar();
            }).fail(function (xhr) {
                mostrarErro(xhr, 'Não foi possível guardar o artista.');
            });
        });

        $('#busca').on('input', function () {
            window.clearTimeout(temporizadorBusca);
            temporizadorBusca = window.setTimeout(carregar, 300);
        });
    }

    $(function () {
        Auth.exigirSessao().done(function () {
            Nav.render();
            aplicarPermissoes();
            atualizarColunas();
            ligarEventos();

            carregarInstrumentos().always(function () {
                carregar();
            });
        });
    });
})(window, jQuery);
