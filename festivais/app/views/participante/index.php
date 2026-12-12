<?php /** UC12 @var array $inscricoes */
$cores = ['pendente' => 'warning', 'confirmada' => 'success', 'cancelada' => 'secondary'];
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h1 class="h3 mb-0"><?= e(t('menu.minhas_inscricoes')) ?></h1>
  <a class="btn btn-outline-primary btn-sm" href="<?= e(url('festivais/index')) ?>"><i class="bi bi-search"></i> <?= e(t('inscricao.procurar_festivais')) ?></a>
</div>

<?php if (!$inscricoes): ?>
  <div class="alert alert-light border text-center py-5">
    <i class="bi bi-ticket-perforated fs-2 d-block mb-2"></i>
    <?= e(t('inscricao.nenhuma')) ?><br>
    <a href="<?= e(url('festivais/index')) ?>"><?= e(t('inscricao.procurar_festivais')) ?></a>
  </div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th><?= e(t('inscricao.festival')) ?></th>
          <th><?= e(t('inscricao.datas')) ?></th>
          <th class="text-end"><?= e(t('inscricao.valor')) ?></th>
          <th><?= e(t('inscricao.estado')) ?></th>
          <th><?= e(t('pagamento.titulo_coluna')) ?></th>
          <th class="text-end"><?= e(t('comum.acoes')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($inscricoes as $i): ?>
          <tr class="<?= $i['estado'] === 'cancelada' ? 'text-muted' : '' ?>">
            <td>
              <a href="<?= e(url('festivais/ver', ['id' => $i['id_festival']])) ?>"><?= e($i['festival']) ?></a>
              <div class="small text-muted"><?= e($i['localizacao']) ?></div>
            </td>
            <td class="text-nowrap"><?= e(data_fmt($i['data_inicio'])) ?></td>
            <td class="text-end text-nowrap"><?= e(dinheiro($i['valor'])) ?></td>
            <td>
              <span class="badge text-bg-<?= $cores[$i['estado']] ?>"><?= e(t('inscricao.' . $i['estado'])) ?></span>
              <?php if ($i['entrou']): ?><span class="badge text-bg-info"><?= e(t('inscricao.entrou')) ?></span><?php endif; ?>
            </td>
            <td class="small"><?php require APP . '/views/comum/_estado_pagamento.php'; ?></td>
            <td class="text-end text-nowrap">
              <?php if ($i['estado'] === 'pendente'): ?>
                <a class="btn btn-sm btn-primary" href="<?= e(url('participante/pagar', ['id' => $i['id_inscricao']])) ?>"><i class="bi bi-credit-card"></i> <?= e(t('pagamento.pagar')) ?></a>
              <?php elseif ($i['estado'] === 'confirmada' && !$i['revogado_em']): ?>
                <a class="btn btn-sm btn-success" href="<?= e(url('participante/bilhete', ['id' => $i['id_inscricao']])) ?>"><i class="bi bi-qr-code"></i> <?= e(t('bilhete.ver')) ?></a>
              <?php endif; ?>
              <?php if ($i['pode_cancelar']): ?>
                <form class="d-inline" method="post" action="<?= e(url('participante/cancelar')) ?>"
                      data-confirmar="<?= e(t('inscricao.confirmar_cancelar', ['festival' => $i['festival']])) ?>">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="id" value="<?= (int) $i['id_inscricao'] ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit"><?= e(t('inscricao.cancelar')) ?></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
