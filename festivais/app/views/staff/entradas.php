<?php /** UC26 @var array $f  @var array $entradas  @var array $contadores  @var string $pesquisa */
require APP . '/views/staff/_menu.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <p class="mb-0"><?= e(t('staff.contador', ['entradas' => $contadores['entradas'], 'confirmadas' => $contadores['confirmadas']])) ?></p>
  <form class="d-flex gap-2" method="get" action="<?= e(url()) ?>" role="search">
    <input type="hidden" name="r" value="staff/entradas">
    <input type="hidden" name="id" value="<?= (int) $f['id_festival'] ?>">
    <input class="form-control form-control-sm" type="search" name="pesquisa" value="<?= e($pesquisa) ?>"
           placeholder="<?= e(t('staff.pesquisar_entradas')) ?>" aria-label="<?= e(t('staff.pesquisar_entradas')) ?>" maxlength="100">
    <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-search"></i></button>
  </form>
</div>
<?php if (!$entradas): ?>
  <div class="alert alert-light border text-center py-4"><?= e(t($pesquisa !== '' ? 'staff.sem_resultados_entradas' : 'staff.sem_entradas')) ?></div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead><tr><th><?= e(t('staff.data_hora')) ?></th><th><?= e(t('perfil.PARTICIPANTE')) ?></th><th><?= e(t('staff.validado_por')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($entradas as $e): ?>
          <tr><td class="text-nowrap"><?= e(data_fmt($e['validada_em'], true)) ?></td><td><?= e($e['participante']) ?></td><td class="small"><?= e($e['staff']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
