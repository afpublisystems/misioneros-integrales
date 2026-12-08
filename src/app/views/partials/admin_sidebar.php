<header class="admin-barra-movil">
    <button type="button" class="admin-barra-movil__toggle" id="admin-menu-toggle"
            aria-label="Abrir menú" aria-expanded="false" aria-controls="admin-sidebar">
        <i class="fas fa-bars"></i>
    </button>
    <img src="/public/assets/logos/logo-mi-t.png" alt="MI">
    <span>Admin</span>
</header>
<div class="admin-overlay" id="admin-overlay"></div>

<aside class="admin-sidebar" id="admin-sidebar">
    <div class="admin-sidebar__logo">
        <img src="/public/assets/logos/logo-mi-t.png" alt="MI">
        <div>
            <strong>Admin</strong>
            <span><?= htmlspecialchars($_SESSION['usuario_nombre'] ?? '') ?></span>
        </div>
        <button type="button" class="admin-sidebar__cerrar" id="admin-menu-cerrar" aria-label="Cerrar menú">
            <i class="fas fa-times"></i>
        </button>
    </div>


    <nav class="admin-nav">
        <?php $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); ?>

        <a href="/admin" class="admin-nav__item <?= $uri === '/admin' ? 'activo' : '' ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="/admin/candidatos" class="admin-nav__item <?= str_starts_with($uri, '/admin/candidatos') ? 'activo' : '' ?>">
            <i class="fas fa-users"></i> Candidatos
        </a>
        <a href="/admin/estadisticas" class="admin-nav__item <?= $uri === '/admin/estadisticas' ? 'activo' : '' ?>">
            <i class="fas fa-chart-bar"></i> Estadísticas
        </a>
        <a href="/admin/evangelismo" class="admin-nav__item <?= $uri === '/admin/evangelismo' ? 'activo' : '' ?>">
            <i class="fas fa-hand-holding-heart"></i> Evangelismo
        </a>
        <a href="/admin/practicas" class="admin-nav__item <?= str_starts_with($uri, '/admin/practicas') ? 'activo' : '' ?>">
            <i class="fas fa-church"></i> Prácticas
        </a>
        <a href="/admin/notas" class="admin-nav__item <?= str_starts_with($uri, '/admin/notas') ? 'activo' : '' ?>">
            <i class="fas fa-graduation-cap"></i> Notas
        </a>
        <a href="/admin/coordinadores" class="admin-nav__item <?= str_starts_with($uri, '/admin/coordinadores') ? 'activo' : '' ?>">
            <i class="fas fa-id-badge"></i> Coordinadores
        </a>
        <?php if ($_SESSION['usuario_rol'] === 'admin'): ?>
        <a href="/admin/galeria" class="admin-nav__item <?= $uri === '/admin/galeria' ? 'activo' : '' ?>">
            <i class="fas fa-images"></i> Galería
        </a>
        <a href="/admin/colaboradores" class="admin-nav__item <?= str_starts_with($uri, '/admin/colaboradores') ? 'activo' : '' ?>">
            <i class="fas fa-handshake"></i> Colaboradores
        </a>
        <?php endif; ?>

        <a href="/admin/finanzas" class="admin-nav__item <?= str_starts_with($uri, '/admin/finanzas') ? 'activo' : '' ?>">
            <i class="fas fa-dollar-sign"></i> Finanzas
        </a>

        <a href="/admin/caja" class="admin-nav__item <?= $uri === '/admin/caja' ? 'activo' : '' ?>">
            <i class="fas fa-cash-register"></i> Caja rápida
        </a>

        <a href="/admin/perfil" class="admin-nav__item <?= str_starts_with($uri, '/admin/perfil') ? 'activo' : '' ?>">
            <i class="fas fa-user-cog"></i> Mi Perfil
        </a>
        <?php if ($_SESSION['usuario_rol'] === 'admin'): ?>
        <a href="/admin/migraciones" class="admin-nav__item <?= str_starts_with($uri, '/admin/migraciones') ? 'activo' : '' ?>">
            <i class="fas fa-database"></i> Migraciones
        </a>
        <?php endif; ?>
        <div class="admin-nav__sep"></div>
        <a href="/" class="admin-nav__item" target="_blank">
            <i class="fas fa-globe"></i> Ver sitio público
        </a>
        <a href="/logout" class="admin-nav__item admin-nav__item--logout">
            <i class="fas fa-sign-out-alt"></i> Cerrar sesión
        </a>
    </nav>

    <div class="admin-sidebar__rol">
        <i class="fas fa-shield-alt"></i>
        <?= ucfirst($_SESSION['usuario_rol'] ?? '') ?>
    </div>
</aside>
