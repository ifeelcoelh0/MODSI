<?php
/** Estado do pagamento de uma inscrição (US06, US15). @var array $i  linha de vw_inscricoes_detalhe */
if ($i['pago_em']): ?>
  <span class="text-success"><i class="bi bi-check-circle-fill"></i> <?= e(t('pagamento.pago')) ?></span>
  <span class="text-muted">· <?= e(t('pagamento.' . $i['pagamento_metodo'])) ?>, <?= e(data_fmt($i['pago_em'])) ?></span>
<?php elseif ($i['estado'] === 'cancelada'): ?>
  <span class="text-muted">—</span>
<?php else: ?>
  <span class="text-warning-emphasis"><i class="bi bi-hourglass-split"></i> <?= e(t('pagamento.por_pagar')) ?></span>
  <?php if ((int) $i['pagamentos_recusados'] > 0): ?>
    <span class="text-danger">· <?= e(t('pagamento.recusados', ['n' => (int) $i['pagamentos_recusados']])) ?></span>
  <?php endif; ?>
<?php endif; ?>
