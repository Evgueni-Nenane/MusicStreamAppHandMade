/*
 * Página de produção.
 *
 * Produtores, gravadoras e editoras partilham o recurso /producao. O tipo
 * vai na query string ou no corpo do pedido. Só o produtor tem apelido e
 * nome artístico; gravadoras e editoras têm endereço.
 */
(function (window, $) {
    'use strict';

    var temporizadorBusca = null;
    var tipoAtual = 'produtor';
    var cache = [];

    var rotulos = {
        produtor: { singular: 'Produtor', plural: 'Produtores' },
        gravadora: { singular: 'Gravadora', plural: 'Gravadoras' },
        editora: { singular: 'Editora', plural: 'Editoras' }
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

        $('#erro-producao').removeClass('d-none').text(mensagem);
    }

    function aplicarPermissoes() {
        if (!Auth.pode('producao.criar')) {
            $('#btn-novo').addClass('d-none');
        }
    }

    function atualizarColunas() {
        var produtor = tipoAtual === 'produtor';

        $('#th-apelido, #th-artistico').toggleClass('d-none', !produtor);
        $('#campo-apelido, #campo-artistico').toggleClass('d-none', !produtor);
        $('#th-endereco, #campo-endereco').toggleClass('d-none', produtor);
    }

    function criarLinha(entidade) {
        var $linha = $('<tr>').attr('data-codigo', entidade.codigo);

        $('<td>').text(entidade.codigo).appendTo($linha);
        $('<td>').addClass('fw-semibold').text(entidade.nome).appendTo($linha);

        if (tipoAtual === 'produtor') {
            $('<td>').text(Comum.textoOuTraco(entidade.apelido)).appendTo($linha);
            $('<td>').text(Comum.textoOuTraco(entidade.nomeArtistico)).appendTo($linha);
        }

        $('<td>').text(Comum.textoOuTraco(entidade.contacto)).appendTo($linha);
        $('<td>').text(Comum.textoOuTraco(entidade.email)).appendTo($linha);

        if (tipoAtual !== 'produtor') {
            $('<td>').text(Comum.textoOuTraco(entidade.endereco)).appendTo($linha);
        }

        var $acoes = $('<td>').addClass('text-end text-nowrap');

        if (Auth.pode('producao.editar')) {
            $('<button>', { type: 'button', class: 'btn btn-outline-primary btn-sm me-1', title: 'Editar' })
                .html('<i class="bi bi-pencil"></i>')
                .attr('data-acao', 'editar')
                .appendTo($acoes);
        }

        if (Auth.pode('producao.remover')) {
            $('<button>', { type: 'button', class: 'btn btn-outline-danger btn-sm', title: 'Remover' })
                .html('<i class="bi bi-trash"></i>')
                .attr('data-acao', 'remover')
                .appendTo($acoes);
        }

        $acoes.appendTo($linha);

        return $linha;
    }

    function renderizar(lista) {
        var $corpo = $('#tabela-producao').empty();
        var colunas = tipoAtual === 'produtor' ? 8 : 6;

        if (lista.length === 0) {
            $('<tr>').append(
                $('<td>', { colspan: colunas })
                    .addClass('text-center text-muted py-4')
                    .text('Nenhum registo encontrado.')
            ).appendTo($corpo);

            return;
        }

        $.each(lista, function (_, entidade) {
            $corpo.append(criarLinha(entidade));
        });
    }

    function carregar() {
        var q = $.trim($('#busca').val());
        var params = { tipo: tipoAtual };

        if (q !== '') {
            params.q = q;
        }

        return Api.get('/producao', params).done(function (resposta) {
            cache = resposta && resposta.dados ? resposta.dados : [];
            renderizar(cache);
        }).fail(function (xhr) {
            Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível carregar a produção.'));
        });
    }

    function emMemoria(codigo) {
        for (var i = 0; i < cache.length; i += 1) {
            if (cache[i].codigo === codigo) {
                return cache[i];
            }
        }

        return null;
    }

    function abrirNovo() {
        $('#form-producao')[0].reset();
        $('#producao-codigo').val('');
        $('#erro-producao').addClass('d-none').text('');
        $('#titulo-modal-producao').text('Novo ' + rotulos[tipoAtual].singular);
        modal('modal-producao').show();
    }

    function abrirEdicao(codigo) {
        var entidade = emMemoria(codigo);

        if (!entidade) {
            Comum.alerta('danger', 'Não foi possível abrir o registo.');
            return;
        }

        $('#form-producao')[0].reset();
        $('#producao-codigo').val(entidade.codigo);
        $('#producao-nome').val(entidade.nome);
        $('#producao-apelido').val(entidade.apelido);
        $('#producao-artistico').val(entidade.nomeArtistico);
        $('#producao-contacto').val(entidade.contacto);
        $('#producao-email').val(entidade.email);
        $('#producao-endereco').val(entidade.endereco);
        $('#erro-producao').addClass('d-none').text('');
        $('#titulo-modal-producao').text('Editar ' + rotulos[tipoAtual].singular);
        modal('modal-producao').show();
    }

    function recolher() {
        var dados = {
            tipo: tipoAtual,
            nome: $.trim($('#producao-nome').val()),
            contacto: $.trim($('#producao-contacto').val()),
            email: $.trim($('#producao-email').val())
        };

        if (tipoAtual === 'produtor') {
            dados.apelido = $.trim($('#producao-apelido').val());
            dados.nomeArtistico = $.trim($('#producao-artistico').val());
        } else {
            dados.endereco = $.trim($('#producao-endereco').val());
        }

        return dados;
    }

    function ligarEventos() {
        $('#tabs-producao').on('click', 'button[data-tipo]', function () {
            tipoAtual = $(this).attr('data-tipo');
            $('#tabs-producao button').removeClass('active');
            $(this).addClass('active');
            $('#busca').val('');
            atualizarColunas();
            carregar();
        });

        $('#btn-novo').on('click', abrirNovo);

        $('#tabela-producao').on('click', 'button[data-acao]', function () {
            var codigo = parseInt($(this).closest('tr').attr('data-codigo'), 10);

            if ($(this).attr('data-acao') === 'editar') {
                abrirEdicao(codigo);
                return;
            }

            if (!window.confirm('Remover este registo?')) {
                return;
            }

            Api.delete('/producao', { tipo: tipoAtual, codigo: codigo }).done(function () {
                Comum.alerta('success', rotulos[tipoAtual].singular + ' removido.');
                carregar();
            }).fail(function (xhr) {
                Comum.alerta('danger', Comum.mensagemErro(xhr, 'Não foi possível remover o registo.'));
            });
        });

        $('#form-producao').on('submit', function (event) {
            event.preventDefault();
            $('#erro-producao').addClass('d-none').text('');

            var dados = recolher();
            var codigo = $('#producao-codigo').val();
            var pedido = codigo
                ? Api.put('/producao', $.extend({ codigo: parseInt(codigo, 10) }, dados))
                : Api.post('/producao', dados);

            pedido.done(function () {
                modal('modal-producao').hide();
                Comum.alerta('success', rotulos[tipoAtual].singular + ' guardado.');
                carregar();
            }).fail(function (xhr) {
                mostrarErro(xhr, 'Não foi possível guardar o registo.');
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
            carregar();
        });
    });
})(window, jQuery);
