/*
 * Navegação comum.
 *
 * Os links são filtrados pelas permissões efetivas devolvidas por
 * /auth/me. Esconder um link é apenas conforto visual: o servidor continua
 * a impor a permissão em cada pedido.
 */
(function (window, $) {
    'use strict';

    var links = [
        { href: 'discos.html', label: 'Discos', icone: 'bi-disc', permissoes: ['discos.ler'] },
        { href: 'artistas.html', label: 'Artistas', icone: 'bi-people', permissoes: ['artistas.ler'] },
        { href: 'producao.html', label: 'Produção', icone: 'bi-building', permissoes: ['producao.ler'] },
        { href: 'generos.html', label: 'Géneros', icone: 'bi-tags', permissoes: ['generos.ler'] },
        { href: 'instrumentos.html', label: 'Instrumentos', icone: 'bi-music-note-list', permissoes: ['instrumentos.ler'] },
        { href: 'logs.html', label: 'Auditoria', icone: 'bi-clock-history', permissoes: ['logs.ler'] },
        { href: 'administracao.html', label: 'Administração', icone: 'bi-shield-lock', permissoes: ['utilizadores.ler', 'perfis.ler'] }
    ];

    function podeAlguma(permissoes) {
        if (!permissoes || permissoes.length === 0) {
            return true;
        }

        for (var i = 0; i < permissoes.length; i += 1) {
            if (Auth.pode(permissoes[i])) {
                return true;
            }
        }

        return false;
    }

    function render() {
        var $alvo = $('#app-nav');

        if (!$alvo.length) {
            return;
        }

        var paginaAtual = window.location.pathname.split('/').pop();
        var itens = $.grep(links, function (link) {
            return podeAlguma(link.permissoes);
        });

        var html = ''
            + '<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">'
            + '  <div class="container-fluid">'
            + '    <a class="navbar-brand fw-bold" href="discos.html"><i class="bi bi-disc me-2"></i>DiscoGest</a>'
            + '    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav-principal" aria-controls="nav-principal" aria-expanded="false" aria-label="Alternar navegação">'
            + '      <span class="navbar-toggler-icon"></span>'
            + '    </button>'
            + '    <div class="collapse navbar-collapse" id="nav-principal">'
            + '      <ul class="navbar-nav me-auto mb-2 mb-lg-0">';

        $.each(itens, function (_, link) {
            var ativo = link.href === paginaAtual ? ' active' : '';
            html += '<li class="nav-item">'
                + '<a class="nav-link' + ativo + '" href="' + link.href + '">'
                + '<i class="bi ' + link.icone + ' me-1"></i>' + link.label
                + '</a></li>';
        });

        html += ''
            + '      </ul>'
            + '      <div class="d-flex align-items-center gap-2 flex-wrap">'
            + '        <span id="utilizador-info" class="navbar-text text-white-50 small"></span>'
            + '        <a href="conta.html" class="btn btn-outline-light btn-sm"><i class="bi bi-person me-1"></i>Conta</a>'
            + '        <a href="mudar-senha.html" class="btn btn-outline-light btn-sm"><i class="bi bi-key me-1"></i>Senha</a>'
            + '        <button type="button" id="btn-logout" class="btn btn-light btn-sm text-primary fw-semibold">Sair</button>'
            + '      </div>'
            + '    </div>'
            + '  </div>'
            + '</nav>';

        $alvo.html(html);

        var utilizador = Auth.utilizador();

        if (utilizador) {
            var perfil = utilizador.perfil && utilizador.perfil.nome
                ? utilizador.perfil.nome
                : 'sem perfil';

            $('#utilizador-info').text(utilizador.nome + ' (' + perfil + ')');
        }

        $('#btn-logout').on('click', function () {
            Api.post('/auth/logout').always(function () {
                window.location.href = 'login.html';
            });
        });
    }

    window.Nav = { render: render };
})(window, jQuery);
