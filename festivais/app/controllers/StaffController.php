<?php
/** Área do Staff — UC22 a UC26. Só festivais com associação ativa (RN12). */
class StaffController extends Controller
{
    /** UC22 Festivais associados. */
    public function index(): void
    {
        $u = $this->exigirPerfil('STAFF');
        $this->render('staff/index', [
            'titulo'    => t('menu.entradas'),
            'festivais' => (new Entrada())->festivaisDoStaff((int) $u['id_utilizador']),
        ]);
    }

    /** UC24/UC25 Página de validação (leitor QR + código manual) e contadores. */
    public function festival(): void
    {
        [, $f] = $this->meuFestival();
        $modelo = new Entrada();
        $this->render('staff/validar', [
            'titulo'     => $f['nome'],
            'f'          => $f,
            'separador'  => 'validar',
            'contadores' => $modelo->contadores((int) $f['id_festival']),
            'codigoInicial' => Entrada::normalizarCodigo($this->texto('codigo')),
            'scripts'    => ['leitor_qr'],
        ]);
    }

    /**
     * Destino do endereço que está no QR (câmara normal do telemóvel).
     *  - sem sessão: pede login e volta aqui;
     *  - Staff associado ao festival do bilhete: abre a validação já com o código;
     *  - outros perfis: explica que é um bilhete para mostrar à entrada.
     */
    public function ler(): void
    {
        $u = $this->exigirLogin();
        $codigo = Entrada::normalizarCodigo($this->texto('c'));
        if ($u['perfil_codigo'] !== 'STAFF') {
            $this->render('staff/ler_bilhete', ['titulo' => t('bilhete.titulo')]);
            return;
        }
        $modelo = new Entrada();
        $idFestival = strlen($codigo) === 64 ? $modelo->festivalDoBilhete($codigo) : null;
        if (!$idFestival) {
            flash('danger', t('entrada.BILHETE_INEXISTENTE'));
            redirecionar('staff/index');
        }
        if (!$modelo->festivalAssociado((int) $u['id_utilizador'], $idFestival)) {
            flash('danger', t('entrada.STAFF_NAO_ASSOCIADO'));
            redirecionar('staff/index');
        }
        redirecionar('staff/festival', ['id' => $idFestival, 'codigo' => $codigo]);
    }

    /** UC24 Verificar (AJAX, JSON) — POST id, codigo. Não regista nada. */
    public function verificar(): void
    {
        $this->respostaAjax(false);
    }

    /** UC25 Validar entrada (AJAX, JSON) — POST id, codigo. */
    public function validar(): void
    {
        $this->respostaAjax(true);
    }

    /** UC23 Participantes inscritos. */
    public function participantes(): void
    {
        [, $f] = $this->meuFestival();
        $pesquisa = mb_substr($this->texto('pesquisa'), 0, 100);
        $this->render('staff/participantes', [
            'titulo'        => t('staff.participantes') . ' · ' . $f['nome'],
            'f'             => $f,
            'separador'     => 'participantes',
            'pesquisa'      => $pesquisa,
            'participantes' => (new Entrada())->participantes((int) $f['id_festival'], $pesquisa),
        ]);
    }

    /** UC26 Histórico de entradas. */
    public function entradas(): void
    {
        [, $f] = $this->meuFestival();
        $modelo = new Entrada();
        $pesquisa = mb_substr($this->texto('pesquisa'), 0, 100);
        $this->render('staff/entradas', [
            'titulo'     => t('staff.historico') . ' · ' . $f['nome'],
            'f'          => $f,
            'separador'  => 'entradas',
            'pesquisa'   => $pesquisa,
            'entradas'   => $modelo->historico((int) $f['id_festival'], $pesquisa),
            'contadores' => $modelo->contadores((int) $f['id_festival']),
        ]);
    }

    // ------------------------------------------------------------------

    private function meuFestival(): array
    {
        $u = $this->exigirPerfil('STAFF');
        $f = (new Entrada())->festivalAssociado((int) $u['id_utilizador'], $this->inteiro('id') ?? 0);
        if (!$f) {
            App::erro(404);
        }
        return [$u, $f];
    }

    private function respostaAjax(bool $registar): void
    {
        $u = $this->exigirPerfil('STAFF');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['erro' => 'POST'], 405);
        }
        if (!Csrf::validar($_POST['csrf'] ?? '')) {
            $this->json(['resultado' => 'SESSAO_EXPIRADA', 'mensagem' => t('erro.http419')], 419);
        }
        $modelo = new Entrada();
        $args = [$this->texto('codigo'), (int) $u['id_utilizador'], $this->inteiro('id') ?? 0];
        $r = $registar ? $modelo->validar(...$args) : $modelo->verificar(...$args);

        $positivo = in_array($r['resultado'], ['VALIDO', 'ENTRADA_REGISTADA'], true);
        $this->json([
            'resultado'    => $r['resultado'],
            'valido'       => $positivo,
            'mensagem'     => t('entrada.' . $r['resultado']),
            'participante' => $r['participante'],
            'entrada_em'   => $r['entrada_em'] ? data_fmt($r['entrada_em'], true) : null,
            'contadores'   => $modelo->contadores($args[2]),
        ]);
    }
}
