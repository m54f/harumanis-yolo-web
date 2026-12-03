
<aside class="sidebar">
    <a class="brand" href="index.php">
        <!-- <span class="brand-mark">M</span> -->
        <span>
            <strong>Mango</strong>
            <small>Monitoring System</small>
        </span>
    </a>

    <div class="nav-label">MENU UTAMA</div>

    <nav class="side-nav">
        <?php
        $menu = [
            'dashboard' => ['▦', 'Dashboard'],
            'monitoring' => ['⌁', 'Monitoring Sensor'],
            'samples' => ['◫', 'Data Sampel Mangga'],
            'upload' => ['↑', 'Upload & Klasifikasi'],
            'demo' => ['◉', 'Demo Deteksi Mangga'],
            'results' => ['▤', 'Hasil Deteksi'],
            'analysis' => ['▥', 'Analisis & Evaluasi'],
            'settings' => ['⚙', 'Pengaturan'],
        ];

        foreach ($menu as $key => [$icon, $label]):
        ?>
            <a
                class="<?= $page === $key ? 'active' : '' ?>"
                href="index.php?page=<?= e($key) ?>"
            >
                <span class="nav-icon"><?= e($icon) ?></span>
                <?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
        <!--
        <div class="user-mini">
            <span class="avatar">A</span>
            <span>
                <b><?= e($_SESSION['user']['name'] ?? 'Admin') ?></b>
                <small>Administrator</small>
            </span>
        </div>
        -->

        <a class="logout-link" href="logout.php">Keluar ↗</a>
    </div>
</aside>
