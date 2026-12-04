<?php

    require_once __DIR__ . '/Middleware.php';
    require_once __DIR__ . '/../http/Request.php';
    require_once __DIR__ . '/../http/Response.php';

    /**
     * Pipeline de middlewares.
     *
     * A ordem é a da lista: o primeiro é o mais externo e o último fica
     * imediatamente antes do handler final.
     */
    class Pipeline {

        public function run(Request $request, array $middlewares, callable $destino): Response {
            $proximo = $destino;

            foreach (array_reverse($middlewares) as $middleware) {
                $seguinte = $proximo;

                $proximo = static function (Request $request) use ($middleware, $seguinte): Response {
                    if (is_string($middleware)) {
                        $middleware = new $middleware();
                    }

                    if ($middleware instanceof Middleware) {
                        return $middleware->handle($request, $seguinte);
                    }

                    if (is_callable($middleware)) {
                        return $middleware($request, $seguinte);
                    }

                    throw new RuntimeException('Middleware inválido.');
                };
            }

            return $proximo($request);
        }
    }

?>
