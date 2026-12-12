<?php /** UC21 @var array $f  @var array $inscricoes  @var array $ocupacao  @var array $porDia  @var string $estado */
$separador = 'inscricoes'; require APP . '/views/organizador/_menu.php';
$cores = ['pendente' => 'warning', 'confirmada' => 'success', 'cancelada' => 'secondary'];
$editavel = in_array($f['estado'], ['rascunho', 'publicado'], true);
$indicadores = [
    ['inscricao.confirmada', (int) $ocupacao['confirmadas'] . ' / ' . (int) $ocupacao['capacidade']],
    ['festival.ocupacao', e($ocupacao['taxa_ocupacao']) . ' %'],
    ['inscricao.pendente', (int) $ocupacao['pendentes']],
    ['festival.entradas', (int) $ocupacao['entradas']],
    ['festival.receita', e(dinheiro($ocupacao['receita']))],
];
?>
<div class="row row-cols-2 row-cols-md-5 g-2 mb-4">
  <?php foreach ($indicadores as [$rotulo, $valor]): ?>
    <div class="col"><div class="card h-100 cartao-indicador"><div class="card-body py-2">
      <div class="small text-muted"><?= e(t($rotulo)) ?></div><div class="fs-5 fw-semibold"><?= $valor ?></div>
    </div></div></div>
  <?php endforeach; ?>
</div>

<?php if ($porDia): ?>
  <div class="card mb-4"><div class="card-body">
    <h2 class="h6"><?= e(t('festival.grafico_inscricoes')) ?></h2>
    <canvas class="grafico" height="90" data-tipo="bar"
            data-rotulos="<?= e(json_encode(array_map(function ($l) { return data_fmt($l['dia']); }, $porDia))) ?>"
            data-valores="<?= e(json_encode(array_map('intval', array_column($porDia, 'total')))) ?>"
            data-legenda="<?= e(t('inscricao.confirmada')) ?>"></canvas>
  </div></div>
<?php endif; ?>

<form class="d-flex gap-2 align-items-center mb-3" method="get" action="<?= e(url()) ?>">
  <input type="hidden" name="r" value="organizador/inscricoes">
  <input type="hidden" name="id" value="<?= (int) $f['id_festival'] ?>">
  <label class="small text-muted" for="estado"><?= e(t('inscricao.estado')) ?></label>
  <select class="form-select form-select-sm w-auto" id="estado" name="estado" onchange="this.form.submit()">
    <option value=""><?= e(t('festival.todas')) ?></option>
    <?php foreach (['pendente', 'confirmada', 'cancelada'] as $s): ?>
      <option value="<?= $s ?>"<?= $estado === $s ? ' selected' : '' ?>><?= e(t('inscricao.' . $s)) ?></option>
    <?php endforeach; ?>
  </select>
  <noscript><button class="btn btn-sm btn-outline-primary" type="submit"><?= e(t('festival.filtrar')) ?></button></noscript>
  <span class="small text-muted ms-auto"><?= e(t('inscricao.total', ['n' => count($inscricoes)])) ?></span>
</form>

<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead><tr>
      <th><?= e(t('campo.nome')) ?></th><th><?= e(t('campo.email')) ?></th><th><?= e(t('inscricao.estado')) ?></th>
      <th class="text-end"><?= e(t('inscricao.valor')) ?></th><th><?= e(t('pagamento.titulo_coluna')) ?></th>
      <th><?= e(t('inscricao.criada_em')) ?></th><th><?= e(t('festival.entradas')) ?></th>
    </tr></thead>
    <tbody>
      <?php foreach ($inscricoes as $i): ?>
        <tr>
          <td><?= e($i['participante']) ?></td>
          <td class="small"><?= e($i['email']) ?></td>
          <td><span class="badge text-bg-<?= $cores[$i['estado']] ?>"><?= e(t('inscricao.' . $i['estado'])) ?></span></td>
          <td class="text-end text-nowrap"><?= e(dinheiro($i['valor'])) ?></td>
          <td class="small"><?php require APP . '/views/comum/_estado_pagamento.php'; ?>
            <?php if ($i['estado'] === 'pendente' && $editavel): ?>
              <form class="d-inline" method="post" action="<?= e(url('organizador/inscricoes', array_filter(['id' => $f['id_festival'], 'estado' => $estado]))) ?>"
                    data-confirmar="<?= e(t('pagamento.confirmar_registo', ['nome' => $i['participante'], 'valor' => dinheiro($i['valor'])])) ?>">
                <?= csrf_campo() ?>
                <input type="hidden" name="id_inscricao" value="<?= (int) $i['id_inscricao'] ?>">
                <button class="btn btn-sm btn-outline-success py-0 ms-1" type="submit"><i class="bi bi-cash"></i> <?= e(t('pagamento.registar')) ?></button>
              </form>
            <?php endif; ?>
          </td>
          <td class="small text-nowrap"><?= e(data_fmt($i['criada_em'], true)) ?></td>
          <td><?= $i['entrou'] ? '<i class="bi bi-check-circle-fill text-success"></i> ' . e(data_fmt($i['entrada_em'], true)) : '' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$inscricoes): ?>
        <tr><td colspan="7" class="text-muted text-center py-4"><?= e(t('inscricao.nenhuma_festival')) ?></td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
