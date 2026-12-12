<?php
/**
 * Palcos, artistas, atuações e Staff de um festival — UC17 a UC20.
 * O controlador garante antes que o festival é do organizador (RN04).
 */
class Programacao extends Model
{
    /** true se a exceção é uma FK que impede apagar (erro 1451). */
    private function eReferenciado(PDOException $e): bool
    {
        return isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1451;
    }

    // ------------------------------------------------------------------
    //  UC17 Palcos
    // ------------------------------------------------------------------
    public function palcos(int $idFestival): array
    {
        return $this->todos(
            'SELECT p.id_palco, p.nome, COUNT(a.id_atuacao) AS atuacoes
               FROM palco p LEFT JOIN atuacao a ON a.id_palco = p.id_palco
              WHERE p.id_festival = ? GROUP BY p.id_palco, p.nome ORDER BY p.nome',
            [$idFestival]
        );
    }

    public function guardarPalco(int $idFestival, ?int $idPalco, string $nome): void
    {
        $tam = mb_strlen($nome);
        if ($tam < 1 || $tam > 100) {
            throw new NegocioException('NOME_INVALIDO');
        }
        try {
            if ($idPalco) {
                $this->executar('UPDATE palco SET nome = ? WHERE id_palco = ? AND id_festival = ?', [$nome, $idPalco, $idFestival]);
            } else {
                $this->executar('INSERT INTO palco (id_festival, nome) VALUES (?, ?)', [$idFestival, $nome]);
            }
        } catch (PDOException $e) {
            if ($this->eDuplicado($e)) {
                throw new NegocioException('PALCO_REPETIDO');
            }
            throw $e;
        }
    }

    public function removerPalco(int $idFestival, int $idPalco): void
    {
        try {
            $this->executar('DELETE FROM palco WHERE id_palco = ? AND id_festival = ?', [$idPalco, $idFestival]);
        } catch (PDOException $e) {
            if ($this->eReferenciado($e)) {
                throw new NegocioException('PALCO_COM_ATUACOES');   // RN14
            }
            throw $e;
        }
    }

    // ------------------------------------------------------------------
    //  UC18 Artistas
    // ------------------------------------------------------------------
    public function artistasDoFestival(int $idFestival): array
    {
        return $this->todos(
            'SELECT a.id_artista, a.nome, a.genero, a.biografia,
                    (SELECT COUNT(*) FROM atuacao t WHERE t.id_festival = fa.id_festival AND t.id_artista = a.id_artista) AS atuacoes,
                    (SELECT COUNT(*) FROM festival_artista o JOIN festival fo ON fo.id_festival = o.id_festival
                      WHERE o.id_artista = a.id_artista
                        AND fo.id_organizador <> (SELECT id_organizador FROM festival WHERE id_festival = fa.id_festival)) AS partilhado
               FROM festival_artista fa JOIN artista a ON a.id_artista = fa.id_artista
              WHERE fa.id_festival = ? ORDER BY a.nome',
            [$idFestival]
        );
    }

    /** Artistas do catálogo que ainda não estão no festival. */
    public function catalogoDisponivel(int $idFestival): array
    {
        return $this->todos(
            'SELECT a.id_artista, a.nome, a.genero FROM artista a
              WHERE NOT EXISTS (SELECT 1 FROM festival_artista fa WHERE fa.id_festival = ? AND fa.id_artista = a.id_artista)
              ORDER BY a.nome',
            [$idFestival]
        );
    }

    public function associarArtista(int $idFestival, int $idArtista): void
    {
        try {
            $this->executar('INSERT INTO festival_artista (id_festival, id_artista) VALUES (?, ?)', [$idFestival, $idArtista]);
        } catch (PDOException $e) {
            if ($this->eDuplicado($e)) {
                throw new NegocioException('ARTISTA_JA_ASSOCIADO');
            }
            if (isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1452) {
                throw new NegocioException('ARTISTA_INEXISTENTE');
            }
            throw $e;
        }
    }

    /** Cria um artista no catálogo e associa-o logo ao festival. */
    public function criarArtista(int $idFestival, string $nome, string $genero, string $biografia): void
    {
        $tam = mb_strlen($nome);
        if ($tam < 1 || $tam > 160 || mb_strlen($genero) > 80 || mb_strlen($biografia) > 5000) {
            throw new NegocioException('NOME_INVALIDO');
        }
        $this->transacao(function (PDO $pdo) use ($idFestival, $nome, $genero, $biografia) {
            $this->executar('INSERT INTO artista (nome, genero, biografia) VALUES (?, ?, ?)',
                [$nome, $genero !== '' ? $genero : null, $biografia !== '' ? $biografia : null]);
            $this->associarArtista($idFestival, (int) $pdo->lastInsertId());
        });
    }

    /**
     * US11 — editar um artista do festival. O catálogo é partilhado: só se
     * edita quando o artista não está em festivais de outro organizador.
     */
    public function editarArtista(int $idFestival, int $idArtista, string $nome, string $genero, string $biografia): void
    {
        $tam = mb_strlen($nome);
        if ($tam < 1 || $tam > 160 || mb_strlen($genero) > 80 || mb_strlen($biografia) > 5000) {
            throw new NegocioException('NOME_INVALIDO');
        }
        $noFestival = $this->valor(
            'SELECT COUNT(*) FROM festival_artista WHERE id_festival = ? AND id_artista = ?',
            [$idFestival, $idArtista]
        );
        if (!$noFestival) {
            throw new NegocioException('ARTISTA_INEXISTENTE');
        }
        $deOutros = $this->valor(
            'SELECT COUNT(*) FROM festival_artista fa JOIN festival f ON f.id_festival = fa.id_festival
              WHERE fa.id_artista = ?
                AND f.id_organizador <> (SELECT id_organizador FROM festival WHERE id_festival = ?)',
            [$idArtista, $idFestival]
        );
        if ($deOutros) {
            throw new NegocioException('ARTISTA_PARTILHADO');
        }
        $this->executar(
            'UPDATE artista SET nome = ?, genero = ?, biografia = ? WHERE id_artista = ?',
            [$nome, $genero !== '' ? $genero : null, $biografia !== '' ? $biografia : null, $idArtista]
        );
    }

    public function desassociarArtista(int $idFestival, int $idArtista): void
    {
        try {
            $this->executar('DELETE FROM festival_artista WHERE id_festival = ? AND id_artista = ?', [$idFestival, $idArtista]);
        } catch (PDOException $e) {
            if ($this->eReferenciado($e)) {
                throw new NegocioException('ARTISTA_COM_ATUACOES');   // RN14
            }
            throw $e;
        }
    }

    // ------------------------------------------------------------------
    //  UC19 Programação (atuações) — RN13
    // ------------------------------------------------------------------
    public function atuacoes(int $idFestival): array
    {
        return $this->todos(
            'SELECT id_atuacao, dia, inicio, fim, id_palco, palco, id_artista, artista
               FROM vw_programacao WHERE id_festival = ? ORDER BY inicio, palco',
            [$idFestival]
        );
    }

    /** Cria ($idAtuacao null) ou edita uma atuação, com as validações da RN13. */
    public function guardarAtuacao(array $festival, ?int $idAtuacao, int $idPalco, int $idArtista, string $inicio, string $fim): void
    {
        if ($fim <= $inicio) {
            throw new NegocioException('ATUACAO_FIM_ANTES_INICIO');
        }
        $dia = substr($inicio, 0, 10);
        if ($dia < $festival['data_inicio'] || $dia > $festival['data_fim']) {
            throw new NegocioException('ATUACAO_FORA_DATAS');
        }
        $idFestival = (int) $festival['id_festival'];

        $this->transacao(function () use ($idFestival, $idAtuacao, $idPalco, $idArtista, $inicio, $fim) {
            // bloqueia o palco: duas gravações simultâneas no mesmo palco ficam em série
            $palco = $this->valor('SELECT id_palco FROM palco WHERE id_palco = ? AND id_festival = ? FOR UPDATE', [$idPalco, $idFestival]);
            if (!$palco) {
                throw new NegocioException('PALCO_INEXISTENTE');
            }
            $sobrepostas = (int) $this->valor(
                'SELECT COUNT(*) FROM atuacao WHERE id_palco = ? AND id_atuacao <> ? AND inicio < ? AND fim > ?',
                [$idPalco, $idAtuacao ?? 0, $fim, $inicio]
            );
            if ($sobrepostas) {
                throw new NegocioException('ATUACAO_SOBREPOSTA');
            }
            try {
                if ($idAtuacao) {
                    $n = $this->executar(
                        'UPDATE atuacao SET id_palco = ?, id_artista = ?, inicio = ?, fim = ? WHERE id_atuacao = ? AND id_festival = ?',
                        [$idPalco, $idArtista, $inicio, $fim, $idAtuacao, $idFestival]
                    );
                } else {
                    $this->executar(
                        'INSERT INTO atuacao (id_festival, id_palco, id_artista, inicio, fim) VALUES (?, ?, ?, ?, ?)',
                        [$idFestival, $idPalco, $idArtista, $inicio, $fim]
                    );
                }
            } catch (PDOException $e) {
                if (isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1452) {
                    throw new NegocioException('ARTISTA_NAO_ASSOCIADO');   // FK composta
                }
                throw $e;
            }
        });
    }

    public function removerAtuacao(int $idFestival, int $idAtuacao): void
    {
        $this->executar('DELETE FROM atuacao WHERE id_atuacao = ? AND id_festival = ?', [$idAtuacao, $idFestival]);
    }

    // ------------------------------------------------------------------
    //  UC20 Staff do festival — RN12
    // ------------------------------------------------------------------
    public function staffDoFestival(int $idFestival): array
    {
        return $this->todos(
            'SELECT u.id_utilizador, u.nome, u.email, u.ativo AS conta_ativa, fs.associado_em, fs.ativo
               FROM festival_staff fs JOIN utilizador u ON u.id_utilizador = fs.id_utilizador
              WHERE fs.id_festival = ? ORDER BY fs.ativo DESC, u.nome',
            [$idFestival]
        );
    }

    /** Staff disponível para associar (perfil STAFF, conta ativa, sem associação ativa). */
    public function staffDisponivel(int $idFestival): array
    {
        return $this->todos(
            "SELECT u.id_utilizador, u.nome, u.email FROM utilizador u
              WHERE u.perfil_codigo = 'STAFF' AND u.ativo = TRUE
                AND NOT EXISTS (SELECT 1 FROM festival_staff fs
                                 WHERE fs.id_festival = ? AND fs.id_utilizador = u.id_utilizador AND fs.ativo = TRUE)
              ORDER BY u.nome",
            [$idFestival]
        );
    }

    /** Associa (ou reativa) — só utilizadores com perfil STAFF. */
    public function associarStaff(int $idFestival, int $idUtilizador): void
    {
        $eStaff = $this->valor(
            "SELECT COUNT(*) FROM utilizador WHERE id_utilizador = ? AND perfil_codigo = 'STAFF' AND ativo = TRUE",
            [$idUtilizador]
        );
        if (!$eStaff) {
            throw new NegocioException('UTILIZADOR_NAO_STAFF');
        }
        $this->executar(
            'INSERT INTO festival_staff (id_festival, id_utilizador) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE ativo = TRUE, associado_em = NOW()',
            [$idFestival, $idUtilizador]
        );
    }

    /** Remove = desativa a associação (mantém o histórico de entradas). */
    public function removerStaff(int $idFestival, int $idUtilizador): void
    {
        $this->executar('UPDATE festival_staff SET ativo = FALSE WHERE id_festival = ? AND id_utilizador = ?', [$idFestival, $idUtilizador]);
    }
}
