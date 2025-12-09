<?php
require_once 'includes/config.php';
require_once 'includes/database.php';

$pageTitle = "Promociones - Bandera";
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
    echo "<div class='alert alert-danger'>Error al cargar promociones: " . $e->getMessage() . "</div>";
    $promociones = [];
}

// Construir URL base para paginación manteniendo filtros
$url_base = "promociones.php?" . htmlspecialchars(http_build_query($filtros), ENT_QUOTES);
?>

<link rel="stylesheet" href="css/promociones.css">

<div class="page-container">
    <!-- Header -->
    <div class="page-header">
        <h1 class="page-title">Promociones Disponibles del Shopping</h1>
        <p class="page-subtitle">
            Descubre todas las promociones activas de nuestros locales.
            Aprovecha descuentos exclusivos y ofertas especiales en tu centro comercial favorito.
        </p>
    </div>

    <!-- Filtros -->
    <div class="filters-section">
        <form method="GET" class="filters-row">
            <div class="filter-group">
                <label class="filter-label">
                    <i class="fas fa-search"></i>
                    Buscar promoción
                </label>
                <input type="text" name="busqueda" class="filter-input" placeholder="Texto de la promoción o local..."
                    value="<?= htmlspecialchars($filtros['busqueda']) ?>">
            </div>

            <div class="filter-group">
                <label class="filter-label">
                    <i class="fas fa-star"></i>
                    Categoría
                </label>
                <select name="categoria" class="filter-select">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?= htmlspecialchars($categoria) ?>" <?= $filtros['categoria'] === $categoria ? 'selected' : '' ?>>
                            <?= htmlspecialchars($categoria) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label">
                    <i class="fas fa-store"></i>
                    Local
                </label>
                <select name="local" class="filter-select">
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
                    <button type="submit" class="btn-filter">
                        <i class="fas fa-filter"></i>
                        Aplicar filtros
                    </button>
                    <a href="promociones.php" class="btn-filter btn-clear">
                        <i class="fas fa-times"></i>
                        Limpiar
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Barra de estadísticas -->
    <div class="stats-bar">
        <div class="stats-info">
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
            <i class="fas fa-gift"></i>
            Ofertas Exclusivas Bandera Shopping
        </div>
    </div>

    <!-- Grid de promociones -->
    <?php if (!empty($promociones)): ?>
        <div class="promociones-grid">
            <?php foreach ($promociones as $index => $promo): ?>
                <div class="promocion-card" style="animation-delay: <?= ($index * 0.1) ?>s">
                    <div class="promocion-header">
                        <div class="promocion-icon">
                            <i class="fas fa-tag"></i>
                        </div>
                        <h3 class="promocion-title">
                            <?= htmlspecialchars($promo['nombreLocal']) ?>
                        </h3>
                    </div>

                    <div class="promocion-info">
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-store"></i>
                            </div>
                            <span><?= htmlspecialchars($promo['rubroLocal']) ?></span>
                        </div>

                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <span><?= htmlspecialchars($promo['ubicacionLocal']) ?></span>
                        </div>

                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <span>Válido hasta: <?= date('d/m/Y', strtotime($promo['fechaHastaPromo'])) ?></span>
                        </div>

                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <span>Días: <?= htmlspecialchars(convertirDias($promo['diasSemana'])) ?></span>
                        </div>

                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-bullhorn"></i>
                            </div>
                            <span class="promocion-texto"><?= htmlspecialchars($promo['textoPromo']) ?></span>
                        </div>
                    </div>

                    <div class="promocion-actions">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span
                                class="categoria-badge 
                                <?= $promo['categoriaCliente'] == 'Premium' ? 'categoria-premium' :
                                    ($promo['categoriaCliente'] == 'Medium' ? 'categoria-medium' : 'categoria-inicial') ?>">
                                <?= htmlspecialchars($promo['categoriaCliente']) ?>
                            </span>
                            <small class="text-muted">
                                <i class="fas fa-calendar me-1"></i>
                                Desde <?= date('d/m/Y', strtotime($promo['fechaDesdePromo'])) ?>
                            </small>
                        </div>

                        <a href="login.php?id=<?= $promo['codPromo'] ?>" class="btn-promocion">
                            <i class="fas fa-paper-plane me-2"></i>
                            Solicitar Promoción
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- PAGINACIÓN -->
        <?php if ($total_paginas > 1): ?>
            <nav aria-label="Paginación de promociones" class="pagination-section">
                <ul class="pagination justify-content-center">
                    <!-- Botón Anterior -->
                    <li class="page-item <?= $pagina_actual == 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $url_base ?>&pagina=<?= $pagina_actual - 1 ?>" aria-label="Anterior">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>

                    <!-- Números de página -->
                    <?php
                    $inicio = max(1, $pagina_actual - 2);
                    $fin = min($total_paginas, $pagina_actual + 2);

                    if ($inicio > 1) {
                        echo '<li class="page-item"><a class="page-link" href="' . $url_base . '&pagina=1">1</a></li>';
                        if ($inicio > 2)
                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    }

                    for ($i = $inicio; $i <= $fin; $i++):
                        ?>
                        <li class="page-item <?= $i == $pagina_actual ? 'active' : '' ?>">
                            <a class="page-link" href="<?= $url_base ?>&pagina=<?= $i ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($fin < $total_paginas): ?>
                        <?php if ($fin < $total_paginas - 1): ?>
                            <li class="page-item disabled"><span class="page-link">...</span></li>
                        <?php endif; ?>
                        <li class="page-item"><a class="page-link"
                                href="<?= $url_base ?>&pagina=<?= $total_paginas ?>"><?= $total_paginas ?></a></li>
                    <?php endif; ?>

                    <!-- Botón Siguiente -->
                    <li class="page-item <?= $pagina_actual == $total_paginas ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $url_base ?>&pagina=<?= $pagina_actual + 1 ?>" aria-label="Siguiente">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>

    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">
                <i class="fas fa-tags"></i>
            </div>
            <h3 class="empty-title">No se encontraron promociones</h3>
            <p class="empty-text">
                <?php if (!empty($filtros['busqueda']) || !empty($filtros['categoria']) || !empty($filtros['local'])): ?>
                    No hay promociones que coincidan con los filtros aplicados.<br>
                    Intenta modificar los criterios de búsqueda.
                <?php else: ?>
                    No hay promociones activas en este momento.<br>
                    ¡Pronto habrá nuevas ofertas para ti!
                <?php endif; ?>
            </p>
        </div>
    <?php endif; ?>
</div>

<!-- Botón flotante -->
<div class="floating-action" onclick="scrollToTop()" title="Volver arriba">
    <i class="fas fa-chevron-up"></i>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Smooth scroll to top
        window.scrollToTop = function () {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        };

        // Show/hide floating action button
        const floatingBtn = document.querySelector('.floating-action');

        window.addEventListener('scroll', function () {
            if (window.scrollY > 300) {
                floatingBtn.style.opacity = '1';
                floatingBtn.style.transform = 'translateY(0) scale(1)';
            } else {
                floatingBtn.style.opacity = '0';
                floatingBtn.style.transform = 'translateY(20px) scale(0.8)';
            }
        });

        // Enhanced hover effects
        const promocionCards = document.querySelectorAll('.promocion-card');
        promocionCards.forEach(card => {
            card.addEventListener('mouseenter', function () {
                this.style.transform = 'translateY(-12px) scale(1.02)';
            });

            card.addEventListener('mouseleave', function () {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Stats counter animation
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
    });
</script>

<?php require_once 'includes/footer.php'; ?>