<?php

    /**
     * Router do servidor de desenvolvimento (php -S).
     *
     * Serve apenas ficheiros estáticos de view/ e public/. Tudo o resto,
     * incluindo /api/*, vai para o front controller.
     */

    $caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $ficheiro = realpath(__DIR__ . $caminho);

    $basesPermitidas = [
        realpath(__DIR__ . '/view'),
        realpath(__DIR__ . '/public'),
    ];

    $permitido = false;

    if (
        $caminho !== '/'
        && $ficheiro !== false
        && is_file($ficheiro)
        && !str_ends_with($ficheiro, '.php')
    ) {
        foreach ($basesPermitidas as $base) {
            if (
                $base !== false
                && str_starts_with($ficheiro, $base . DIRECTORY_SEPARATOR)
            ) {
                $permitido = true;
                break;
            }
        }
    }

    if ($permitido) {
        return false;
    }

    require __DIR__ . '/public/index.php';
