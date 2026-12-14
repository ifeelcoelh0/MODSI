<?php
/**
 * UC15 (novo: $f null) e UC16 (editar).
 * @var ?array $f  @var array $dados  @var array $erros  @var ?array $ocupacao
 */
$editavel = !$f || in_array($f['estado'], ['rascunho', 'publicado'], true);
$v = function (string $campo, bool $dataHora = false) use ($dados) {
    $valor = $dados[$campo] ?? '';
    return e($dataHora && $valor && strpos($valor, 'T') === false ? Validacao::paraInputDataHora($valor) : $valor);
};
$campo = function (string $nome, string $rotulo, string $tipo = 'text', string $extra = '') use ($v, $erros, $editavel) {
    $valor = $v($nome, $tipo === 'datetime-local');
    $desat = $editavel ? '' : ' disabled';
    echo '<label class="form-label" for="' . $nome . '">' . e(t($rotulo)) . '</label>'
       . '<input class="form-control' . erro_classe($erros, $nome) . '" type="' . $tipo . '" id="' . $nome
       . '" name="' . $nome . '" value="' . $valor . '" ' . $extra . $desat . '>' . erro_msg($erros, $nome);
};
?>
<?php if ($f): $separador = 'festival'; require APP . '/views/organizador/_menu.php'; ?>
<?php else: ?>
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= e(url('organizador/index')) ?>"><?= e(t('menu.meus_festivais')) ?></a></li>
      <li class="breadcrumb-item active" aria-current="page"><?= e(t('festival.novo')) ?></li>
    </ol>
  </nav>
  <h1 class="h3 mb-3"><?= e(t('festival.novo')) ?></h1>
  <p class="text-muted"><?= e(t('festival.novo_rascunho')) ?></p>
<?php endif; ?>

<div class="row g-4">
  <div class="<?= $f ? 'col-lg-8' : 'col-12' ?>">
    <form method="post" action="<?= e($f ? url('organizador/festival', ['id' => $f['id_festival']]) : url('organizador/novo')) ?>" novalidate>
      <?= csrf_campo() ?>
      <div class="row g-3">
        <div class="col-md-8"><?php $campo('nome', 'campo.nome', 'text', 'maxlength="160" required'); ?></div>
        <div class="col-md-4"><?php $campo('localizacao', 'festival.localizacao', 'text', 'maxlength="200" required placeholder="' . e(t('festival.localizacao_exemplo')) . '"'); ?></div>
        <div class="col-12">
          <label class="form-label" for="descricao"><?= e(t('campo.descricao')) ?></label>
          <textarea class="form-control<?= erro_classe($erros, 'descricao') ?>" id="descricao" name="descricao" rows="3" maxlength="5000"<?= $editavel ? '' : ' disabled' ?>><?= $v('descricao') ?></textarea>
          <?= erro_msg($erros, 'descricao') ?>
        </div>
        <div class="col-md-6"><?php $campo('data_inicio', 'festival.data_inicio', 'date', 'required'); ?></div>
        <div class="col-md-6"><?php $campo('data_fim', 'festival.data_fim', 'date', 'required'); ?></div>
        <div class="col-md-4"><?php $campo('inscricoes_abrem', 'festival.inscricoes_abrem_campo', 'datetime-local', 'required'); ?></div>
        <div class="col-md-4"><?php $campo('inscricoes_fecham', 'festival.inscricoes_fecham_campo', 'datetime-local', 'required'); ?></div>
        <div class="col-md-4"><?php $campo('cancelamento_ate', 'festival.cancelamento_ate', 'datetime-local', 'required'); ?></div>
        <div class="col-md-6"><?php $campo('capacidade', 'festival.capacidade', 'number', 'min="1" step="1" required'); ?></div>
        <div class="col-md-6"><?php $campo('preco', 'festival.preco', 'number', 'min="0" step="0.01" required'); ?></div>
      </div>
      <?php if ($editavel): ?>
        <button class="btn btn-primary mt-4" type="submit"><?= e(t($f ? 'comum.guardar' : 'festival.criar')) ?></button>
      <?php endif; ?>
    </form>
  </div>

  <?php if ($f): ?>
    <div class="col-lg-4">
      <div class="card mb-3">
        <div class="card-header"><?= e(t('festival.estado_titulo')) ?></div>
        <div class="card-body">
          <p class="small text-muted"><?= e(t('festival.estado_ajuda_' . $f['estado'])) ?></p>
          <?php foreach (FestivalGestao::TRANSICOES as $acao => $tr): if (in_array($f['estado'], $tr['de'], true)): ?>
            <form class="d-inline" method="post" action="<?= e(url('organizador/estado', ['id' => $f['id_festival']])) ?>"
                  data-confirmar="<?= e(t('festival.confirmar_' . $acao)) ?>">
              <?= csrf_campo() ?>
              <input type="hidden" name="acao" value="<?= e($acao) ?>">
              <button class="btn btn-sm <?= $acao === 'cancelar' ? 'btn-outline-danger' : ($acao === 'publicar' ? 'btn-success' : 'btn-outline-dark') ?> mb-1" type="submit"><?= e(t('festival.acao_' . $acao)) ?></button>
            </form>
          <?php endif; endforeach; ?>
        </div>
      </div>
      <?php if (in_array($f['estado'], ['rascunho', 'publicado'], true)): $suspensas = (bool) $f['inscricoes_suspensas']; ?>
        <div class="card mb-3">
          <div class="card-header"><?= e(t('festival.inscricoes')) ?></div>
          <div class="card-body">
            <p class="small mb-2">
              <span class="badge text-bg-<?= $suspensas ? 'secondary' : 'success' ?>"><?= e(t($suspensas ? 'festival.inscricoes_fechadas_org' : 'festival.inscricoes_seguem_datas')) ?></span>
            </p>
            <p class="small text-muted"><?= e(t($suspensas ? 'festival.inscricoes_ajuda_fechadas' : 'festival.inscricoes_ajuda_abertas')) ?></p>
            <form method="post" action="<?= e(url('organizador/inscricoesEstado', ['id' => $f['id_festival']])) ?>">
              <?= csrf_campo() ?>
              <input type="hidden" name="acao" value="<?= $suspensas ? 'abrir' : 'fechar' ?>">
              <button class="btn btn-sm <?= $suspensas ? 'btn-success' : 'btn-outline-secondary' ?>" type="submit">
                <i class="bi <?= $suspensas ? 'bi-unlock' : 'bi-lock' ?>"></i> <?= e(t($suspensas ? 'festival.reabrir_inscricoes' : 'festival.fechar_inscricoes')) ?>
              </button>
            </form>
          </div>
        </div>
      <?php endif; ?>
      <?php if ($ocupacao): ?>
        <div class="card">
          <div class="card-header"><?= e(t('festival.ocupacao')) ?></div>
          <ul class="list-group list-group-flush small">
            <li class="list-group-item d-flex justify-content-between"><?= e(t('inscricao.confirmada')) ?> <strong><?= (int) $ocupacao['confirmadas'] ?> / <?= (int) $ocupacao['capacidade'] ?></strong></li>
            <li class="list-group-item d-flex justify-content-between"><?= e(t('inscricao.pendente')) ?> <strong><?= (int) $ocupacao['pendentes'] ?></strong></li>
            <li class="list-group-item d-flex justify-content-between"><?= e(t('festival.entradas')) ?> <strong><?= (int) $ocupacao['entradas'] ?></strong></li>
            <li class="list-group-item d-flex justify-content-between"><?= e(t('festival.receita')) ?> <strong><?= e(dinheiro($ocupacao['receita'])) ?></strong></li>
          </ul>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
