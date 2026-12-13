<?php
/** Trabalho do Staff — UC22 a UC26 (RN11, RN12). */
class Entrada extends Model
{
    /** UC22 — festivais com associação ativa (os que decorrem hoje primeiro). */
    public function festivaisDoStaff(int $idStaff): array
    {
        return $this->todos(
            "SELECT f.id_festival, f.nome, f.localizacao, f.data_inicio, f.data_fim, f.estado,
                    (CURDATE() BETWEEN f.data_inicio AND f.data_fim) AS decorre_hoje
               FROM festival_staff fs JOIN festival f ON f.id_festival = fs.id_festival
              WHERE fs.id_utilizador = ? AND fs.ativo = TRUE
              ORDER BY decorre_hoje DESC, f.data_fim < CURDATE(), f.data_inicio",
            [$idStaff]
        );
    }

    /** Festival, só se o Staff estiver associado (RN12); senão null. */
    public function festivalAssociado(int $idStaff, int $idFestival): ?array
    {
        return $this->um(
            "SELECT f.*, (CURDATE() BETWEEN f.data_inicio AND f.data_fim) AS decorre_hoje
               FROM festival_staff fs
               JOIN festival f ON f.id_festival = fs.id_festival
               JOIN utilizador u ON u.id_utilizador = fs.id_utilizador
              WHERE fs.id_utilizador = ? AND fs.id_festival = ? AND fs.ativo = TRUE
                AND u.perfil_codigo = 'STAFF' AND u.ativo = TRUE",
            [$idStaff, $idFestival]
        );
    }

    /** UC23 — participantes confirmados, com pesquisa por nome, email ou código. */
    public function participantes(int $idFestival, string $pesquisa = ''): array
    {
        $sql = "SELECT participante, email, codigo_qr, entrou, entrada_em
                  FROM vw_inscricoes_detalhe WHERE id_festival = ? AND estado = 'confirmada'";
        $params = [$idFestival];
        if ($pesquisa !== '') {
            $codigo = self::normalizarCodigo($pesquisa);
            $sql .= " AND (participante LIKE CONCAT('%', ?, '%') OR email LIKE CONCAT('%', ?, '%')"
                  . ($codigo !== '' ? " OR codigo_qr LIKE CONCAT(?, '%')" : '') . ')';
            array_push($params, $pesquisa, $pesquisa);
            if ($codigo !== '') {
                $params[] = $codigo;
            }
        }
        return $this->todos($sql . ' ORDER BY participante', $params);
    }

    /**
     * Aceita o código completo, o código manual (com ou sem traços) ou o
     * endereço que está no QR (…&c=<64 hex>). Devolve '' se não for válido.
     */
    public static function normalizarCodigo(string $codigo): string
    {
        if (preg_match('/[0-9a-f]{64}/i', $codigo, $m)) {
            return strtolower($m[0]);
        }
        $c = strtolower(preg_replace('/[\s-]+/', '', $codigo));
        return preg_match('/^[0-9a-f]{4,64}$/', $c) ? $c : '';
    }

    /**
     * UC24 — verifica um bilhete (RN11). Aceita o código QR completo (64) ou o
     * código manual (12 primeiros caracteres). Não regista nada.
     * Devolve ['resultado' => CODIGO, 'participante' => ?, 'entrada_em' => ?, 'id_bilhete' => ?]
     */
    public function verificar(string $codigo, int $idStaff, int $idFestival): array
    {
        $r = ['resultado' => null, 'participante' => null, 'entrada_em' => null, 'id_bilhete' => null];
        if (!$this->festivalAssociado($idStaff, $idFestival)) {
            $r['resultado'] = 'STAFF_NAO_ASSOCIADO';
            return $r;
        }
        $c = self::normalizarCodigo($codigo);
        $sql = 'SELECT b.id_bilhete, i.id_festival, i.estado, b.revogado_em, u.nome AS participante,
                       e.validada_em AS entrada_em, (CURDATE() BETWEEN f.data_inicio AND f.data_fim) AS decorre_hoje
                  FROM bilhete b
                  JOIN inscricao  i ON i.id_inscricao  = b.id_inscricao
                  JOIN utilizador u ON u.id_utilizador = i.id_participante
                  JOIN festival   f ON f.id_festival   = i.id_festival
                  LEFT JOIN entrada e ON e.id_bilhete  = b.id_bilhete';
        if (strlen($c) === 64) {
            $linhas = $this->todos("$sql WHERE b.codigo_qr = ?", [$c]);
        } elseif (strlen($c) === 12) {
            // código manual: procurar só neste festival; tem de ser único
            $linhas = $this->todos("$sql WHERE b.codigo_qr LIKE CONCAT(?, '%') AND i.id_festival = ?", [$c, $idFestival]);
        } else {
            $linhas = [];
        }
        if (count($linhas) !== 1) {
            $r['resultado'] = 'BILHETE_INEXISTENTE';
            return $r;
        }
        $b = $linhas[0];
        if ((int) $b['id_festival'] !== $idFestival) {
            $r['resultado'] = 'BILHETE_OUTRO_FESTIVAL';
            return $r;
        }
        $r['participante'] = $b['participante'];
        $r['id_bilhete']   = (int) $b['id_bilhete'];
        $r['entrada_em']   = $b['entrada_em'];
        if ($b['revogado_em']) {
            $r['resultado'] = 'BILHETE_REVOGADO';
        } elseif ($b['estado'] !== 'confirmada') {
            $r['resultado'] = 'INSCRICAO_NAO_CONFIRMADA';
        } elseif ($b['entrada_em']) {
            $r['resultado'] = 'BILHETE_JA_UTILIZADO';
        } elseif (!$b['decorre_hoje']) {
            $r['resultado'] = 'FESTIVAL_NAO_DECORRE';
        } else {
            $r['resultado'] = 'VALIDO';
        }
        return $r;
    }

    /** UC25 — verifica e, se válido, regista a entrada. */
    public function validar(string $codigo, int $idStaff, int $idFestival): array
    {
        $r = $this->verificar($codigo, $idStaff, $idFestival);
        if ($r['resultado'] !== 'VALIDO') {
            return $r;
        }
        try {
            $this->executar('INSERT INTO entrada (id_bilhete, id_staff) VALUES (?, ?)', [$r['id_bilhete'], $idStaff]);
            $r['resultado']  = 'ENTRADA_REGISTADA';
            $r['entrada_em'] = date('Y-m-d H:i:s');
        } catch (PDOException $e) {
            if (!$this->eDuplicado($e)) {
                throw $e;
            }
            // outro posto validou o mesmo bilhete ao mesmo tempo (UNIQUE uk_entrada_bilhete)
            $r['resultado']  = 'BILHETE_JA_UTILIZADO';
            $r['entrada_em'] = $this->valor('SELECT validada_em FROM entrada WHERE id_bilhete = ?', [$r['id_bilhete']]);
        }
        return $r;
    }

    /** Festival de um bilhete (código completo), ou null. */
    public function festivalDoBilhete(string $codigo): ?int
    {
        $id = $this->valor(
            'SELECT i.id_festival FROM bilhete b JOIN inscricao i ON i.id_inscricao = b.id_inscricao WHERE b.codigo_qr = ?',
            [$codigo]
        );
        return $id ? (int) $id : null;
    }

    /** UC26 — histórico de entradas. */
    /** UC26 — com pesquisa opcional pelo nome do participante (US26). */
    public function historico(int $idFestival, string $pesquisa = ''): array
    {
        $sql = 'SELECT validada_em, participante, staff FROM vw_entradas_detalhe WHERE id_festival = ?';
        $params = [$idFestival];
        if ($pesquisa !== '') {
            $sql .= " AND participante LIKE CONCAT('%', ?, '%')";
            $params[] = $pesquisa;
        }
        return $this->todos($sql . ' ORDER BY validada_em DESC', $params);
    }

    public function contadores(int $idFestival): array
    {
        return $this->um('SELECT confirmadas, entradas FROM vw_ocupacao_festival WHERE id_festival = ?', [$idFestival])
            ?? ['confirmadas' => 0, 'entradas' => 0];
    }
}
