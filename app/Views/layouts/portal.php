<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Atlanta Systems technical product knowledge portal and hardware documentation.">
    <title><?= esc($pageTitle ?? 'Atlanta Systems Wiki Portal') ?></title>
    
    <!-- Theme & Layout pre-init to avoid flash of light mode or layout jump -->
    <script>
        (function() {
            var theme = localStorage.getItem('portal_theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', theme);
            document.documentElement.setAttribute('data-theme', theme);
            if (localStorage.getItem('portal_left_sidebar_collapsed') === 'true') {
                document.documentElement.classList.add('preload-left-sidebar-collapsed');
            }
        })();
    </script>

    <!-- Modern Typography: Inter & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Custom Portal Design System -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/portal.css?v=' . filemtime(FCPATH . 'assets/css/portal.css')) ?>" rel="stylesheet">
</head>
<body data-portal-base="<?= esc(rtrim(site_url(), '/'), 'attr') ?>" data-auth-user="<?= (int) (session('auth_user_id') ?: 0) ?>">
    <div id="portal-progress" class="portal-progress-bar" aria-hidden="true"></div>

    <?= $this->include('layouts/partials/header') ?>

    <main id="portal-main" aria-live="polite" aria-busy="false">
        <?= $this->renderSection('content') ?>
    </main>

    <?= $this->include('layouts/partials/footer') ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= base_url('assets/js/portal.js?v=' . filemtime(FCPATH . 'assets/js/portal.js')) ?>"></script>
</body>
</html>
