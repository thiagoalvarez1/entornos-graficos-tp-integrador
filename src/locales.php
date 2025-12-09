<?php
require_once 'includes/config.php';
require_once 'includes/database.php';

$pageTitle = "Locales - Bandera Shopping";
require_once 'includes/header.php';

// Conexión a la base de datos
$database = new Database();
$conn = $database->getConnection();

// Configuración de paginación
$por_pagina = 6;
$pagina_actual = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;

$locales = [];
$filtros = [
    'rubro' => $_GET['rubro'] ?? '',
    'busqueda' => $_GET['busqueda'] ?? ''
];

$total_locales = 0;
$total_paginas = 1;

try {
    // Query base para contar total
    $query_count = "SELECT COUNT(DISTINCT l.codLocal) as total
              FROM locales l 
              LEFT JOIN promociones p ON l.codLocal = p.codLocal AND p.estadoPromo = 'aprobada'
              WHERE l.estado = 'activo'";
    $params = [];

    // Aplicar filtros al count
    if (!empty($filtros['rubro'])) {
        $query_count .= " AND l.rubroLocal = :rubro";
        $params[':rubro'] = $filtros['rubro'];
    }

    if (!empty($filtros['busqueda'])) {
        $query_count .= " AND (l.nombreLocal LIKE :busqueda OR l.rubroLocal LIKE :busqueda)";
        $params[':busqueda'] = '%' . $filtros['busqueda'] . '%';
    }

    // Obtener total de locales
    $stmt_count = $conn->prepare($query_count);
    foreach ($params as $key => $value) {
        $stmt_count->bindValue($key, $value);
    }
    $stmt_count->execute();
    $total_locales = $stmt_count->fetch(PDO::FETCH_ASSOC)['total'];
    $total_paginas = ceil($total_locales / $por_pagina);

    // Asegurar que la página actual esté dentro del rango válido
    if ($pagina_actual < 1)
        $pagina_actual = 1;
    if ($total_paginas > 0 && $pagina_actual > $total_paginas) {
        $pagina_actual = $total_paginas;
    }

    // Calcular offset solo si hay resultados
    $offset = ($pagina_actual - 1) * $por_pagina;
    if ($offset < 0)
        $offset = 0;

    // Query para obtener locales con paginación
    $query = "SELECT l.*, COUNT(p.codPromo) as total_promociones 
              FROM locales l 
              LEFT JOIN promociones p ON l.codLocal = p.codLocal AND p.estadoPromo = 'aprobada'
              WHERE l.estado = 'activo'";

    // Aplicar filtros
    if (!empty($filtros['rubro'])) {
        $query .= " AND l.rubroLocal = :rubro";
    }

    if (!empty($filtros['busqueda'])) {
        $query .= " AND (l.nombreLocal LIKE :busqueda OR l.rubroLocal LIKE :busqueda)";
    }

    $query .= " GROUP BY l.codLocal ORDER BY l.nombreLocal LIMIT :limit OFFSET :offset";

    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }

    // Vincular parámetros de paginación de manera segura
    $stmt->bindValue(':limit', $por_pagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();
    $locales = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener rubros únicos para el filtro
    $query_rubros = "SELECT DISTINCT rubroLocal FROM locales WHERE estado = 'activo' ORDER BY rubroLocal";
    $stmt_rubros = $conn->query($query_rubros);
    $rubros = $stmt_rubros->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    echo "<div class='alert alert-danger' role='alert'>No se pudieron cargar los locales: " . $e->getMessage() . "</div>";
}

// Construir URL base para paginación manteniendo filtros
$url_base = "locales.php?" . htmlspecialchars(http_build_query($filtros), ENT_QUOTES);
?>

<link rel="stylesheet" href="css/locales.css">

<div class="page-container">
    <!-- Header -->
    <header class="page-header" aria-labelledby="page-title">
        <h1 id="page-title" class="page-title">Locales del Shopping</h1>
        <p class="page-subtitle">
            Descubre todos los locales disponibles y explora sus promociones exclusivas.
            Encuentra exactamente lo que buscas en nuestro centro comercial.
        </p>
    </header>

    <!-- Filtros -->
    <section class="filters-section" aria-labelledby="filters-title">
        <h2 id="filters-title" class="visually-hidden">Filtros de búsqueda de locales</h2>
        <form method="GET" class="filters-row" aria-label="Filtrar locales">
            <div class="filter-group">
                <label for="busqueda-local" class="filter-label">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    Buscar local
                </label>
                <input type="text" 
                       id="busqueda-local" 
                       name="busqueda" 
                       class="filter-input" 
                       placeholder="Nombre del local o rubro..."
                       value="<?= htmlspecialchars($filtros['busqueda']) ?>"
                       aria-describedby="busqueda-help">
                <small id="busqueda-help" class="visually-hidden">Ingresa texto para buscar locales por nombre o rubro</small>
            </div>

            <div class="filter-group">
                <label for="rubro-select" class="filter-label">
                    <i class="fas fa-tags" aria-hidden="true"></i>
                    Filtrar por rubro
                </label>
                <select id="rubro-select" name="rubro" class="filter-select">
                    <option value="">Todos los rubros</option>
                    <?php foreach ($rubros as $rubro): ?>
                            <option value="<?= htmlspecialchars($rubro) ?>" <?= $filtros['rubro'] === $rubro ? 'selected' : '' ?>>
                                <?= htmlspecialchars($rubro) ?>
                            </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <div class="filter-buttons">
                    <button type="submit" class="btn-filter" aria-label="Aplicar filtros de búsqueda">
                        <i class="fas fa-filter" aria-hidden="true"></i>
                        <span>Aplicar filtros</span>
                    </button>
                    <a href="locales.php" class="btn-filter btn-clear" aria-label="Limpiar todos los filtros">
                        <i class="fas fa-times" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </a>
                </div>
            </div>
        </form>
    </section>

    <!-- Barra de estadísticas -->
    <div class="stats-bar" role="region" aria-label="Estadísticas de locales">
        <div class="stats-info" aria-live="polite" aria-atomic="true">
            <span class="visually-hidden">Resultados de búsqueda:</span>
            Mostrando <span class="stats-count"><?= count($locales) ?></span>
            de <span class="stats-total"><?= $total_locales ?></span>
            <?= $total_locales === 1 ? 'local' : 'locales' ?>
            <?php if (!empty($filtros['rubro']) || !empty($filtros['busqueda'])): ?>
                    con los filtros aplicados
            <?php endif; ?>
            <?php if ($total_paginas > 1): ?>
                    - Página <?= $pagina_actual ?> de <?= $total_paginas ?>
            <?php endif; ?>
        </div>
        <div class="stats-info">
            <i class="fas fa-store" aria-hidden="true"></i>
            Centro Comercial Bandera Shopping
        </div>
    </div>

    <!-- Grid de locales -->
    <?php if (!empty($locales)): ?>
            <div class="locales-grid" role="list" aria-label="Lista de locales disponibles">
                <?php foreach ($locales as $index => $local): ?>
                        <article class="local-card" style="animation-delay: <?= ($index * 0.1) ?>s" role="listitem">
                            <header class="local-header">
                                <div class="local-icon" aria-hidden="true">
                                    <i class="fas fa-store" aria-hidden="true"></i>
                                </div>
                                <h2 class="local-title">
                                    <?= htmlspecialchars($local['nombreLocal']) ?>
                                </h2>
                            </header>

                            <div class="local-info">
                                <div class="info-item">
                                    <div class="info-icon" aria-hidden="true">
                                        <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                                    </div>
                                    <span><?= htmlspecialchars($local['ubicacionLocal']) ?></span>
                                </div>

                                <div class="info-item">
                                    <div class="info-icon" aria-hidden="true">
                                        <i class="fas fa-building" aria-hidden="true"></i>
                                    </div>
                                    <span><?= htmlspecialchars($local['direccion'] ?? 'Dirección no disponible') ?></span>
                                </div>

                                <div class="info-item">
                                    <div class="info-icon" aria-hidden="true">
                                        <i class="fas fa-tags" aria-hidden="true"></i>
                                    </div>
                                    <span class="rubro-badge" role="status" aria-label="Rubro: <?= htmlspecialchars($local['rubroLocal']) ?>">
                                        <?= htmlspecialchars($local['rubroLocal']) ?>
                                    </span>
                                </div>

                                <div class="info-item">
                                    <div class="info-icon" aria-hidden="true">
                                        <i class="fas fa-gift" aria-hidden="true"></i>
                                    </div>
                                    <span>
                                        <span class="promociones-count" aria-label="<?= $local['total_promociones'] ?> promociones activas">
                                            <?= $local['total_promociones'] ?>
                                        </span>
                                        promociones activas
                                    </span>
                                </div>
                            </div>

                            <footer class="local-actions">
                                <?php if ($local['total_promociones'] > 0): ?>
                                        <a href="promociones.php?local=<?= urlencode($local['nombreLocal']) ?>" 
                                           class="btn-promociones" 
                                           aria-label="Ver promociones de <?= htmlspecialchars($local['nombreLocal']) ?>">
                                            <i class="fas fa-eye" aria-hidden="true"></i>
                                            <span>Ver promociones</span>
                                        </a>
                                <?php else: ?>
                                        <span class="btn-promociones disabled" role="button" aria-disabled="true" aria-label="No hay promociones disponibles para este local">
                                            <i class="fas fa-info-circle" aria-hidden="true"></i>
                                            <span>Sin promociones activas</span>
                                        </span>
                                <?php endif; ?>
                            </footer>
                        </article>
                <?php endforeach; ?>
            </div>

            <!-- PAGINACIÓN -->
            <?php if ($total_paginas > 1): ?>
                    <nav aria-label="Paginación de locales" class="pagination-section">
                        <ul class="pagination justify-content-center">
                            <!-- Botón Anterior -->
                            <li class="page-item <?= $pagina_actual == 1 ? 'disabled' : '' ?>">
                                <a class="page-link" 
                                   href="<?= $pagina_actual > 1 ? $url_base . '&pagina=' . ($pagina_actual - 1) : '#' ?>" 
                                   aria-label="Página anterior"
                                   <?= $pagina_actual == 1 ? 'tabindex="-1" aria-disabled="true"' : '' ?>>
                                    <span aria-hidden="true">&laquo;</span>
                                    <span class="visually-hidden">Página anterior</span>
                                </a>
                            </li>

                            <!-- Números de página -->
                            <?php
                            $inicio = max(1, $pagina_actual - 2);
                            $fin = min($total_paginas, $pagina_actual + 2);

                            if ($inicio > 1) {
                                echo '<li class="page-item"><a class="page-link" href="' . $url_base . '&pagina=1" aria-label="Ir a la página 1">1</a></li>';
                                if ($inicio > 2)
                                    echo '<li class="page-item disabled"><span class="page-link" aria-hidden="true">...</span></li>';
                            }

                            for ($i = $inicio; $i <= $fin; $i++):
                                ?>
                                    <li class="page-item <?= $i == $pagina_actual ? 'active' : '' ?>">
                                        <a class="page-link" 
                                           href="<?= $url_base ?>&pagina=<?= $i ?>"
                                           aria-label="Página <?= $i ?>"
                                           <?= $i == $pagina_actual ? 'aria-current="page"' : '' ?>>
                                            <?= $i ?>
                                        </a>
                                    </li>
                            <?php endfor; ?>

                            <?php if ($fin < $total_paginas): ?>
                                    <?php if ($fin < $total_paginas - 1): ?>
                                            <li class="page-item disabled"><span class="page-link" aria-hidden="true">...</span></li>
                                    <?php endif; ?>
                                    <li class="page-item">
                                        <a class="page-link"
                                           href="<?= $url_base ?>&pagina=<?= $total_paginas ?>"
                                           aria-label="Ir a la página <?= $total_paginas ?>">
                                            <?= $total_paginas ?>
                                        </a>
                                    </li>
                            <?php endif; ?>

                            <!-- Botón Siguiente -->
                            <li class="page-item <?= $pagina_actual == $total_paginas ? 'disabled' : '' ?>">
                                <a class="page-link" 
                                   href="<?= $pagina_actual < $total_paginas ? $url_base . '&pagina=' . ($pagina_actual + 1) : '#' ?>" 
                                   aria-label="Página siguiente"
                                   <?= $pagina_actual == $total_paginas ? 'tabindex="-1" aria-disabled="true"' : '' ?>>
                                    <span aria-hidden="true">&raquo;</span>
                                    <span class="visually-hidden">Página siguiente</span>
                                </a>
                            </li>
                        </ul>
                    </nav>
            <?php endif; ?>

    <?php else: ?>
            <div class="empty-state" role="region" aria-label="Sin resultados de búsqueda">
                <div class="empty-icon" aria-hidden="true">
                    <i class="fas fa-store-slash" aria-hidden="true"></i>
                </div>
                <h2 class="empty-title">No se encontraron locales</h2>
                <p class="empty-text">
                    <?php if (!empty($filtros['busqueda']) || !empty($filtros['rubro'])): ?>
                            No hay locales que coincidan con los filtros aplicados.<br>
                            Intenta modificar los criterios de búsqueda.
                    <?php else: ?>
                            No hay locales disponibles en este momento.<br>
                            ¡Pronto habrá nuevas opciones para ti!
                    <?php endif; ?>
                </p>
                <?php if (!empty($filtros['busqueda']) || !empty($filtros['rubro'])): ?>
                        <a href="locales.php" class="btn-promociones" aria-label="Limpiar filtros y ver todos los locales">
                            <i class="fas fa-times" aria-hidden="true"></i>
                            <span>Limpiar filtros</span>
                        </a>
                <?php endif; ?>
            </div>
    <?php endif; ?>
</div>

<!-- Botón flotante -->
<button class="floating-action" 
        onclick="scrollToTop()" 
        aria-label="Volver al inicio de la página"
        title="Volver arriba">
    <i class="fas fa-chevron-up" aria-hidden="true"></i>
</button>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Smooth scroll to top
        window.scrollToTop = function () {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
            // Enfocar el header después de scroll
            setTimeout(() => {
                const header = document.querySelector('.page-header');
                if (header) {
                    header.setAttribute('tabindex', '-1');
                    header.focus();
                }
            }, 300);
        };

        // Mostrar/ocultar botón flotante
        const floatingBtn = document.querySelector('.floating-action');

        function toggleFloatingButton() {
            if (window.scrollY > 300) {
                floatingBtn.style.opacity = '1';
                floatingBtn.style.transform = 'translateY(0) scale(1)';
                floatingBtn.removeAttribute('aria-hidden');
            } else {
                floatingBtn.style.opacity = '0';
                floatingBtn.style.transform = 'translateY(20px) scale(0.8)';
                floatingBtn.setAttribute('aria-hidden', 'true');
            }
        }

        window.addEventListener('scroll', toggleFloatingButton);
        toggleFloatingButton(); // Estado inicial

        // Efectos hover en tarjetas
        const localCards = document.querySelectorAll('.local-card');
        localCards.forEach(card => {
            card.addEventListener('mouseenter', function () {
                this.style.transform = 'translateY(-12px) scale(1.02)';
            });

            card.addEventListener('mouseleave', function () {
                this.style.transform = 'translateY(0) scale(1)';
            });

            // Navegación por teclado
            card.addEventListener('focus', function () {
                this.style.boxShadow = '0 8px 25px rgba(0, 123, 255, 0.3)';
            });

            card.addEventListener('blur', function () {
                this.style.boxShadow = '';
            });
        });

        // Manejo de teclado para formulario
        document.querySelectorAll('.filter-input, .filter-select').forEach(input => {
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    this.closest('form').submit();
                }
            });
        });

        // Animación de contador
        const statsCount = document.querySelector('.stats-count');
        const statsTotal = document.querySelector('.stats-total');

        if (statsCount && statsTotal) {
            const finalValue = parseInt(statsCount.textContent);
            const totalValue = parseInt(statsTotal.textContent);
            let currentValue = 0;
            const increment = Math.max(1, Math.ceil(finalValue / 30));

            const counter = setInterval(() => {
                currentValue += increment;
                if (currentValue >= finalValue) {
                    statsCount.textContent = finalValue;
                    clearInterval(counter);
                } else {
                    statsCount.textContent = currentValue;
                }
            }, 50);
        }

        // Focus management for search
        const searchInput = document.getElementById('busqueda-local');
        if (searchInput) {
            // Auto-focus al cargar si tiene valor
            if (searchInput.value) {
                searchInput.focus();
            }
            
            // Agregar atajo de teclado (Ctrl+F o Cmd+F)
            document.addEventListener('keydown', function (e) {
                if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                    e.preventDefault();
                    searchInput.focus();
                    searchInput.select();
                }
            });
        }

        // Mejorar anuncios de estado para botones deshabilitados
        document.querySelectorAll('.btn-promociones.disabled').forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                // Anunciar que está deshabilitado
                const alert = document.createElement('div');
                alert.className = 'visually-hidden';
                alert.setAttribute('role', 'alert');
                alert.textContent = 'Este local no tiene promociones disponibles en este momento';
                document.body.appendChild(alert);
                setTimeout(() => alert.remove(), 3000);
            });
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>