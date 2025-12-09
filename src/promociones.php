<?php
require_once 'includes/config.php';
require_once 'includes/database.php';

$pageTitle = "Promociones - Bandera Shopping";
require_once 'includes/header.php';

// Función para convertir números a nombres de días
function convertirDias($diasSemana)
{
    $diasMap = [
        '1' => 'Lunes',
        '2' => 'Martes',
        '3' => 'Miércoles',
        '4' => 'Jueves',
        '5' => 'Viernes',
        '6' => 'Sábado',
        '7' => 'Domingo'
    ];

    if (strpos($diasSemana, ',') !== false) {
        $numerosDias = explode(',', $diasSemana);
        $nombresDias = [];
        foreach ($numerosDias as $numero) {
            $numero = trim($numero);
            if (isset($diasMap[$numero])) {
                $nombresDias[] = $diasMap[$numero];
            }
        }
        return implode(', ', $nombresDias);
    }

    return isset($diasMap[$diasSemana]) ? $diasMap[$diasSemana] : $diasSemana;
}

$database = new Database();
$conn = $database->getConnection();

// Configuración de paginación
$por_pagina = 6;
$pagina_actual = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;

// Filtros
$filtros = [
    'busqueda' => $_GET['busqueda'] ?? '',
    'categoria' => $_GET['categoria'] ?? '',
    'local' => $_GET['local'] ?? ''
];

$promociones = [];
$total_promociones = 0;
$total_paginas = 1;

try {
    // Query para contar total con filtros
    $query_count = "
        SELECT COUNT(*) as total
        FROM promociones p
        INNER JOIN locales l ON p.codLocal = l.codLocal
        WHERE p.estadoPromo = 'aprobada'
        AND p.fechaHastaPromo >= CURDATE()
    ";
    $params = [];

    // Aplicar filtros al count
    if (!empty($filtros['busqueda'])) {
        $query_count .= " AND (p.textoPromo LIKE :busqueda OR l.nombreLocal LIKE :busqueda)";
        $params[':busqueda'] = '%' . $filtros['busqueda'] . '%';
    }

    if (!empty($filtros['categoria'])) {
        $query_count .= " AND p.categoriaCliente = :categoria";
        $params[':categoria'] = $filtros['categoria'];
    }

    if (!empty($filtros['local'])) {
        $query_count .= " AND l.nombreLocal = :local";
        $params[':local'] = $filtros['local'];
    }

    // Obtener total de promociones
    $stmt_count = $conn->prepare($query_count);
    foreach ($params as $key => $value) {
        $stmt_count->bindValue($key, $value);
    }
    $stmt_count->execute();
    $total_promociones = $stmt_count->fetch(PDO::FETCH_ASSOC)['total'];
    $total_paginas = ceil($total_promociones / $por_pagina);

    // Asegurar que la página actual esté dentro del rango válido
    if ($pagina_actual < 1)
        $pagina_actual = 1;
    if ($total_paginas > 0 && $pagina_actual > $total_paginas) {
        $pagina_actual = $total_paginas;
    }

    // Calcular offset
    $offset = ($pagina_actual - 1) * $por_pagina;
    if ($offset < 0)
        $offset = 0;

    // Query para obtener promociones con filtros y paginación
    $query = "
        SELECT 
            p.codPromo, 
            p.textoPromo, 
            p.fechaDesdePromo, 
            p.fechaHastaPromo, 
            p.diasSemana,
            p.categoriaCliente,
            l.nombreLocal,
            l.ubicacionLocal,
            l.rubroLocal
        FROM 
            promociones p
        INNER JOIN 
            locales l ON p.codLocal = l.codLocal
        WHERE 
            p.estadoPromo = 'aprobada'
        AND 
            p.fechaHastaPromo >= CURDATE()
    ";

    // Aplicar filtros
    if (!empty($filtros['busqueda'])) {
        $query .= " AND (p.textoPromo LIKE :busqueda OR l.nombreLocal LIKE :busqueda)";
    }

    if (!empty($filtros['categoria'])) {
        $query .= " AND p.categoriaCliente = :categoria";
    }

    if (!empty($filtros['local'])) {
        $query .= " AND l.nombreLocal = :local";
    }

    $query .= " ORDER BY p.fechaCreacion DESC LIMIT :limit OFFSET :offset";

    $stmt = $conn->prepare($query);

    // Vincular parámetros de manera segura
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }

    // Vincular parámetros de paginación
    $stmt->bindValue(':limit', $por_pagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();
    $promociones = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener categorías únicas para el filtro
    $query_categorias = "SELECT DISTINCT categoriaCliente FROM promociones WHERE estadoPromo = 'aprobada' ORDER BY categoriaCliente";
    $stmt_categorias = $conn->query($query_categorias);
    $categorias = $stmt_categorias->fetchAll(PDO::FETCH_COLUMN);

    // Obtener locales únicos para el filtro
    $query_locales = "SELECT DISTINCT l.nombreLocal 
                     FROM locales l 
                     INNER JOIN promociones p ON l.codLocal = p.codLocal 
                     WHERE p.estadoPromo = 'aprobada' 
                     ORDER BY l.nombreLocal";
    $stmt_locales = $conn->query($query_locales);
    $locales = $stmt_locales->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    echo "<div class='alert alert-danger' role='alert'>Error al cargar promociones: " . $e->getMessage() . "</div>";
    $promociones = [];
}

// Construir URL base para paginación manteniendo filtros
$url_base = "promociones.php?" . htmlspecialchars(http_build_query($filtros), ENT_QUOTES);
?>

<link rel="stylesheet" href="css/promociones.css">

<div class="page-container">
    <!-- Header -->
    <header class="page-header" aria-labelledby="page-title">
        <h1 id="page-title" class="page-title">Promociones Disponibles del Shopping</h1>
        <p class="page-subtitle">
            Descubre todas las promociones activas de nuestros locales.
            Aprovecha descuentos exclusivos y ofertas especiales en tu centro comercial favorito.
        </p>
    </header>

    <!-- Filtros -->
    <section class="filters-section" aria-labelledby="filters-title">
        <h2 id="filters-title" class="visually-hidden">Filtros de búsqueda</h2>
        <form method="GET" class="filters-row" aria-label="Filtrar promociones">
            <div class="filter-group">
                <label for="busqueda-input" class="filter-label">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    Buscar promoción
                </label>
                <input type="text" id="busqueda-input" name="busqueda" class="filter-input"
                    placeholder="Texto de la promoción o local..." value="<?= htmlspecialchars($filtros['busqueda']) ?>"
                    aria-describedby="busqueda-help">
                <small id="busqueda-help" class="visually-hidden">Ingresa texto para buscar promociones por nombre o
                    local</small>
            </div>

            <div class="filter-group">
                <label for="categoria-select" class="filter-label">
                    <i class="fas fa-star" aria-hidden="true"></i>
                    Categoría
                </label>
                <select id="categoria-select" name="categoria" class="filter-select">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?= htmlspecialchars($categoria) ?>" <?= $filtros['categoria'] === $categoria ? 'selected' : '' ?>>
                            <?= htmlspecialchars($categoria) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="local-select" class="filter-label">
                    <i class="fas fa-store" aria-hidden="true"></i>
                    Local
                </label>
                <select id="local-select" name="local" class="filter-select">
                    <option value="">Todos los locales</option>
                    <?php foreach ($locales as $local): ?>
                        <option value="<?= htmlspecialchars($local) ?>" <?= $filtros['local'] === $local ? 'selected' : '' ?>>
                            <?= htmlspecialchars($local) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <div class="filter-buttons">
                    <button type="submit" class="btn-filter" aria-label="Aplicar filtros">
                        <i class="fas fa-filter" aria-hidden="true"></i>
                        <span>Aplicar filtros</span>
                    </button>
                    <a href="promociones.php" class="btn-filter btn-clear" aria-label="Limpiar todos los filtros">
                        <i class="fas fa-times" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </a>
                </div>
            </div>
        </form>
    </section>

    <!-- Barra de estadísticas -->
    <div class="stats-bar" role="region" aria-label="Estadísticas de promociones">
        <div class="stats-info" aria-live="polite" aria-atomic="true">
            <span class="sr-only">Resultados de búsqueda:</span>
            Mostrando <span class="stats-count"><?= count($promociones) ?></span>
            de <span class="stats-total"><?= $total_promociones ?></span>
            <?= $total_promociones === 1 ? 'promoción' : 'promociones' ?>
            <?php if (!empty($filtros['busqueda']) || !empty($filtros['categoria']) || !empty($filtros['local'])): ?>
                con los filtros aplicados
            <?php endif; ?>
            <?php if ($total_paginas > 1): ?>
                - Página <?= $pagina_actual ?> de <?= $total_paginas ?>
            <?php endif; ?>
        </div>
        <div class="stats-info">
            <i class="fas fa-gift" aria-hidden="true"></i>
            Ofertas Exclusivas Bandera Shopping
        </div>
    </div>

    <!-- Grid de promociones -->
    <?php if (!empty($promociones)): ?>
        <div class="promociones-grid" role="list" aria-label="Lista de promociones disponibles">
            <?php foreach ($promociones as $index => $promo): ?>
                <article class="promocion-card" style="animation-delay: <?= ($index * 0.1) ?>s" role="listitem">
                    <header class="promocion-header">
                        <div class="promocion-icon" aria-hidden="true">
                            <i class="fas fa-tag" aria-hidden="true"></i>
                        </div>
                        <h3 class="promocion-title">
                            <?= htmlspecialchars($promo['nombreLocal']) ?>
                        </h3>
                    </header>

                    <div class="promocion-info">
                        <div class="info-item">
                            <div class="info-icon" aria-hidden="true">
                                <i class="fas fa-store" aria-hidden="true"></i>
                            </div>
                            <span><?= htmlspecialchars($promo['rubroLocal']) ?></span>
                        </div>

                        <div class="info-item">
                            <div class="info-icon" aria-hidden="true">
                                <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                            </div>
                            <span><?= htmlspecialchars($promo['ubicacionLocal']) ?></span>
                        </div>

                        <div class="info-item">
                            <div class="info-icon" aria-hidden="true">
                                <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                            </div>
                            <span>Válido hasta: <?= date('d/m/Y', strtotime($promo['fechaHastaPromo'])) ?></span>
                        </div>

                        <div class="info-item">
                            <div class="info-icon" aria-hidden="true">
                                <i class="fas fa-clock" aria-hidden="true"></i>
                            </div>
                            <span>Días: <?= htmlspecialchars(convertirDias($promo['diasSemana'])) ?></span>
                        </div>

                        <div class="info-item">
                            <div class="info-icon" aria-hidden="true">
                                <i class="fas fa-bullhorn" aria-hidden="true"></i>
                            </div>
                            <span class="promocion-texto"><?= htmlspecialchars($promo['textoPromo']) ?></span>
                        </div>
                    </div>

                    <footer class="promocion-actions">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span
                                class="categoria-badge 
                                <?= $promo['categoriaCliente'] == 'Premium' ? 'categoria-premium' :
                                    ($promo['categoriaCliente'] == 'Medium' ? 'categoria-medium' : 'categoria-inicial') ?>"
                                role="status" aria-label="Categoría: <?= htmlspecialchars($promo['categoriaCliente']) ?>">
                                <?= htmlspecialchars($promo['categoriaCliente']) ?>
                            </span>
                            <small class="text-muted">
                                <i class="fas fa-calendar me-1" aria-hidden="true"></i>
                                Desde <?= date('d/m/Y', strtotime($promo['fechaDesdePromo'])) ?>
                            </small>
                        </div>

                        <?php if (isset($_SESSION['user_id']) && $_SESSION['user_type'] == 'cliente'): ?>
                            <a href="cliente/solicitar_promocion.php?id=<?= $promo['codPromo'] ?>" class="btn-promocion"
                                aria-label="Solicitar promoción de <?= htmlspecialchars($promo['nombreLocal']) ?>">
                                <i class="fas fa-paper-plane me-2" aria-hidden="true"></i>
                                Solicitar Promoción
                            </a>
                        <?php else: ?>
                            <a href="login.php?redirect=promociones.php&id=<?= $promo['codPromo'] ?>" class="btn-promocion"
                                aria-label="Iniciar sesión para solicitar esta promoción">
                                <i class="fas fa-paper-plane me-2" aria-hidden="true"></i>
                                Solicitar Promoción
                            </a>
                        <?php endif; ?>
                    </footer>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- PAGINACIÓN -->
        <?php if ($total_paginas > 1): ?>
            <nav aria-label="Paginación de promociones" class="pagination-section">
                <ul class="pagination justify-content-center">
                    <!-- Botón Anterior -->
                    <li class="page-item <?= $pagina_actual == 1 ? 'disabled' : '' ?>">
                        <a class="page-link"
                            href="<?= $pagina_actual > 1 ? $url_base . '&pagina=' . ($pagina_actual - 1) : '#' ?>"
                            aria-label="Página anterior" <?= $pagina_actual == 1 ? 'tabindex="-1" aria-disabled="true"' : '' ?>>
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
                            <a class="page-link" href="<?= $url_base ?>&pagina=<?= $i ?>" aria-label="Página <?= $i ?>"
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
                            <a class="page-link" href="<?= $url_base ?>&pagina=<?= $total_paginas ?>"
                                aria-label="Ir a la página <?= $total_paginas ?>">
                                <?= $total_paginas ?>
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- Botón Siguiente -->
                    <li class="page-item <?= $pagina_actual == $total_paginas ? 'disabled' : '' ?>">
                        <a class="page-link"
                            href="<?= $pagina_actual < $total_paginas ? $url_base . '&pagina=' . ($pagina_actual + 1) : '#' ?>"
                            aria-label="Página siguiente" <?= $pagina_actual == $total_paginas ? 'tabindex="-1" aria-disabled="true"' : '' ?>>
                            <span aria-hidden="true">&raquo;</span>
                            <span class="visually-hidden">Página siguiente</span>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>

    <?php else: ?>
        <div class="empty-state" role="region" aria-label="Sin resultados">
            <div class="empty-icon" aria-hidden="true">
                <i class="fas fa-tags"></i>
            </div>
            <h2 class="empty-title">No se encontraron promociones</h2>
            <p class="empty-text">
                <?php if (!empty($filtros['busqueda']) || !empty($filtros['categoria']) || !empty($filtros['local'])): ?>
                    No hay promociones que coincidan con los filtros aplicados.<br>
                    Intenta modificar los criterios de búsqueda.
                <?php else: ?>
                    No hay promociones activas en este momento.<br>
                    ¡Pronto habrá nuevas ofertas para ti!
                <?php endif; ?>
            </p>
            <?php if (!empty($filtros['busqueda']) || !empty($filtros['categoria']) || !empty($filtros['local'])): ?>
                <a href="promociones.php" class="btn-promocion" aria-label="Limpiar filtros y ver todas las promociones">
                    <i class="fas fa-times me-2" aria-hidden="true"></i>
                    Limpiar filtros
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Botón flotante -->
<button class="floating-action" onclick="scrollToTop()" aria-label="Volver al inicio de la página"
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
        const promocionCards = document.querySelectorAll('.promocion-card');
        promocionCards.forEach(card => {
            card.addEventListener('mouseenter', function () {
                this.style.transform = 'translateY(-12px) scale(1.02)';
            });

            card.addEventListener('mouseleave', function () {
                this.style.transform = 'translateY(0) scale(1)';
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

        // Manejo de teclado para filtros
        document.querySelectorAll('.filter-input, .filter-select').forEach(input => {
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.target.matches('select')) {
                    e.preventDefault();
                    this.closest('form').submit();
                }
            });
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>