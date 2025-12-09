<?php
// sidebar.php (o header-panel.php donde esté el sidebar)
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<div class="position-sticky pt-3 sidebar-sticky">
    <div class="user-info text-center mb-4">
        <img src="https://via.placeholder.com/150/f59e0b/ffffff?text=<?= strtoupper(substr($userEmail, 0, 1)) ?>"
            class="rounded-circle mb-2" alt="Avatar" style="width: 80px; height: 80px;">
        <h5 class="mb-0"><?= htmlspecialchars(explode('@', $userEmail)[0]) ?></h5>
        <span class="badge bg-warning text-dark mt-1"><?= htmlspecialchars($userType) ?></span>
    </div>

    <h6
        class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted text-uppercase">
        <span>Gestión Personal</span>
    </h6>
    <ul class="nav flex-column mb-2">
        <li class="nav-item">
            <a class="nav-link <?= ($currentPage == 'panel.php' ? 'active' : '') ?>" href="panel.php">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($currentPage == 'mis_promociones.php' ? 'active' : '') ?>"
                href="mis_promociones.php">
                <i class="fas fa-tags"></i>
                <span>Mis Promocioness</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($currentPage == 'promociones_disponibles.php' ? 'active' : '') ?>"
                href="promociones_disponibles.php">
                <i class="fas fa-search"></i>
                <span>Buscar Promociones</span>
            </a>
        </li>
    </ul>

    <h6
        class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted text-uppercase">
        <span>Mi Cuenta</span>
    </h6>
    <ul class="nav flex-column mb-2">
        <li class="nav-item">
            <a class="nav-link <?= ($currentPage == 'editar_perfil.php' ? 'active' : '') ?>" href="editar_perfil.php">
                <i class="fas fa-user-edit"></i>
                <span>Editar Perfil</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($currentPage == 'cambiar_password.php' ? 'active' : '') ?>"
                href="cambiar_password.php">
                <i class="fas fa-key"></i>
                <span>Cambiar Contraseña</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="#">
                <i class="fas fa-star"></i>
                <span>Favoritos</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="#">
                <i class="fas fa-qrcode"></i>
                <span>Mi Código QR</span>
            </a>
        </li>
    </ul>

    <h6
        class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted text-uppercase">
        <span>Sistema</span>
    </h6>
    <ul class="nav flex-column mb-2">
        <li class="nav-item">
            <a class="nav-link" href="<?= SITE_URL ?>index.php">
                <i class="fas fa-home"></i>
                <span>Volver al Sitio</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-danger" href="<?= SITE_URL ?>logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Cerrar Sesión</span>
            </a>
        </li>
    </ul>
</div>