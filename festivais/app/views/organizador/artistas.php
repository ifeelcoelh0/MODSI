<?php /** UC18 @var array $f  @var array $artistas  @var array $disponiveis */
$separador = 'artistas'; require APP . '/views/organizador/_menu.php';
$editavel = in_array($f['estado'], ['rascunho', 'publicado'], true);
$acaoUrl = url('organizador/artistas', ['id' => $f['id_festival']]);
?>
<div class="row g-4">
  <div class="col-lg-7">
    <?php if (!$artistas): ?>
      <p class="text-muted"><?= e(t('artista.nenhum')) ?></p>
    <?php else: ?>
      <ul class="list-group">
        <?php foreach ($artistas as $a): ?>
          <li class="list-group-item d-flex align-items-center gap-2">
            <div class="flex-grow-1">
              <strong><?= e($a['nome']) ?></strong> <span class="text-muted small"><?= e($a['genero']) ?></span>
              <?php if ($a['biografia']): ?><div class="small text-muted"><?= e(mb_strimwidth($a['biografia'], 0, 90, '…')) ?></div><?php endif; ?>
              <?php if ($editavel && !$a['partilhado']): $ida = (int) $a['id_artista']; ?>
                <details class="mt-1">
                  <summary class="small"><?= e(t('artista.editar')) ?></summary>
                  <form method="post" action="<?= e($acaoUrl) ?>" class="mt-2">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="editar">
                    <input type="hidden" name="id_artista" value="<?= $ida ?>">
                    <div class="row g-2">
                      <div class="col-sm-6"><label class="form-label small" for="nome-<?= $ida ?>"><?= e(t('campo.nome')) ?></label>
                        <input class="form-control form-control-sm" id="nome-<?= $ida ?>" name="nome" value="<?= e($a['nome']) ?>" maxlength="160" required></div>
                      <div class="col-sm-6"><label class="form-label small" for="genero-<?= $ida ?>"><?= e(t('artista.genero')) ?></label>
                        <input class="form-control form-control-sm" id="genero-<?= $ida ?>" name="genero" value="<?= e($a['genero']) ?>" maxlength="80"></div>
                      <div class="col-12"><label class="form-label small" for="bio-<?= $ida ?>"><?= e(t('artista.biografia')) ?></label>
                        <textarea class="form-control form-control-sm" id="bio-<?= $ida ?>" name="biografia" rows="2" maxlength="5000"><?= e($a['biografia']) ?></textarea></div>
                    </div>
                    <button class="btn btn-sm btn-primary mt-2" type="submit"><?= e(t('comum.guardar')) ?></button>
                  </form>
                </details>
              <?php elseif ($editavel): ?>
                <div class="small text-muted mt-1"><i class="bi bi-people"></i> <?= e(t('artista.partilhado')) ?></div>
              <?php endif; ?>
            </div>
            <span class="badge text-bg-light border"><?= e(t('palco.atuacoes', ['n' => $a['atuacoes']])) ?></span>
            <?php if ($editavel): ?>
              <form method="post" action="<?= e($acaoUrl) ?>" data-confirmar="<?= e(t('artista.confirmar_remover', ['nome' => $a['nome']])) ?>">
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="remover">
                <input type="hidden" name="id_artista" value="<?= (int) $a['id_artista'] ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit"<?= $a['atuacoes'] ? ' disabled title="' . e(t('erro.ARTISTA_COM_ATUACOES')) . '"' : '' ?>><i class="bi bi-x-lg"></i><span class="visually-hidden"><?= e(t('comum.remover')) ?></span></button>
              </form>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <?php if ($editavel): ?>
    <div class="col-lg-5">
      <div class="card mb-3">
        <div class="card-header"><?= e(t('artista.do_catalogo')) ?></div>
        <div class="card-body">
          <?php if (!$disponiveis): ?>
            <p class="small text-muted mb-0"><?= e(t('artista.catalogo_vazio')) ?></p>
          <?php else: ?>
            <form method="post" action="<?= e($acaoUrl) ?>" class="d-flex gap-2">
              <?= csrf_campo() ?>
              <input type="hidden" name="acao" value="associar">
              <select class="form-select" name="id_artista" aria-label="<?= e(t('festival.artista')) ?>">
                <?php foreach ($disponiveis as $a): ?>
                  <option value="<?= (int) $a['id_artista'] ?>"><?= e($a['nome']) ?><?= $a['genero'] ? ' (' . e($a['genero']) . ')' : '' ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-primary text-nowrap" type="submit"><?= e(t('artista.associar')) ?></button>
            </form>
          <?php endif; ?>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><?= e(t('artista.novo')) ?></div>
        <div class="card-body">
          <form method="post" action="<?= e($acaoUrl) ?>">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="criar">
            <div class="mb-2">
              <label class="form-label" for="nome-artista"><?= e(t('campo.nome')) ?></label>
              <input class="form-control" id="nome-artista" name="nome" maxlength="160" required>
            </div>
            <div class="mb-2">
              <label class="form-label" for="genero"><?= e(t('artista.genero')) ?></label>
              <input class="form-control" id="genero" name="genero" maxlength="80">
            </div>
            <div class="mb-3">
              <label class="form-label" for="biografia"><?= e(t('artista.biografia')) ?></label>
              <textarea class="form-control" id="biografia" name="biografia" rows="2" maxlength="5000"></textarea>
            </div>
            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-plus-lg"></i> <?= e(t('artista.criar')) ?></button>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>
