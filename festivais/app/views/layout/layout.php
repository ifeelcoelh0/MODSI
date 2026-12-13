<?php
/** @var string $conteudo  HTML da página  @var string $titulo */
$u = Auth::utilizador();
$rotaAtual = $_GET['r'] ?? App::ROTA_INICIAL;
$ativo = function (string $prefixo) use ($rotaAtual) {
    return strpos($rotaAtual, $prefixo) === 0 ? ' active' : '';
};
$menus = [
    'PARTICIPANTE' => ['participante/index', 'menu.minhas_inscricoes', 'participante'],
    'ORGANIZADOR'  => ['organizador/index',  'menu.meus_festivais',    'organizador'],
    'STAFF'        => ['staff/index',        'menu.entradas',          'staff'],
    'ADMIN'        => ['admin/index',        'menu.administracao',     'admin'],
];
?>
<!doctype html>
<html lang="<?= e(Lang::atual()) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf" content="<?= e(Csrf::token()) ?>">
  <title><?= e($titulo ? $titulo . ' · ' . t('app.nome') : t('app.nome')) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
  <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-dark navbar-festival sticky-top">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="<?= e(url()) ?>">
      <i class="bi bi-music-note-beamed"></i> <?= e(t('app.nome')) ?>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"
            aria-controls="menu" aria-expanded="false" aria-label="<?= e(t('menu.abrir')) ?>">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link<?= $ativo('festivais') ?>" href="<?= e(url('festivais/index')) ?>"><?= e(t('menu.festivais')) ?></a>
        </li>
        <?php if ($u && isset($menus[$u['perfil_codigo']])): [$rota, $texto, $prefixo] = $menus[$u['perfil_codigo']]; ?>
          <li class="nav-item">
            <a class="nav-link<?= $ativo($prefixo) ?>" href="<?= e(url($rota)) ?>"><?= e(t($texto)) ?></a>
          </li>
        <?php endif; ?>
      </ul>

      <ul class="navbar-nav align-items-lg-center">
        <li class="nav-item">
          <span class="nav-link">
            <?php foreach (Lang::IDIOMAS as $i => $idioma): ?>
              <?= $i ? '|' : '' ?>
              <a class="text-white<?= Lang::atual() === $idioma ? ' fw-bold' : ' opacity-75' ?>"
                 href="<?= e(Lang::urlIdioma($idioma)) ?>"><?= strtoupper($idioma) ?></a>
            <?php endforeach; ?>
          </span>
        </li>
        <?php if ($u): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-person-circle"></i> <?= e($u['nome']) ?>
              <span class="badge bg-light text-primary ms-1"><?= e(t('perfil.' . $u['perfil_codigo'])) ?></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= e(url('perfil/index')) ?>"><?= e(t('menu.meu_perfil')) ?></a></li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <form method="post" action="<?= e(url('auth/logout')) ?>">
                  <?= csrf_campo() ?>
                  <button class="dropdown-item" type="submit"><?= e(t('menu.sair')) ?></button>
                </form>
              </li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link<?= $ativo('auth/login') ?>" href="<?= e(url('auth/login')) ?>"><?= e(t('menu.entrar')) ?></a></li>
          <li class="nav-item"><a class="btn btn-light btn-sm ms-lg-2 fw-semibold" href="<?= e(url('auth/registo')) ?>"><?= e(t('menu.registar')) ?></a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<?php
// Mensagens (flash) como notificações no canto; desaparecem sozinhas (app.js)
$coresToast = ['success' => '#198754', 'danger' => '#dc3545', 'warning' => '#ffc107', 'info' => '#6f2dbd'];
$iconesToast = ['success' => 'bi-check-circle-fill text-success', 'danger' => 'bi-x-octagon-fill text-danger',
                'warning' => 'bi-exclamation-triangle-fill text-warning', 'info' => 'bi-info-circle-fill text-primary'];
?>
<div class="zona-notificacoes" aria-live="polite">
  <?php foreach (flashes() as $f): $tipo = isset($coresToast[$f['tipo']]) ? $f['tipo'] : 'info'; ?>
    <div class="toast show align-items-center mb-2" role="<?= $tipo === 'danger' ? 'alert' : 'status' ?>"
         style="--cor-toast: <?= $coresToast[$tipo] ?>" data-tipo="<?= e($tipo) ?>">
      <div class="d-flex">
        <div class="toast-body"><i class="bi <?= $iconesToast[$tipo] ?> me-2"></i><?= e($f['msg']) ?></div>
        <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="<?= e(t('comum.fechar')) ?>"></button>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<main class="container py-4 flex-grow-1">

  <?= $conteudo ?>
</main>

<footer class="rodape border-top py-3 mt-auto">
  <div class="container small text-muted text-center">
    <?= e(t('app.nome')) ?> · MODSI 2026/2027 · ISEP
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php
$bibliotecas = [
    'qrcode'    => 'https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js',       // gerar QR (UC13)
    'leitor_qr' => 'https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js', // ler QR (UC24)
    'graficos'  => 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',   // gráficos (UC21, UC31)
];
foreach ($scripts as $s): if (isset($bibliotecas[$s])): ?>
<script src="<?= e($bibliotecas[$s]) ?>"></script>
<?php endif; endforeach; ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
