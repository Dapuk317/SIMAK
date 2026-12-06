<header class="topbar">
    <div class="topbar-left">
        <button class="toggle-btn" id="toggleSidebar">☰</button>
        <div>
            <h3>Dashboard</h3>
            <small>Sistem Informasi Manajemen Klinik</small>
        </div>
    </div>

    <div class="profile">
        <div class="profile-avatar">
            <?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?>
        </div>

        <div class="profile-info">
            <strong>
                <?= htmlspecialchars($user['nama_lengkap']) ?>
            </strong>
            <small>
                <?= ucfirst(htmlspecialchars($user['role'])) ?>
            </small>
        </div>
    </div>
</header>