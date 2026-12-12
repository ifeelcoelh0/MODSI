<?php
/**
 * Área do Organizador — UC15 a UC21.
 * Todas as ações verificam que o festival é do organizador autenticado (RN04).
 */
class OrganizadorController extends Controller
{
    /** Lista dos meus festivais. */
    public function index(): void
    {
        $u = $this->exigirPerfil('ORGANIZADOR');
        $this->render('organizador/index', [
            'titulo'    => t('menu.meus_festivais'),
            'festivais' => (new FestivalGestao())->doOrganizador((int) $u['id_utilizador']),
        ]);
    }

    /** UC15 Criar festival. */
    public function novo(): void
    {
        $u = $this->exigirPerfil('ORGANIZADOR');
        $modelo = new FestivalGestao();
        $dados = ['capacidade' => '', 'preco' => '0.00'];
        $erros = [];
        if ($this->ePost()) {
            [$dados, $erros] = $modelo->validar($_POST);
            if (!$erros) {
                $id = $modelo->criar((int) $u['id_utilizador'], $dados);
                flash('success', t('festival.criado'));
                redirecionar('organizador/festival', ['id' => $id]);
            }
        }
        $this->render('organizador/form_festival', [
            'titulo' => t('festival.novo'), 'f' => null, 'dados' => $dados, 'erros' => $erros,
        ]);
    }

    /** UC16 Editar festival (dados) e ver o estado. */
    public function festival(): void
    {
        [$u, $f] = $this->meuFestival();
        $modelo = new FestivalGestao();
        $dados = $f;
        $erros = [];
        if ($this->ePost()) {
            [$dados, $erros] = $modelo->validar($_POST);
            if (!$erros) {
                try {
                    $modelo->atualizar((int) $f['id_festival'], (int) $u['id_utilizador'], $dados);
                    flash('success', t('festival.atualizado'));
                    redirecionar('organizador/festival', ['id' => $f['id_festival']]);
                } catch (NegocioException $e) {
                    flash('danger', $e->mensagem());
                }
            }
        }
        $this->render('organizador/form_festival', [
            'titulo' => $f['nome'], 'f' => $f, 'dados' => $dados, 'erros' => $erros,
            'ocupacao' => $modelo->ocupacao((int) $f['id_festival']),
        ]);
    }

    /** UC16 Alterar estado — POST id, acao (publicar | cancelar | terminar). */
    public function estado(): void
    {
        [$u, $f] = $this->meuFestival();
        if ($this->ePost()) {
            try {
                $novo = (new FestivalGestao())->alterarEstado((int) $f['id_festival'], (int) $u['id_utilizador'], $this->texto('acao'));
                flash('success', t('festival.estado_alterado', ['estado' => t('estado.' . $novo)]));
            } catch (NegocioException $e) {
                flash('danger', $e->mensagem());
            }
        }
        redirecionar('organizador/festival', ['id' => $f['id_festival']]);
    }

    /** US16 Fechar/reabrir inscrições — POST id, acao (fechar | abrir). */
    public function inscricoesEstado(): void
    {
        [$u, $f] = $this->meuFestival();
        if ($this->ePost() && $this->podeEditar($f)) {
            $fechar = $this->texto('acao') === 'fechar';
            (new FestivalGestao())->suspenderInscricoes((int) $f['id_festival'], (int) $u['id_utilizador'], $fechar);
            flash('success', t($fechar ? 'festival.inscricoes_fechadas_manual' : 'festival.inscricoes_reabertas'));
        }
        redirecionar('organizador/festival', ['id' => $f['id_festival']]);
    }

    /** UC17 Gerir palcos. */
    public function palcos(): void
    {
        [, $f] = $this->meuFestival();
        $modelo = new Programacao();
        $id = (int) $f['id_festival'];
        if ($this->ePost() && $this->podeEditar($f)) {
            try {
                if ($this->texto('acao') === 'remover') {
                    $modelo->removerPalco($id, $this->inteiro('id_palco') ?? 0);
                    flash('success', t('palco.removido'));
                } else {
                    $modelo->guardarPalco($id, $this->inteiro('id_palco'), $this->texto('nome'));
                    flash('success', t('palco.guardado'));
                }
            } catch (NegocioException $e) {
                flash('danger', $e->mensagem());
            }
            redirecionar('organizador/palcos', ['id' => $id]);
        }
        $this->render('organizador/palcos', [
            'titulo' => t('festival.palcos') . ' · ' . $f['nome'], 'f' => $f, 'palcos' => $modelo->palcos($id),
        ]);
    }

    /** UC18 Gerir artistas do festival (US11: também editar). */
    public function artistas(): void
    {
        [, $f] = $this->meuFestival();
        $modelo = new Programacao();
        $id = (int) $f['id_festival'];
        if ($this->ePost() && $this->podeEditar($f)) {
            try {
                $acao = $this->texto('acao');
                if ($acao === 'associar') {
                    $modelo->associarArtista($id, $this->inteiro('id_artista') ?? 0);
                } elseif ($acao === 'criar') {
                    $modelo->criarArtista($id, $this->texto('nome'), $this->texto('genero'), $this->texto('biografia'));
                } elseif ($acao === 'editar') {
                    $modelo->editarArtista($id, $this->inteiro('id_artista') ?? 0, $this->texto('nome'), $this->texto('genero'), $this->texto('biografia'));
                } elseif ($acao === 'remover') {
                    $modelo->desassociarArtista($id, $this->inteiro('id_artista') ?? 0);
                }
                flash('success', t('artista.atualizado'));
            } catch (NegocioException $e) {
                flash('danger', $e->mensagem());
            }
            redirecionar('organizador/artistas', ['id' => $id]);
        }
        $this->render('organizador/artistas', [
            'titulo'     => t('festival.artistas') . ' · ' . $f['nome'],
            'f'          => $f,
            'artistas'   => $modelo->artistasDoFestival($id),
            'disponiveis' => $modelo->catalogoDisponivel($id),
        ]);
    }

    /** UC19 Gerir programação (atuações). */
    public function programacao(): void
    {
        [, $f] = $this->meuFestival();
        $modelo = new Programacao();
        $id = (int) $f['id_festival'];
        $atuacoes = $modelo->atuacoes($id);
        $form = ['id_atuacao' => '', 'id_palco' => '', 'id_artista' => '', 'inicio' => '', 'fim' => ''];

        if ($this->ePost() && $this->podeEditar($f)) {
            try {
                if ($this->texto('acao') === 'remover') {
                    $modelo->removerAtuacao($id, $this->inteiro('id_atuacao') ?? 0);
                    flash('success', t('atuacao.removida'));
                    redirecionar('organizador/programacao', ['id' => $id]);
                }
                $form = [
                    'id_atuacao' => $this->inteiro('id_atuacao'), 'id_palco' => $this->inteiro('id_palco'),
                    'id_artista' => $this->inteiro('id_artista'),
                    'inicio' => $this->texto('inicio'), 'fim' => $this->texto('fim'),
                ];
                $inicio = Validacao::dataHora($form['inicio']);
                $fim    = Validacao::dataHora($form['fim']);
                if (!$form['id_palco'] || !$form['id_artista'] || !$inicio || !$fim) {
                    throw new NegocioException('DADOS_INCOMPLETOS');
                }
                $modelo->guardarAtuacao($f, $form['id_atuacao'], $form['id_palco'], $form['id_artista'], $inicio, $fim);
                flash('success', t('atuacao.guardada'));
                redirecionar('organizador/programacao', ['id' => $id]);
            } catch (NegocioException $e) {
                flash('danger', $e->mensagem());   // o formulário volta preenchido
            }
        } elseif ($editar = $this->inteiro('editar')) {
            foreach ($atuacoes as $a) {
                if ((int) $a['id_atuacao'] === $editar) {
                    $form = ['id_atuacao' => $editar, 'id_palco' => $a['id_palco'], 'id_artista' => $a['id_artista'],
                             'inicio' => Validacao::paraInputDataHora($a['inicio']),
                             'fim' => Validacao::paraInputDataHora($a['fim'])];
                }
            }
        }

        $this->render('organizador/programacao', [
            'titulo'   => t('festival.programacao') . ' · ' . $f['nome'],
            'f'        => $f,
            'atuacoes' => $atuacoes,
            'palcos'   => $modelo->palcos($id),
            'artistas' => $modelo->artistasDoFestival($id),
            'form'     => $form,
        ]);
    }

    /** UC20 Gerir Staff do festival. */
    public function staff(): void
    {
        [, $f] = $this->meuFestival();
        $modelo = new Programacao();
        $id = (int) $f['id_festival'];
        if ($this->ePost() && $this->podeEditar($f)) {
            try {
                if ($this->texto('acao') === 'remover') {
                    $modelo->removerStaff($id, $this->inteiro('id_utilizador') ?? 0);
                } else {
                    $modelo->associarStaff($id, $this->inteiro('id_utilizador') ?? 0);
                }
                flash('success', t('staff.atualizado'));
            } catch (NegocioException $e) {
                flash('danger', $e->mensagem());
            }
            redirecionar('organizador/staff', ['id' => $id]);
        }
        $this->render('organizador/staff', [
            'titulo'      => t('festival.staff') . ' · ' . $f['nome'],
            'f'           => $f,
            'staff'       => $modelo->staffDoFestival($id),
            'disponiveis' => $modelo->staffDisponivel($id),
        ]);
    }

    /** UC21 Consultar inscrições do festival, com indicadores e gráfico. US15: registar pagamento presencial (POST). */
    public function inscricoes(): void
    {
        [, $f] = $this->meuFestival();
        $id = (int) $f['id_festival'];
        $estado = $this->texto('estado');
        $modelo = new Inscricao();
        if ($this->ePost() && $this->podeEditar($f)) {
            try {
                $modelo->registarPagamentoPresencial($this->inteiro('id_inscricao') ?? 0, $id);
                flash('success', t('pagamento.registado_organizador'));
            } catch (NegocioException $e) {
                flash('danger', $e->mensagem());
            }
            redirecionar('organizador/inscricoes', array_filter(['id' => $id, 'estado' => $estado]));
        }
        $this->render('organizador/inscricoes', [
            'titulo'     => t('festival.inscricoes') . ' · ' . $f['nome'],
            'f'          => $f,
            'estado'     => $estado,
            'inscricoes' => $modelo->doFestival($id, $estado),
            'ocupacao'   => (new FestivalGestao())->ocupacao($id),
            'porDia'     => $modelo->confirmadasPorDia($id),
            'scripts'    => ['graficos'],
        ]);
    }

    // ------------------------------------------------------------------

    /** [utilizador, festival] — 404 se o festival não existir ou não for deste organizador (RN04). */
    private function meuFestival(): array
    {
        $u = $this->exigirPerfil('ORGANIZADOR');
        $f = (new FestivalGestao())->doOrganizadorPorId($this->inteiro('id') ?? 0, (int) $u['id_utilizador']);
        if (!$f) {
            App::erro(404);
        }
        return [$u, $f];
    }

    /** Festivais cancelados ou terminados já não se alteram. */
    private function podeEditar(array $f): bool
    {
        if (in_array($f['estado'], ['rascunho', 'publicado'], true)) {
            return true;
        }
        flash('warning', t('erro.FESTIVAL_NAO_EDITAVEL'));
        redirecionar('organizador/festival', ['id' => $f['id_festival']]);
        return false;
    }
}
