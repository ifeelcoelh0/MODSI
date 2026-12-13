<?php /** @var array $u  @var array $dados  @var array $erros  @var array $errosPassword */ ?>
<h1 class="h3 mb-4"><?= e(t('menu.meu_perfil')) ?></h1>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><?= e(t('perfil.dados')) ?></div>
      <div class="card-body">
        <form method="post" action="<?= e(url('perfil/index')) ?>" novalidate>
          <?= csrf_campo() ?>
          <div class="mb-3">
            <label class="form-label" for="email"><?= e(t('campo.email')) ?></label>
            <input class="form-control<?= erro_classe($erros, 'email') ?>" type="email" id="email" name="email"
                   value="<?= valor($dados, 'email') ?>" maxlength="254" autocomplete="email" required>
            <?= erro_msg($erros, 'email') ?>
            <div class="form-text"><?= e(t('perfil.email_ajuda')) ?></div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="nome"><?= e(t('campo.nome')) ?></label>
            <input class="form-control<?= erro_classe($erros, 'nome') ?>" id="nome" name="nome"
                   value="<?= valor($dados, 'nome') ?>" maxlength="120" required>
            <?= erro_msg($erros, 'nome') ?>
          </div>
          <div class="mb-3">
            <label class="form-label" for="idioma"><?= e(t('campo.idioma')) ?></label>
            <select class="form-select<?= erro_classe($erros, 'idioma') ?>" id="idioma" name="idioma">
              <?php foreach (Lang::IDIOMAS as $idioma): ?>
                <option value="<?= e($idioma) ?>"<?= $dados['idioma'] === $idioma ? ' selected' : '' ?>><?= e(t('idioma.' . $idioma)) ?></option>
              <?php endforeach; ?>
            </select>
            <?= erro_msg($erros, 'idioma') ?>
          </div>
          <p class="small text-muted mb-3">
            <?= e(t('perfil.perfil_conta')) ?>: <strong><?= e(t('perfil.' . $u['perfil_codigo'])) ?></strong>
          </p>
          <button class="btn btn-primary" type="submit"><?= e(t('comum.guardar')) ?></button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><?= e(t('perfil.alterar_password')) ?></div>
      <div class="card-body">
        <form method="post" action="<?= e(url('perfil/password')) ?>" novalidate>
          <?= csrf_campo() ?>
          <div class="mb-3">
            <label class="form-label" for="password_atual"><?= e(t('campo.password_atual')) ?></label>
            <input class="form-control<?= erro_classe($errosPassword, 'password_atual') ?>" type="password"
                   id="password_atual" name="password_atual" autocomplete="current-password" required>
            <?= erro_msg($errosPassword, 'password_atual') ?>
          </div>
          <div class="mb-3">
            <label class="form-label" for="password"><?= e(t('campo.password_nova')) ?></label>
            <input class="form-control<?= erro_classe($errosPassword, 'password') ?>" type="password"
                   id="password" name="password" minlength="<?= Validacao::PASSWORD_MIN ?>" autocomplete="new-password" required>
            <?= erro_msg($errosPassword, 'password') ?>
          </div>
          <div class="mb-3">
            <label class="form-label" for="password_confirmacao"><?= e(t('campo.password_confirmacao')) ?></label>
            <input class="form-control<?= erro_classe($errosPassword, 'password_confirmacao') ?>" type="password"
                   id="password_confirmacao" name="password_confirmacao" autocomplete="new-password" required>
            <?= erro_msg($errosPassword, 'password_confirmacao') ?>
          </div>
          <button class="btn btn-outline-primary" type="submit"><?= e(t('perfil.alterar_password')) ?></button>
        </form>
      </div>
    </div>
  </div>
</div>
