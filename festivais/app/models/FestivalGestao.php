<?php
/**
 * Festivais do ponto de vista do Organizador (UC15, UC16, UC21) e do
 * Administrador (UC29, UC30). Tudo o que é do Organizador filtra por
 * id_organizador (RN04).
 */
class FestivalGestao extends Model
{
    const ESTADOS = ['rascunho', 'publicado', 'cancelado', 'terminado'];

    /** Transições permitidas (diagrama de estados do festival). */
    const TRANSICOES = [
        'publicar' => ['de' => ['rascunho'],              'para' => 'publicado'],
        'cancelar' => ['de' => ['rascunho', 'publicado'], 'para' => 'cancelado'],
        'terminar' => ['de' => ['publicado'],             'para' => 'terminado'],
    ];

    /** Os meus festivais, com ocupação. */
    public function doOrganizador(int $idOrganizador): array
    {
        return $this->todos(
            'SELECT * FROM vw_ocupacao_festival WHERE id_organizador = ? ORDER BY data_inicio DESC',
            [$idOrganizador]
        );
    }

    /** Festival completo, só se pertencer ao organizador (senão null). */
    public function doOrganizadorPorId(int $idFestival, int $idOrganizador): ?array
    {
        return $this->um(
            'SELECT * FROM festival WHERE id_festival = ? AND id_organizador = ?',
            [$idFestival, $idOrganizador]
        );
    }

    public function ocupacao(int $idFestival): ?array
    {
        return $this->um('SELECT * FROM vw_ocupacao_festival WHERE id_festival = ?', [$idFestival]);
    }

    /**
     * Valida os dados do formulário do festival.
     * Devolve [dados normalizados, erros por campo].
     */
    public function validar(array $entrada): array
    {
        $d = [];
        foreach (['nome', 'descricao', 'localizacao', 'data_inicio', 'data_fim', 'inscricoes_abrem',
                  'inscricoes_fecham', 'cancelamento_ate', 'capacidade', 'preco'] as $c) {
            $d[$c] = trim((string) ($entrada[$c] ?? ''));
        }
        $erros = [];
        $tam = mb_strlen($d['nome']);
        if ($tam < 2 || $tam > 160) {
            $erros['nome'] = t('validacao.texto', ['min' => 2, 'max' => 160]);
        }
        $tam = mb_strlen($d['localizacao']);
        if ($tam < 2 || $tam > 200) {
            $erros['localizacao'] = t('validacao.texto', ['min' => 2, 'max' => 200]);
        } elseif ($chave = Localizacao::erro($d['localizacao'])) {
            $erros['localizacao'] = t($chave);
        }
        if (mb_strlen($d['descricao']) > 5000) {
            $erros['descricao'] = t('validacao.texto', ['min' => 0, 'max' => 5000]);
        }
        foreach (['data_inicio', 'data_fim'] as $c) {
            if (!Validacao::data($d[$c])) {
                $erros[$c] = t('validacao.data');
            }
        }
        foreach (['inscricoes_abrem', 'inscricoes_fecham', 'cancelamento_ate'] as $c) {
            $dt = Validacao::dataHora($d[$c]);
            if ($dt === null) {
                $erros[$c] = t('validacao.data');
            } else {
                $d[$c] = $dt;   // 'Y-m-d H:i:s'
            }
        }
        if (!$erros) {
            $fimDoFestival = $d['data_fim'] . ' 23:59:59';
            if ($d['data_fim'] < $d['data_inicio']) {
                $erros['data_fim'] = t('festival.erro_fim_antes_inicio');
            }
            if ($d['inscricoes_fecham'] <= $d['inscricoes_abrem']) {
                $erros['inscricoes_fecham'] = t('festival.erro_fecho_antes_abertura');
            } elseif ($d['inscricoes_fecham'] > $fimDoFestival) {
                $erros['inscricoes_fecham'] = t('festival.erro_fecho_depois_fim');
            }
            if ($d['cancelamento_ate'] > $fimDoFestival) {
                $erros['cancelamento_ate'] = t('festival.erro_cancelamento_depois_fim');
            }
        }
        if (filter_var($d['capacidade'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) === false) {
            $erros['capacidade'] = t('validacao.inteiro_positivo');
        }
        $preco = str_replace(',', '.', $d['preco']);
        if (!is_numeric($preco) || (float) $preco < 0 || (float) $preco > 99999) {
            $erros['preco'] = t('validacao.preco');
        } else {
            $d['preco'] = number_format((float) $preco, 2, '.', '');
        }
        return [$d, $erros];
    }

    /** UC15 — cria em rascunho. */
    public function criar(int $idOrganizador, array $d): int
    {
        $this->executar(
            'INSERT INTO festival (id_organizador, nome, descricao, localizacao, data_inicio, data_fim,
                                   inscricoes_abrem, inscricoes_fecham, cancelamento_ate, capacidade, preco)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$idOrganizador, $d['nome'], $d['descricao'], $d['localizacao'], $d['data_inicio'], $d['data_fim'],
             $d['inscricoes_abrem'], $d['inscricoes_fecham'], $d['cancelamento_ate'], $d['capacidade'], $d['preco']]
        );
        return (int) $this->pdo()->lastInsertId();
    }

    /** UC16 — editar (só rascunho ou publicado; capacidade >= confirmadas). */
    public function atualizar(int $idFestival, int $idOrganizador, array $d): void
    {
        $this->transacao(function () use ($idFestival, $idOrganizador, $d) {
            $f = $this->um(
                'SELECT estado FROM festival WHERE id_festival = ? AND id_organizador = ? FOR UPDATE',
                [$idFestival, $idOrganizador]
            );
            if (!$f) {
                throw new NegocioException('SEM_PERMISSAO');
            }
            if (!in_array($f['estado'], ['rascunho', 'publicado'], true)) {
                throw new NegocioException('FESTIVAL_NAO_EDITAVEL');
            }
            $confirmadas = (int) $this->valor(
                "SELECT COUNT(*) FROM inscricao WHERE id_festival = ? AND estado = 'confirmada'",
                [$idFestival]
            );
            if ((int) $d['capacidade'] < $confirmadas) {
                throw new NegocioException('CAPACIDADE_ABAIXO_CONFIRMADAS');
            }
            $this->executar(
                'UPDATE festival SET nome = ?, descricao = ?, localizacao = ?, data_inicio = ?, data_fim = ?,
                        inscricoes_abrem = ?, inscricoes_fecham = ?, cancelamento_ate = ?, capacidade = ?, preco = ?
                  WHERE id_festival = ?',
                [$d['nome'], $d['descricao'], $d['localizacao'], $d['data_inicio'], $d['data_fim'],
                 $d['inscricoes_abrem'], $d['inscricoes_fecham'], $d['cancelamento_ate'], $d['capacidade'],
                 $d['preco'], $idFestival]
            );
        });
    }

    /** UC16 — publicar / cancelar / terminar. */
    public function alterarEstado(int $idFestival, int $idOrganizador, string $acao): string
    {
        if (!isset(self::TRANSICOES[$acao])) {
            throw new NegocioException('TRANSICAO_INVALIDA');
        }
        $t = self::TRANSICOES[$acao];
        $marcas = implode(',', array_fill(0, count($t['de']), '?'));
        $n = $this->executar(
            "UPDATE festival SET estado = ? WHERE id_festival = ? AND id_organizador = ? AND estado IN ($marcas)",
            array_merge([$t['para'], $idFestival, $idOrganizador], $t['de'])
        );
        if ($n === 0) {
            throw new NegocioException('TRANSICAO_INVALIDA');
        }
        return $t['para'];
    }

    /** US16 — fechar ou reabrir as inscrições à mão, sem mexer nas datas. */
    public function suspenderInscricoes(int $idFestival, int $idOrganizador, bool $suspender): void
    {
        $this->executar(
            "UPDATE festival SET inscricoes_suspensas = ?
              WHERE id_festival = ? AND id_organizador = ? AND estado IN ('rascunho', 'publicado')",
            [$suspender ? 1 : 0, $idFestival, $idOrganizador]
        );
    }

    // ------------------------------------------------------------------
    //  Administrador
    // ------------------------------------------------------------------

    /** UC29 — todos os festivais (filtros opcionais por estado e ativo). */
    public function todosParaAdmin(string $estado = '', string $ativo = ''): array
    {
        $sql = 'SELECT o.*, u.nome AS organizador FROM vw_ocupacao_festival o
                  JOIN utilizador u ON u.id_utilizador = o.id_organizador WHERE 1 = 1';
        $params = [];
        if (in_array($estado, self::ESTADOS, true)) {
            $sql .= ' AND o.estado = ?';
            $params[] = $estado;
        }
        if ($ativo === '0' || $ativo === '1') {
            $sql .= ' AND o.ativo = ?';
            $params[] = (int) $ativo;
        }
        return $this->todos($sql . ' ORDER BY o.data_inicio DESC', $params);
    }

    /** UC30 — ativar / desativar. */
    public function definirAtivo(int $idFestival, bool $ativo): void
    {
        $n = $this->executar('UPDATE festival SET ativo = ? WHERE id_festival = ?', [(int) $ativo, $idFestival]);
        if ($n === 0 && !$this->valor('SELECT COUNT(*) FROM festival WHERE id_festival = ?', [$idFestival])) {
            throw new NegocioException('FESTIVAL_INEXISTENTE');
        }
    }
}
