<?php
/**
 * Inscrições, pagamentos simulados e bilhetes — UC10 a UC14 e UC21.
 * As operações com várias escritas correm numa transação, com a ordem de
 * bloqueio festival -> inscricao (ver bd/04_consultas.sql).
 */
class Inscricao extends Model
{
    const METODOS = ['cartao', 'mbway', 'multibanco'];

    /** UC10 — devolve o id da nova inscrição (RN05, RN06, RN07). */
    public function inscrever(int $idParticipante, int $idFestival): int
    {
        return $this->transacao(function (PDO $pdo) use ($idParticipante, $idFestival) {
            $f = $this->um(
                'SELECT estado, ativo, inscricoes_abrem, inscricoes_fecham, inscricoes_suspensas, capacidade, preco
                   FROM festival WHERE id_festival = ? FOR UPDATE',
                [$idFestival]
            );
            if (!$f) {
                throw new NegocioException('FESTIVAL_INEXISTENTE');
            }
            $agora = date('Y-m-d H:i:s');
            if ($f['estado'] !== 'publicado' || !$f['ativo'] || $f['inscricoes_suspensas']
                || $agora < $f['inscricoes_abrem'] || $agora > $f['inscricoes_fecham']) {
                throw new NegocioException('INSCRICOES_FECHADAS');
            }
            if ($this->confirmadas($idFestival) >= (int) $f['capacidade']) {
                throw new NegocioException('LOTACAO_ESGOTADA');
            }
            $existe = $this->valor(
                "SELECT COUNT(*) FROM inscricao
                  WHERE id_participante = ? AND id_festival = ? AND estado <> 'cancelada'",
                [$idParticipante, $idFestival]
            );
            if ($existe) {
                throw new NegocioException('INSCRICAO_DUPLICADA');
            }
            try {
                $this->executar(
                    'INSERT INTO inscricao (id_participante, id_festival, valor) VALUES (?, ?, ?)',
                    [$idParticipante, $idFestival, $f['preco']]
                );
            } catch (PDOException $e) {
                if ($this->eDuplicado($e)) {        // pedido duplo em simultâneo
                    throw new NegocioException('INSCRICAO_DUPLICADA');
                }
                throw $e;
            }
            return (int) $pdo->lastInsertId();
        });
    }

    /**
     * UC11 — pagamento simulado (RN08, RN09).
     * Devolve true se foi aprovado (inscrição confirmada e bilhete emitido).
     */
    public function pagar(int $idInscricao, int $idParticipante, string $metodo, bool $aprovado): bool
    {
        if (!in_array($metodo, self::METODOS, true)) {
            throw new NegocioException('METODO_INVALIDO');
        }
        $idFestival = $this->valor('SELECT id_festival FROM inscricao WHERE id_inscricao = ?', [$idInscricao]);
        if (!$idFestival) {
            throw new NegocioException('INSCRICAO_INEXISTENTE');
        }

        return $this->transacao(function () use ($idInscricao, $idParticipante, $idFestival, $metodo, $aprovado) {
            $capacidade = (int) $this->valor('SELECT capacidade FROM festival WHERE id_festival = ? FOR UPDATE', [$idFestival]);
            $i = $this->um(
                'SELECT id_participante, estado, valor FROM inscricao WHERE id_inscricao = ? FOR UPDATE',
                [$idInscricao]
            );
            if ((int) $i['id_participante'] !== $idParticipante) {
                throw new NegocioException('INSCRICAO_INEXISTENTE');
            }
            if ($i['estado'] !== 'pendente') {
                throw new NegocioException('INSCRICAO_NAO_PENDENTE');
            }
            if ($aprovado && $this->confirmadas((int) $idFestival) >= $capacidade) {
                throw new NegocioException('LOTACAO_ESGOTADA');
            }

            $this->registarPagamento($idInscricao, $metodo, $aprovado, $i['valor']);
            return $aprovado;
        });
    }

    /**
     * US15 — o organizador regista um pagamento feito fora da plataforma
     * (bilheteira, transferência). Confirma a inscrição e emite o bilhete.
     */
    public function registarPagamentoPresencial(int $idInscricao, int $idFestival): void
    {
        $this->transacao(function () use ($idInscricao, $idFestival) {
            $capacidade = (int) $this->valor('SELECT capacidade FROM festival WHERE id_festival = ? FOR UPDATE', [$idFestival]);
            $i = $this->um(
                'SELECT estado, valor FROM inscricao WHERE id_inscricao = ? AND id_festival = ? FOR UPDATE',
                [$idInscricao, $idFestival]
            );
            if (!$i) {
                throw new NegocioException('INSCRICAO_INEXISTENTE');
            }
            if ($i['estado'] !== 'pendente') {
                throw new NegocioException('INSCRICAO_NAO_PENDENTE');
            }
            if ($this->confirmadas($idFestival) >= $capacidade) {
                throw new NegocioException('LOTACAO_ESGOTADA');
            }
            $this->registarPagamento($idInscricao, 'presencial', true, $i['valor']);
        });
    }

    /** Guarda a tentativa; se for aprovada, confirma a inscrição e emite o bilhete. Corre dentro de uma transação. */
    private function registarPagamento(int $idInscricao, string $metodo, bool $aprovado, $valor): void
    {
        $this->executar(
            'INSERT INTO pagamento (id_inscricao, metodo, resultado, valor) VALUES (?, ?, ?, ?)',
            [$idInscricao, $metodo, $aprovado ? 'aprovado' : 'recusado', $valor]
        );
        if ($aprovado) {
            $this->executar(
                "UPDATE inscricao SET estado = 'confirmada', confirmada_em = NOW() WHERE id_inscricao = ?",
                [$idInscricao]
            );
            $this->executar(
                'INSERT INTO bilhete (id_inscricao, codigo_qr) VALUES (?, ?)',
                [$idInscricao, bin2hex(random_bytes(32))]   // código não previsível
            );
        }
    }

    /** UC14 — cancelar (RN10). */
    public function cancelar(int $idInscricao, int $idParticipante): void
    {
        $idFestival = $this->valor('SELECT id_festival FROM inscricao WHERE id_inscricao = ?', [$idInscricao]);
        if (!$idFestival) {
            throw new NegocioException('INSCRICAO_INEXISTENTE');
        }

        $this->transacao(function () use ($idInscricao, $idParticipante, $idFestival) {
            $limite = $this->valor('SELECT cancelamento_ate FROM festival WHERE id_festival = ? FOR UPDATE', [$idFestival]);
            $i = $this->um(
                'SELECT id_participante, estado FROM inscricao WHERE id_inscricao = ? FOR UPDATE',
                [$idInscricao]
            );
            if ((int) $i['id_participante'] !== $idParticipante) {
                throw new NegocioException('INSCRICAO_INEXISTENTE');
            }
            if ($i['estado'] === 'cancelada') {
                throw new NegocioException('INSCRICAO_JA_CANCELADA');
            }
            if (date('Y-m-d H:i:s') > $limite) {
                throw new NegocioException('PRAZO_CANCELAMENTO_ULTRAPASSADO');
            }
            $entrou = $this->valor(
                'SELECT COUNT(*) FROM entrada e JOIN bilhete b ON b.id_bilhete = e.id_bilhete WHERE b.id_inscricao = ?',
                [$idInscricao]
            );
            if ($entrou) {
                throw new NegocioException('ENTRADA_JA_REGISTADA');
            }
            $this->executar(
                "UPDATE inscricao SET estado = 'cancelada', cancelada_em = NOW() WHERE id_inscricao = ?",
                [$idInscricao]
            );
            $this->executar(
                'UPDATE bilhete SET revogado_em = NOW() WHERE id_inscricao = ? AND revogado_em IS NULL',
                [$idInscricao]
            );
        });
    }

    private function confirmadas(int $idFestival): int
    {
        return (int) $this->valor(
            "SELECT COUNT(*) FROM inscricao WHERE id_festival = ? AND estado = 'confirmada'",
            [$idFestival]
        );
    }

    /** UC12 — inscrições do participante (as ativas primeiro). */
    public function doParticipante(int $idParticipante): array
    {
        return $this->todos(
            "SELECT * FROM vw_inscricoes_detalhe
              WHERE id_participante = ?
              ORDER BY estado = 'cancelada', data_inicio DESC, criada_em DESC",
            [$idParticipante]
        );
    }

    /** Uma inscrição do participante (null se não for dele). */
    public function doParticipantePorId(int $idInscricao, int $idParticipante): ?array
    {
        return $this->um(
            'SELECT * FROM vw_inscricoes_detalhe WHERE id_inscricao = ? AND id_participante = ?',
            [$idInscricao, $idParticipante]
        );
    }

    /** Tentativas de pagamento de uma inscrição. */
    public function pagamentos(int $idInscricao): array
    {
        return $this->todos(
            'SELECT metodo, resultado, valor, criado_em FROM pagamento WHERE id_inscricao = ? ORDER BY criado_em DESC, id_pagamento DESC',
            [$idInscricao]
        );
    }

    /** UC21 — inscrições de um festival (filtro opcional por estado). */
    public function doFestival(int $idFestival, string $estado = ''): array
    {
        $sql = 'SELECT * FROM vw_inscricoes_detalhe WHERE id_festival = ?';
        $params = [$idFestival];
        if (in_array($estado, ['pendente', 'confirmada', 'cancelada'], true)) {
            $sql .= ' AND estado = ?';
            $params[] = $estado;
        }
        return $this->todos($sql . ' ORDER BY criada_em DESC', $params);
    }

    /** UC21 — gráfico: inscrições confirmadas por dia. */
    public function confirmadasPorDia(int $idFestival): array
    {
        return $this->todos(
            "SELECT DATE(confirmada_em) AS dia, COUNT(*) AS total
               FROM inscricao WHERE id_festival = ? AND estado = 'confirmada'
              GROUP BY DATE(confirmada_em) ORDER BY dia",
            [$idFestival]
        );
    }

    /** Código para introdução manual: 12 primeiros caracteres, em grupos de 4. */
    public static function codigoManual(string $codigoQr): string
    {
        return strtoupper(implode('-', str_split(substr($codigoQr, 0, 12), 4)));
    }
}
