<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
$pageTitle = "Bandera Shopping - Descubre promociones y ofertas exclusivas";
require_once 'includes/header.php';

// Obtener promociones destacadas
$database = new Database();
$conn = $database->getConnection();

$query_promociones = "SELECT 
    p.codPromo,
    p.textoPromo,
    p.categoriaCliente,
    p.fechaDesdePromo,
    p.fechaHastaPromo,
    p.diasSemana,
    l.nombreLocal,
    l.ubicacionLocal,
    l.rubroLocal,
    u.nombreUsuario as nombreDueno
    FROM promociones p
    JOIN locales l ON p.codLocal = l.codLocal
    JOIN usuarios u ON l.codUsuario = u.codUsuario
    WHERE p.estadoPromo = 'aprobada' 
    AND p.fechaHastaPromo >= CURDATE()
    ORDER BY p.fechaCreacion DESC
    LIMIT 6";

$stmt_promociones = $conn->prepare($query_promociones);
$stmt_promociones->execute();
$promociones_destacadas = $stmt_promociones->fetchAll(PDO::FETCH_ASSOC);

// Obtener novedades activas
$query_novedades = "SELECT 
    textoNovedad, 
    tipoUsuario, 
    fechaHastaNovedad 
    FROM novedades 
    WHERE fechaHastaNovedad >= CURDATE() 
    AND fechaDesdeNovedad <= CURDATE()
    ORDER BY fechaCreacion DESC";

$stmt_novedades = $conn->prepare($query_novedades);
$stmt_novedades->execute();
$novedades_activas = $stmt_novedades->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas
$total_promociones = count($promociones_destacadas) > 0 ? count($promociones_destacadas) * 50 : 300;
?>

<link rel="stylesheet" href="css/home-styles.css">

<!-- HERO SECTION -->
<section class="hero-section" aria-labelledby="hero-title">
    <div class="hero-bg" aria-hidden="true"></div>
    <div class="container position-relative">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <div class="hero-content">
                    <span class="hero-badge animate-fade-up" role="status">
                        ✨ Nuevas ofertas cada día
                    </span>
                    <h1 id="hero-title" class="hero-title animate-fade-up" style="animation-delay: 0.1s;">
                        Descubre las mejores
                        <span class="text-gradient">promociones</span>
                    </h1>
                    <p class="hero-subtitle animate-fade-up" style="animation-delay: 0.2s;">
                        Encuentra ofertas exclusivas en tus locales favoritos del shopping.
                        Más de <?= $total_promociones ?>+ promociones activas esperándote.
                    </p>
                    <div class="hero-actions animate-fade-up" style="animation-delay: 0.3s;">
                        <a href="#promociones" class="btn-hero btn-primary">
                            <i class="fas fa-rocket" aria-hidden="true"></i>Ver promociones
                        </a>
                        <a href="#como-funciona" class="btn-hero btn-outline">
                            <i class="fas fa-play-circle" aria-hidden="true"></i>Cómo funciona
                        </a>
                    </div>
                    <div class="hero-stats animate-fade-up" style="animation-delay: 0.4s;" role="region"
                        aria-label="Estadísticas">
                        <div class="stat-item">
                            <div class="stat-number"><?= $total_promociones ?>+</div>
                            <div class="stat-label">Promociones</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">50+</div>
                            <div class="stat-label">Locales</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">50K+</div>
                            <div class="stat-label">Usuarios</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="floating-cards" role="list" aria-label="Categorías de promociones">
                    <?php if (!empty($promociones_destacadas)): ?>
                        <?php foreach (array_slice($promociones_destacadas, 0, 3) as $index => $promo): ?>
                            <div class="floating-card" role="listitem">
                                <div class="card-icon" aria-hidden="true">
                                    <?php
                                    $iconos = ['🛍️', '🎯', '⚡'];
                                    echo $iconos[$index] ?? '🎁';
                                    ?>
                                </div>
                                <div class="card-content">
                                    <h3 class="floating-card-title"><?= htmlspecialchars($promo['categoriaCliente']) ?></h3>
                                    <p><?= htmlspecialchars($promo['nombreLocal']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="floating-card" role="listitem">
                            <div class="card-icon" aria-hidden="true">🛍️</div>
                            <div class="card-content">
                                <h3 class="floating-card-title">Premium</h3>
                                <p>Fashion Store</p>
                            </div>
                        </div>
                        <div class="floating-card" role="listitem">
                            <div class="card-icon" aria-hidden="true">🎯</div>
                            <div class="card-content">
                                <h3 class="floating-card-title">Medium</h3>
                                <p>Tech World</p>
                            </div>
                        </div>
                        <div class="floating-card" role="listitem">
                            <div class="card-icon" aria-hidden="true">⚡</div>
                            <div class="card-content">
                                <h3 class="floating-card-title">Inicial</h3>
                                <p>Food Court</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="hero-wave" aria-hidden="true">
        <svg viewBox="0 0 1440 120" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path
                d="M0 120L60 110C120 100 240 80 360 70C480 60 600 60 720 65C840 70 960 80 1080 85C1200 90 1320 90 1380 90L1440 90V120H1380C1320 120 1200 120 1080 120C960 120 840 120 720 120C600 120 480 120 360 120C240 120 120 120 60 120H0V120Z"
                fill="white" />
        </svg>
    </div>
</section>

<!-- NOVEDADES SECTION -->
<?php if (!empty($novedades_activas)): ?>
    <section class="novedades-section" aria-labelledby="novedades-title">
        <div class="container">
            <div class="novedades-container">
                <div class="novedades-header">
                    <div class="novedades-icon" aria-hidden="true">
                        <i class="fas fa-bullhorn" aria-hidden="true"></i>
                    </div>
                    <h2 id="novedades-title" class="novedades-title">Novedades Importantes</h2>
                </div>
                <div class="novedades-slider" role="region" aria-label="Novedades deslizantes">
                    <?php foreach ($novedades_activas as $novedad):
                        $tipo_usuario = $novedad['tipoUsuario'];
                        $badge_class = match ($tipo_usuario) {
                            'todos' => 'badge-primary',
                            'cliente' => 'badge-success',
                            'dueño de local' => 'badge-warning',
                            'administrador' => 'badge-danger',
                            default => 'badge-primary'
                        };
                        ?>
                        <div class="novedad-item" role="article">
                            <div class="novedad-text">
                                <?= htmlspecialchars($novedad['textoNovedad']) ?>
                            </div>
                            <div class="novedad-meta">
                                <span class="novedad-badge <?= $badge_class ?>" role="status">
                                    <?= $tipo_usuario == 'todos' ? 'Para todos' : 'Para ' . $tipo_usuario ?>
                                </span>
                                <span class="novedad-fecha">
                                    <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                                    Hasta <?= date('d/m/Y', strtotime($novedad['fechaHastaNovedad'])) ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- PROMOCIONES DESTACADAS -->
<section id="promociones" class="promociones-section" aria-labelledby="promociones-title">
    <div class="container">
        <div class="section-header">
            <span class="section-badge" role="status">🔥 Lo más popular</span>
            <h2 id="promociones-title" class="section-title">Promociones Destacadas</h2>
            <p class="section-subtitle">Las mejores ofertas seleccionadas especialmente para ti</p>
        </div>

        <div class="row g-4" role="list" aria-label="Lista de promociones destacadas">
            <?php
            // Limitar a solo 3 promociones
            $promociones_limitadas = array_slice($promociones_destacadas, 0, 3);
            ?>

            <?php if (!empty($promociones_limitadas)): ?>
                <?php foreach ($promociones_limitadas as $index => $promo):
                    $categoria = $promo['categoriaCliente'];
                    $card_class = match ($categoria) {
                        'Premium' => 'card-premium',
                        'Medium' => 'card-medium',
                        default => 'card-inicial'
                    };
                    $badge_class = match ($categoria) {
                        'Premium' => 'badge-premium',
                        'Medium' => 'badge-medium',
                        default => 'badge-inicial'
                    };
                    ?>
                    <div class="col-lg-4 col-md-6" role="listitem">
                        <div class="promo-card <?= $card_class ?>" data-aos="fade-up"
                            data-aos-delay="<?= ($index + 1) * 100 ?>">

                            <!-- Header solo con categoría arriba a la derecha -->
                            <div class="card-header">
                                <span class="category-badge <?= $badge_class ?>" role="status">
                                    <i class="fas <?= $categoria == 'Premium' ? 'fa-crown' : ($categoria == 'Medium' ? 'fa-gem' : 'fa-star') ?>"
                                        aria-hidden="true"></i>
                                    <?= $categoria ?>
                                </span>
                            </div>

                            <!-- Cuerpo de la promoción -->
                            <div class="card-body">
                                <h3 class="promo-title"><?= htmlspecialchars($promo['textoPromo']) ?></h3>

                                <div class="promo-details">
                                    <div class="detail-item">
                                        <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                                        <span>Hasta <?= date('d/m/Y', strtotime($promo['fechaHastaPromo'])) ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-clock" aria-hidden="true"></i>
                                        <span><?= htmlspecialchars($promo['diasSemana']) ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                                        <span><?= htmlspecialchars($promo['ubicacionLocal']) ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer con acción -->
                            <div class="card-footer">
                                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_type'] == 'cliente'): ?>
                                    <a href="cliente/solicitar_promocion.php?id=<?= $promo['codPromo'] ?>" class="btn-claim"
                                        aria-label="Obtener promoción de <?= htmlspecialchars($promo['nombreLocal']) ?>">
                                        <span>Obtener promoción</span>
                                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                    </a>
                                <?php else: ?>
                                    <a href="login.php" class="btn-claim" aria-label="Iniciar sesión para obtener esta promoción">
                                        <span>Iniciar sesión</span>
                                        <i class="fas fa-sign-in-alt" aria-hidden="true"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Mostrar 3 tarjetas de ejemplo si no hay promociones -->
                <?php for ($i = 0; $i < 3; $i++): ?>
                    <div class="col-lg-4 col-md-6" role="listitem">
                        <div class="promo-card card-premium">
                            <div class="card-header">
                                <span class="category-badge badge-premium" role="status">
                                    <i class="fas fa-crown" aria-hidden="true"></i> Premium
                                </span>
                            </div>

                            <div class="card-body">
                                <h3 class="promo-title">Título de la promoción de ejemplo</h3>
                                <p class="promo-description">Descripción de la promoción disponible por tiempo limitado.</p>

                                <div class="promo-details">
                                    <div class="detail-item">
                                        <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                                        <span>Hasta 31/12/2025</span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-clock" aria-hidden="true"></i>
                                        <span>Lunes a Viernes</span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                                        <span>Planta Baja, Local 15</span>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <a href="login.php" class="btn-claim" aria-label="Iniciar sesión para obtener esta promoción">
                                    <span>Iniciar sesión</span>
                                    <i class="fas fa-sign-in-alt" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endfor; ?>
            <?php endif; ?>
        </div>

        <div class="text-center mt-5">
            <a href="promociones.php" class="btn-view-all" aria-label="Ver todas las promociones disponibles">
                <i class="fas fa-grid-3x3-gap" aria-hidden="true"></i>
                Ver todas las promociones
            </a>
        </div>
    </div>
</section>

<!-- CÓMO FUNCIONA -->
<section id="como-funciona" class="how-it-works" aria-labelledby="como-funciona-title">
    <div class="container">
        <div class="section-header">
            <span class="section-badge" role="status">📱 Súper fácil</span>
            <h2 id="como-funciona-title" class="section-title">¿Cómo funciona?</h2>
            <p class="section-subtitle">En solo 3 pasos simples comenzarás a ahorrar</p>
        </div>

        <div class="row align-items-center">
            <div class="col-lg-6">
                <div class="steps-container" role="list" aria-label="Pasos para usar la plataforma">
                    <div class="step" data-aos="fade-right" data-aos-delay="100" role="listitem">
                        <div class="step-number" aria-hidden="true">1</div>
                        <div class="step-content">
                            <div class="step-icon">
                                <i class="fas fa-user-plus" aria-hidden="true"></i>
                            </div>
                            <h3>Regístrate gratis</h3>
                            <p>Crea tu cuenta en menos de 2 minutos y accede a promociones exclusivas.</p>
                        </div>
                    </div>

                    <div class="step" data-aos="fade-right" data-aos-delay="200" role="listitem">
                        <div class="step-number" aria-hidden="true">2</div>
                        <div class="step-content">
                            <div class="step-icon">
                                <i class="fas fa-search" aria-hidden="true"></i>
                            </div>
                            <h3>Encuentra tu promoción</h3>
                            <p>Busca entre cientos de ofertas de tus locales favoritos del shopping.</p>
                        </div>
                    </div>

                    <div class="step" data-aos="fade-right" data-aos-delay="300" role="listitem">
                        <div class="step-number" aria-hidden="true">3</div>
                        <div class="step-content">
                            <div class="step-icon">
                                <i class="fas fa-ticket-alt" aria-hidden="true"></i>
                            </div>
                            <h3>Disfruta tu beneficio</h3>
                            <p>Presenta tu código QR en el local y obtén tu descuento al instante.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6" data-aos="fade-left">
                <div class="phone-mockup" aria-label="Demo de la aplicación móvil">
                    <div class="phone-screen">
                        <div class="app-interface" role="presentation">
                            <div class="app-header">
                                <div class="app-title">Bandera</div>
                                <div class="notification-dot" aria-hidden="true"></div>
                            </div>
                            <div class="search-bar" role="search">
                                <i class="fas fa-search" aria-hidden="true"></i>
                                <span>Buscar promociones...</span>
                            </div>
                            <div class="mini-cards" aria-hidden="true">
                                <div class="mini-card active">
                                    <span class="mini-discount">30% OFF</span>
                                    <span class="mini-store">TechWorld</span>
                                </div>
                                <div class="mini-card">
                                    <span class="mini-discount">2x1</span>
                                    <span class="mini-store">Fashion Store</span>
                                </div>
                                <div class="mini-card">
                                    <span class="mini-discount">20% OFF</span>
                                    <span class="mini-store">Food Court</span>
                                </div>
                            </div>
                            <div class="qr-preview" aria-hidden="true">
                                <div class="qr-box"></div>
                                <p>Tu código QR</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA FINAL -->
<section class="cta-section" aria-labelledby="cta-title">
    <div class="container">
        <div class="cta-container" data-aos="zoom-in">
            <div class="cta-emoji" aria-hidden="true">🎉</div>
            <h2 id="cta-title">¡No te pierdas ninguna promoción!</h2>
            <p>Únete a más de 50,000 usuarios que ya están ahorrando con Bandera</p>
            <div class="cta-actions">
                <a href="registro.php" class="btn-white">
                    <i class="fas fa-user-plus" aria-hidden="true"></i>Registrarme gratis
                </a>
                <a href="#" class="btn-outline-white" aria-label="Descargar aplicación móvil">
                    <i class="fas fa-mobile-alt" aria-hidden="true"></i>Descargar app
                </a>
            </div>
        </div>
    </div>
</section>

<script>
    // Auto-scroll novedades con mejoras de accesibilidad
    document.addEventListener('DOMContentLoaded', function () {
        const slider = document.querySelector('.novedades-slider');
        if (slider) {
            // Pausar autoscroll al interactuar
            let isPaused = false;
            let scrollPos = 0;
            const scrollSpeed = 0.3;
            let animationFrame;

            slider.setAttribute('aria-live', 'polite');
            slider.setAttribute('aria-atomic', 'true');

            function pauseScroll() {
                isPaused = true;
                cancelAnimationFrame(animationFrame);
            }

            function resumeScroll() {
                isPaused = false;
                autoScroll();
            }

            slider.addEventListener('mouseenter', pauseScroll);
            slider.addEventListener('focusin', pauseScroll);
            slider.addEventListener('touchstart', pauseScroll);

            slider.addEventListener('mouseleave', resumeScroll);
            slider.addEventListener('focusout', resumeScroll);
            slider.addEventListener('touchend', resumeScroll);

            function autoScroll() {
                if (!isPaused) {
                    if (scrollPos >= slider.scrollHeight - slider.clientHeight) {
                        scrollPos = 0;
                    } else {
                        scrollPos += scrollSpeed;
                    }
                    slider.scrollTop = scrollPos;
                }
                animationFrame = requestAnimationFrame(autoScroll);
            }

            // Iniciar después de 3 segundos
            setTimeout(autoScroll, 3000);
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>