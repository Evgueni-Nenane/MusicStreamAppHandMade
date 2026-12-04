<?php

    require_once __DIR__ . '/../model/EntidadeProducao.php';
    require_once __DIR__ . '/Connection.php';

    /**
     * Acesso às tabelas de produção: Produtor, Gravadora e Editora.
     */
    class ProducaoDAO {

        private const MAPA = [
            'produtor' => [
                'tabela' => 'Produtor',
                'pk' => 'Codigo_Prod',
                'nome' => 'Nome_Prod',
                'apelido' => 'Apelido_Produtor',
                'artistico' => 'Nome_Art_Prod',
                'contacto' => 'Contacto_Prod',
                'email' => 'Email_Prod',
                'endereco' => null,
            ],
            'gravadora' => [
                'tabela' => 'Gravadora',
                'pk' => 'Codigo_Gravadora',
                'nome' => 'Nome_Gravadora',
                'apelido' => null,
                'artistico' => null,
                'contacto' => 'Contacto_Gravadora',
                'email' => 'Email_Gravadora',
                'endereco' => 'Endereco_Gravadora',
            ],
            'editora' => [
                'tabela' => 'Editora',
                'pk' => 'Codigo_Editora',
                'nome' => 'Nome_Editora',
                'apelido' => null,
                'artistico' => null,
                'contacto' => 'Contacto_Editora',
                'email' => 'Email_Editora',
                'endereco' => 'Endereco',
            ],
        ];

        private $conn;
        private string $tipo;
        private array $mapa;

        public function __construct(string $tipo, $conn = null) {
            if (!isset(self::MAPA[$tipo])) {
                throw new InvalidArgumentException('Tipo de produção inválido.');
            }

            $this->tipo = $tipo;
            $this->mapa = self::MAPA[$tipo];
            $this->conn = $conn ?? Connection::connectionDB();
        }

        /** @return EntidadeProducao[] */
        public function listarTodos(string $pesquisa = ''): array {
            $m = $this->mapa;

            $sql = "SELECT {$m['pk']} AS codigo,
                           {$m['nome']} AS nome,
                           " . ($m['apelido'] !== null ? $m['apelido'] : 'NULL') . " AS apelido,
                           " . ($m['artistico'] !== null ? $m['artistico'] : 'NULL') . " AS artistico,
                           " . ($m['contacto'] !== null ? $m['contacto'] : 'NULL') . " AS contacto,
                           " . ($m['email'] !== null ? $m['email'] : 'NULL') . " AS email,
                           " . ($m['endereco'] !== null ? $m['endereco'] : 'NULL') . " AS endereco
                    FROM {$m['tabela']}";

            $parametros = [];
            $tipos = '';

            if ($pesquisa !== '') {
                $sql .= " WHERE {$m['nome']} LIKE ?";
                $parametros[] = '%' . $pesquisa . '%';
                $tipos = 's';
            }

            $sql .= " ORDER BY {$m['nome']}";

            $stmt = $this->conn->prepare($sql);

            if ($parametros !== []) {
                $stmt->bind_param($tipos, ...$parametros);
            }

            $stmt->execute();
            $resultado = $stmt->get_result();
            $entidades = [];

            while ($linha = $resultado->fetch_assoc()) {
                $entidades[] = $this->hidratar($linha);
            }

            return $entidades;
        }

        public function buscarPorId(int $codigo): ?EntidadeProducao {
            $m = $this->mapa;

            $sql = "SELECT {$m['pk']} AS codigo,
                           {$m['nome']} AS nome,
                           " . ($m['apelido'] !== null ? $m['apelido'] : 'NULL') . " AS apelido,
                           " . ($m['artistico'] !== null ? $m['artistico'] : 'NULL') . " AS artistico,
                           " . ($m['contacto'] !== null ? $m['contacto'] : 'NULL') . " AS contacto,
                           " . ($m['email'] !== null ? $m['email'] : 'NULL') . " AS email,
                           " . ($m['endereco'] !== null ? $m['endereco'] : 'NULL') . " AS endereco
                    FROM {$m['tabela']}
                    WHERE {$m['pk']} = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);
            $stmt->execute();
            $linha = $stmt->get_result()->fetch_assoc();

            return $linha ? $this->hidratar($linha) : null;
        }

        public function existeNome(string $nome, ?int $ignorar = null): bool {
            $m = $this->mapa;

            $sql = "SELECT COUNT(*) AS total
                    FROM {$m['tabela']}
                    WHERE LOWER({$m['nome']}) = LOWER(?)";

            if ($ignorar !== null) {
                $sql .= " AND {$m['pk']} <> ?";
            }

            $stmt = $this->conn->prepare($sql);

            if ($ignorar !== null) {
                $stmt->bind_param('si', $nome, $ignorar);
            } else {
                $stmt->bind_param('s', $nome);
            }

            $stmt->execute();

            return (int) $stmt->get_result()->fetch_assoc()['total'] > 0;
        }

        /** @return int id inserido, -1 erro */
        public function inserir(EntidadeProducao $entidade): int {
            $m = $this->mapa;

            $colunas = [$m['nome']];
            $tipos = 's';
            $valores = [$entidade->getNome()];

            foreach (['apelido', 'artistico', 'contacto', 'email', 'endereco'] as $campo) {
                if ($m[$campo] === null) {
                    continue;
                }

                $colunas[] = $m[$campo];
                $tipos .= 's';

                $valores[] = match ($campo) {
                    'apelido' => $entidade->getApelido(),
                    'artistico' => $entidade->getNomeArtistico(),
                    'contacto' => $entidade->getContacto(),
                    'email' => $entidade->getEmail(),
                    default => $entidade->getEndereco(),
                };
            }

            $sql = "INSERT INTO {$m['tabela']} (" . implode(', ', $colunas) . ")
                    VALUES (" . implode(', ', array_fill(0, count($colunas), '?')) . ")";

            $stmt = $this->conn->prepare($sql);

            try {
                $stmt->bind_param($tipos, ...$valores);

                if ($stmt->execute()) {
                    return (int) $this->conn->insert_id;
                }
            } catch (mysqli_sql_exception $e) {
                error_log('[ProducaoDAO::inserir] ' . $e->getMessage());
            }

            return -1;
        }

        public function atualizar(EntidadeProducao $entidade): bool {
            $m = $this->mapa;

            $sets = ["{$m['nome']} = ?"];
            $tipos = 's';
            $valores = [$entidade->getNome()];

            foreach (['apelido', 'artistico', 'contacto', 'email', 'endereco'] as $campo) {
                if ($m[$campo] === null) {
                    continue;
                }

                $sets[] = "{$m[$campo]} = ?";
                $tipos .= 's';

                $valores[] = match ($campo) {
                    'apelido' => $entidade->getApelido(),
                    'artistico' => $entidade->getNomeArtistico(),
                    'contacto' => $entidade->getContacto(),
                    'email' => $entidade->getEmail(),
                    default => $entidade->getEndereco(),
                };
            }

            $tipos .= 'i';
            $valores[] = (int) $entidade->getCodigo();

            $sql = "UPDATE {$m['tabela']} SET " . implode(', ', $sets) . "
                    WHERE {$m['pk']} = ?";

            $stmt = $this->conn->prepare($sql);

            try {
                $stmt->bind_param($tipos, ...$valores);

                return $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                error_log('[ProducaoDAO::atualizar] ' . $e->getMessage());
                return false;
            }
        }

        public function remover(int $codigo): bool {
            $m = $this->mapa;
            $sql = "DELETE FROM {$m['tabela']} WHERE {$m['pk']} = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $codigo);

            try {
                $stmt->execute();
                return $stmt->affected_rows > 0;
            } catch (mysqli_sql_exception $e) {
                error_log('[ProducaoDAO::remover] ' . $e->getMessage());
                return false;
            }
        }

        public function contarRelacoes(int $codigo): int {
            if ($this->tipo === 'produtor') {
                $sql = "SELECT
                            (SELECT COUNT(*) FROM ProDC WHERE Codigo_Produtor = ?) +
                            (SELECT COUNT(*) FROM Faixa_Produtor WHERE Codigo_Produtor = ?) AS total";
            } elseif ($this->tipo === 'gravadora') {
                $sql = "SELECT COUNT(*) AS total FROM GravadoraDisco WHERE Codigo_Gravadora = ?";
            } else {
                $sql = "SELECT COUNT(*) AS total FROM Edicao WHERE Codigo_Editora = ?";
            }

            $stmt = $this->conn->prepare($sql);

            if ($this->tipo === 'produtor') {
                $stmt->bind_param('ii', $codigo, $codigo);
            } else {
                $stmt->bind_param('i', $codigo);
            }

            $stmt->execute();

            return (int) $stmt->get_result()->fetch_assoc()['total'];
        }

        private function hidratar(array $linha): EntidadeProducao {
            return new EntidadeProducao(
                (int) $linha['codigo'],
                $this->tipo,
                $linha['nome'] ?? '',
                $linha['apelido'] ?? '',
                $linha['artistico'] ?? '',
                $linha['contacto'] ?? '',
                $linha['email'] ?? '',
                $linha['endereco'] ?? ''
            );
        }
    }

?>
