<?php /** Etiqueta do estado das inscrições de um festival ($f, linha de vw_festivais_publicos). */ ?>
<?php if ((int) $f['lugares_disponiveis'] <= 0): ?>
  <span class="badge text-bg-danger"><?= e(t('festival.esgotado')) ?></span>
<?php elseif (!empty($f['inscricoes_suspensas'])): ?>
  <span class="badge text-bg-secondary"><?= e(t('festival.inscricoes_fechadas_org')) ?></span>
<?php elseif ($f['inscricoes_abertas']): ?>
  <span class="badge text-bg-success"><?= e(t('festival.inscricoes_abertas')) ?></span>
  <span class="badge text-bg-light border"><?= e(t('festival.lugares', ['n' => $f['lugares_disponiveis']])) ?></span>
<?php elseif (isset($f['inscricoes_abrem']) && strtotime($f['inscricoes_abrem']) > time()): ?>
  <span class="badge text-bg-info"><?= e(t('festival.inscricoes_abrem', ['data' => data_fmt($f['inscricoes_abrem'])])) ?></span>
<?php else: ?>
  <span class="badge text-bg-secondary"><?= e(t('festival.inscricoes_fechadas')) ?></span>
<?php endif; ?>
