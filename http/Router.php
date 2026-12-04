<?php

    require_once __DIR__ . '/Request.php';
    require_once __DIR__ . '/Response.php';
    require_once __DIR__ . '/HttpException.php';
    require_once __DIR__ . '/../middleware/Pipeline.php';

    /**
     * Router mínimo, sem framework.
     *
     * Cada rota tem um handler (array [Classe, metodo] ou closure) e uma
     * lista de middlewares próprios. Os middlewares globais correm sempre.
     */
    class Router {

        private array $routes = [];
        private array $globalMiddlewares;

        public function __construct(array $globalMiddlewares = []) {
            $this->globalMiddlewares = $globalMiddlewares;
        }

        public function get(string $path, $handler, array $middlewares = []): void {
            $this->add('GET', $path, $handler, $middlewares);
        }

        public function post(string $path, $handler, array $middlewares = []): void {
            $this->add('POST', $path, $handler, $middlewares);
        }

        public function put(string $path, $handler, array $middlewares = []): void {
            $this->add('PUT', $path, $handler, $middlewares);
        }

        public function delete(string $path, $handler, array $middlewares = []): void {
            $this->add('DELETE', $path, $handler, $middlewares);
        }

        public function add(string $method, string $path, $handler, array $middlewares = []): void {
            $this->routes[] = [
                'method'      => strtoupper($method),
                'path'        => $this->normalize($path),
                'handler'     => $handler,
                'middlewares' => $middlewares,
            ];
        }

        public function dispatch(Request $request): Response {
            try {
                $route = $this->match($request);
            } catch (HttpException $e) {
                $handler = function (Request $request) use ($e): Response {
                    throw $e;
                };

                return (new Pipeline())->run($request, $this->globalMiddlewares, $handler);
            }

            $handler = function (Request $request) use ($route): Response {
                return $this->invoke($route['handler'], $request);
            };

            $middlewares = array_merge($this->globalMiddlewares, $route['middlewares']);

            return (new Pipeline())->run($request, $middlewares, $handler);
        }

        private function match(Request $request): array {
            $path = $this->normalize($request->path());

            $rotasDoPath = array_values(array_filter(
                $this->routes,
                static fn(array $rota): bool => $rota['path'] === $path
            ));

            if ($rotasDoPath === []) {
                throw new HttpException(404, 'NAO_ENCONTRADO', 'Rota não encontrada.');
            }

            foreach ($rotasDoPath as $rota) {
                if ($rota['method'] === $request->method()) {
                    return $rota;
                }
            }

            $metodos = array_values(array_unique(array_column($rotasDoPath, 'method')));

            throw new HttpException(405, 'METODO_NAO_PERMITIDO', 'Método não permitido.', [
                'metodos' => $metodos,
            ]);
        }

        private function invoke($handler, Request $request): Response {
            if (is_array($handler)) {
                [$classe, $metodo] = $handler;
                $controller = new $classe();

                return $controller->$metodo($request);
            }

            return $handler($request);
        }

        private function normalize(string $path): string {
            $path = '/' . trim($path, '/');

            return $path === '/' ? '/' : rtrim($path, '/');
        }
    }

?>
