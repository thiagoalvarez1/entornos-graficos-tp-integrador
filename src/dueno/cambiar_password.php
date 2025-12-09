<?php
// cambiar_password.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

$auth = new Auth();
$auth->checkAccess([USER_OWNER]);

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password_actual = $_POST['password_actual'] ?? '';
    $password_nueva = $_POST['password_nueva'] ?? '';
    $password_confirmar = $_POST['password_confirmar'] ?? '';

    // Validaciones
    $errors = [];

    // Obtener contraseña actual (tabla usuarios)
    $query = "SELECT claveUsuario FROM usuarios WHERE codUsuario = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario || !password_verify($password_actual, $usuario['claveUsuario'])) {
        $errors[] = "La contraseña actual es incorrecta";
    }

    if (strlen($password_nueva) < 6) {
        $errors[] = "La nueva contraseña debe tener al menos 6 caracteres";
    }

    if ($password_nueva !== $password_confirmar) {
        $errors[] = "Las contraseñas nuevas no coinciden";
    }

    if (empty($errors)) {
        try {
            $password_hash = password_hash($password_nueva, PASSWORD_DEFAULT);

            $query_update = "UPDATE usuarios SET 
                                claveUsuario = :claveUsuario
                                WHERE codUsuario = :user_id";

            $stmt_update = $conn->prepare($query_update);
            $stmt_update->bindParam(':claveUsuario', $password_hash);
            $stmt_update->bindParam(':user_id', $user_id);

            if ($stmt_update->execute()) {
                $message = "Contraseña cambiada correctamente";
                $message_type = "success";

                // Limpiar campos
                $_POST = [];
            } else {
                $message = "Error al cambiar la contraseña";
                $message_type = "error";
            }
        } catch (PDOException $e) {
            $message = "Error en la base de datos: " . $e->getMessage();
            $message_type = "error";
        }
    } else {
        $message = implode('<br>', $errors);
        $message_type = "error";
    }
}

$pageTitle = "Cambiar Contraseña";
require_once '../includes/header-panel.php';
?>

<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-1">Cambiar Contraseña</h1>
                    <p class="text-muted mb-0">Actualiza tu contraseña de acceso</p>
                </div>
                <a href="editar_perfil.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Volver al perfil
                </a>
            </div>

            <!-- Mensajes -->
            <?php if ($message): ?>
                <div class="alert alert-<?= $message_type == 'success' ? 'success' : 'danger' ?> alert-dismissible fade show"
                    role="alert">
                    <?= $message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Formulario -->
            <div class="card card-panel">
                <div class="card-body">
                    <form method="POST" id="formPassword">
                        <div class="mb-3">
                            <label for="password_actual" class="form-label">Contraseña Actual *</label>
                            <input type="password" class="form-control" id="password_actual" name="password_actual"
                                required>
                            <div class="invalid-feedback">
                                Por favor ingresa tu contraseña actual
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password_nueva" class="form-label">Nueva Contraseña *</label>
                            <input type="password" class="form-control" id="password_nueva" name="password_nueva"
                                required>
                            <div class="invalid-feedback">
                                La contraseña debe tener al menos 6 caracteres
                            </div>
                            <small class="text-muted">Mínimo 6 caracteres</small>
                        </div>

                        <div class="mb-3">
                            <label for="password_confirmar" class="form-label">Confirmar Nueva Contraseña *</label>
                            <input type="password" class="form-control" id="password_confirmar"
                                name="password_confirmar" required>
                            <div class="invalid-feedback">
                                Las contraseñas no coinciden
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <button type="button" class="btn btn-outline-danger" id="btnCancelar">
                                <i class="fas fa-times me-2"></i>Cancelar
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Cambiar Contraseña
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Información adicional -->
            <div class="alert alert-info mt-3">
                <h6 class="alert-heading"><i class="fas fa-info-circle me-2"></i>Requisitos de contraseña</h6>
                <ul class="mb-0">
                    <li>Mínimo 6 caracteres</li>
                    <li>Se recomienda usar letras, números y símbolos</li>
                    <li>No compartas tu contraseña con nadie</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('formPassword');
        const passwordActual = document.getElementById('password_actual');
        const passwordNueva = document.getElementById('password_nueva');
        const passwordConfirmar = document.getElementById('password_confirmar');

        form.addEventListener('submit', function (e) {
            let valid = true;

            // Validar contraseña actual
            if (passwordActual.value.trim().length === 0) {
                passwordActual.classList.add('is-invalid');
                valid = false;
            } else {
                passwordActual.classList.remove('is-invalid');
            }

            // Validar nueva contraseña
            if (passwordNueva.value.length < 6) {
                passwordNueva.classList.add('is-invalid');
                valid = false;
            } else {
                passwordNueva.classList.remove('is-invalid');
            }

            // Validar confirmación
            if (passwordConfirmar.value !== passwordNueva.value) {
                passwordConfirmar.classList.add('is-invalid');
                valid = false;
            } else {
                passwordConfirmar.classList.remove('is-invalid');
            }

            if (!valid) {
                e.preventDefault();
            }
        });

        // Botón cancelar
        document.getElementById('btnCancelar').addEventListener('click', function () {
            window.location.href = 'editar_perfil.php';
        });

        // Validación en tiempo real
        passwordNueva.addEventListener('input', function () {
            if (this.value.length >= 6) {
                this.classList.remove('is-invalid');
            }

            // Verificar coincidencia
            if (passwordConfirmar.value && this.value !== passwordConfirmar.value) {
                passwordConfirmar.classList.add('is-invalid');
            } else {
                passwordConfirmar.classList.remove('is-invalid');
            }
        });

        passwordConfirmar.addEventListener('input', function () {
            if (this.value === passwordNueva.value) {
                this.classList.remove('is-invalid');
            }
        });
    });
</script>

<?php require_once '../includes/footer-panel.php'; ?>