<?php
/** Festivais — parte pública (UC01 a UC05). */
class Festival extends Model
{
    /**
     * Monta o WHERE dos filtros públicos (UC02, UC03).
     * $filtros: pesquisa, local, data_de, data_ate (todos opcionais)
     */
    private function filtrosPublicos(array $filtros, array &$params): string
    {
        $where = ['data_fim >= CURDATE()'];
        if (!empty($filtros['pesquisa'])) {
            $where[] = "nome LIKE CONCAT('%', ?, '%')";
            $params[] = $filtros['pesquisa'];
        }
        if (!empty($filtros['local'])) {
            $where[] = 'localizacao = ?';
            $params[] = $filtros['local'];
        }
        if (!empty($filtros['data_de'])) {
            $where[] = 'data_fim >= ?';
            $params[] = $filtros['data_de'];
        }
        if (!empty($filtros['data_ate'])) {
            $where[] = 'data_inicio <= ?';
            $params[] = $filtros['data_ate'];
        }
        return implode(' AND ', $where);
    }

    /** UC01–UC03 — festivais públicos, paginados. */
    public function publicos(array $filtros, int $limite, int $offset): array
    {
        $params = [];
        $where  = $this->filtrosPublicos($filtros, $params);
        $params[] = $limite;
        $params[] = $offset;
        return $this->todos(
            "SELECT id_festival, nome, localizacao, data_inicio, data_fim, preco,
                    lugares_disponiveis, inscricoes_abertas, inscricoes_abrem, inscricoes_suspensas
               FROM vw_festivais_publicos
              WHERE $where
              ORDER BY data_inicio, nome
              LIMIT ? OFFSET ?",
            $params
        );
    }

    public function contarPublicos(array $filtros): int
    {
        $params = [];
        $where  = $this->filtrosPublicos($filtros, $params);
        return (int) $this->valor("SELECT COUNT(*) FROM vw_festivais_publicos WHERE $where", $params);
    }

    /** Números para o destaque da página inicial. */
    public function estatisticasPublicas(): array
    {
        return $this->um(
            "SELECT COUNT(*) AS festivais,
                    SUM(CURDATE() BETWEEN f.data_inicio AND f.data_fim) AS hoje,
                    (SELECT COUNT(DISTINCT fa.id_artista) FROM festival_artista fa
                       JOIN vw_festivais_publicos p ON p.id_festival = fa.id_festival
                      WHERE p.data_fim >= CURDATE()) AS artistas,
                    COUNT(DISTINCT f.localizacao) AS cidades
               FROM vw_festivais_publicos f WHERE f.data_fim >= CURDATE()"
        ) ?? ['festivais' => 0, 'hoje' => 0, 'artistas' => 0, 'cidades' => 0];
    }

    /** Localizações para a caixa de seleção do filtro. */
    public function localizacoes(): array
    {
        return array_column(
            $this->todos('SELECT DISTINCT localizacao FROM vw_festivais_publicos
                           WHERE data_fim >= CURDATE() ORDER BY localizacao'),
            'localizacao'
        );
    }

    /** UC04 — detalhes de um festival público (null se não estiver visível, RN03). */
    public function publico(int $id): ?array
    {
        return $this->um('SELECT * FROM vw_festivais_publicos WHERE id_festival = ?', [$id]);
    }

    /** UC05 — atuações agrupadas por dia: ['2026-11-22' => [atuações...], ...] */
    public function programacao(int $id): array
    {
        $porDia = [];
        $linhas = $this->todos(
            'SELECT dia, inicio, fim, palco, id_artista, artista, genero
               FROM vw_programacao WHERE id_festival = ? ORDER BY inicio, palco',
            [$id]
        );
        foreach ($linhas as $linha) {
            $porDia[$linha['dia']][] = $linha;
        }
        return $porDia;
    }

    /** UC05 — artistas do festival. */
    public function artistas(int $id): array
    {
        return $this->todos(
            'SELECT a.id_artista, a.nome, a.genero, a.biografia
               FROM festival_artista fa
               JOIN artista a ON a.id_artista = fa.id_artista
              WHERE fa.id_festival = ?
              ORDER BY a.nome',
            [$id]
        );
    }

    /** Inscrição ativa (não cancelada) do participante neste festival, se existir. */
    public function inscricaoAtiva(int $idFestival, int $idParticipante): ?array
    {
        return $this->um(
            "SELECT id_inscricao, estado FROM inscricao
              WHERE id_festival = ? AND id_participante = ? AND estado <> 'cancelada'",
            [$idFestival, $idParticipante]
        );
    }
}
