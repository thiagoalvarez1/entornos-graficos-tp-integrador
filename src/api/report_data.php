<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

header('Content-Type: application/json');

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'no_autenticado']);
    exit;
}

$tipo = $_GET['tipo'] ?? '';
$fecha_desde = $_GET['fecha_desde'] ?? null;
$fecha_hasta = $_GET['fecha_hasta'] ?? null;
$promocion = $_GET['promocion'] ?? null;
$columns = isset($_GET['columnas']) ? (array)$_GET['columnas'] : [];

if (!$tipo) {
    http_response_code(400);
    echo json_encode(['error' => 'tipo_requerido']);
    exit;
}

if ($fecha_desde && $fecha_hasta) {
    $d = DateTime::createFromFormat('Y-m-d', $fecha_desde);
    $h = DateTime::createFromFormat('Y-m-d', $fecha_hasta);
    if (!$d || !$h || $d > $h) {
        http_response_code(400);
        echo json_encode(['error' => 'rango_invalido']);
        exit;
    }
}

$db = new Database();
$conn = $db->getConnection();

$user = $auth->getCurrentUser();
$isAdmin = $auth->isAdmin();
$isOwner = $auth->isOwner();

$result = [
    'tipo' => $tipo,
    'filters' => [
        'fecha_desde' => $fecha_desde,
        'fecha_hasta' => $fecha_hasta,
        'promocion' => $promocion,
        'columnas' => $columns
    ],
    'site' => SITE_NAME,
    'generated_at' => date('Y-m-d H:i:s'),
    'rows' => []
];

try {
    switch ($tipo) {
        case 'promociones':
            $sql = "SELECT p.codPromo, p.textoPromo, p.categoriaCliente, p.estadoPromo, p.fechaDesdePromo, p.fechaHastaPromo, l.nombreLocal
                    FROM promociones p
                    JOIN locales l ON p.codLocal = l.codLocal
                    WHERE 1=1";
            $params = [];
            if ($fecha_desde) {
                $sql .= " AND p.fechaDesdePromo >= :desde";
                $params[':desde'] = $fecha_desde;
            }
            if ($fecha_hasta) {
                $sql .= " AND p.fechaHastaPromo <= :hasta";
                $params[':hasta'] = $fecha_hasta;
            }
            if ($isOwner) {
                $sql .= " AND l.codUsuario = :owner";
                $params[':owner'] = $user['id'];
            }
            $sql .= " ORDER BY p.fechaCreacion DESC";
            $stmt = $conn->prepare($sql);
            foreach ($params as $k => $v) $stmt->bindValue($k, $v);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $result['rows'][] = [
                    'Promoción' => $r['textoPromo'],
                    'Local' => $r['nombreLocal'],
                    'Categoría' => $r['categoriaCliente'],
                    'Estado' => $r['estadoPromo'],
                    'Desde' => $r['fechaDesdePromo'],
                    'Hasta' => $r['fechaHastaPromo']
                ];
            }
            break;
        case 'usuarios':
            if (!$isAdmin) {
                http_response_code(403);
                echo json_encode(['error' => 'no_permitido']);
                exit;
            }
            $sql = "SELECT codUsuario, nombreUsuario, tipoUsuario, estado, categoriaCliente, fechaRegistro
                    FROM usuarios
                    WHERE 1=1";
            $params = [];
            if ($fecha_desde) {
                $sql .= " AND fechaRegistro >= :desde";
                $params[':desde'] = $fecha_desde;
            }
            if ($fecha_hasta) {
                $sql .= " AND fechaRegistro <= :hasta";
                $params[':hasta'] = $fecha_hasta;
            }
            $sql .= " ORDER BY fechaRegistro DESC";
            $stmt = $conn->prepare($sql);
            foreach ($params as $k => $v) $stmt->bindValue($k, $v);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $result['rows'][] = [
                    'Usuario' => $r['nombreUsuario'],
                    'Tipo' => $r['tipoUsuario'],
                    'Estado' => $r['estado'],
                    'Categoría' => $r['categoriaCliente'],
                    'Registro' => $r['fechaRegistro']
                ];
            }
            break;
        case 'locales':
            if (!$isAdmin) {
                http_response_code(403);
                echo json_encode(['error' => 'no_permitido']);
                exit;
            }
            $sql = "SELECT l.nombreLocal, l.estado, u.nombreUsuario AS dueno
                    FROM locales l
                    JOIN usuarios u ON l.codUsuario = u.codUsuario
                    WHERE 1=1";
            $params = [];
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $result['rows'][] = [
                    'Local' => $r['nombreLocal'],
                    'Dueño' => $r['dueno'],
                    'Estado' => $r['estado']
                ];
            }
            break;
        case 'usos':
            $sql = "SELECT up.codUso, up.fechaUsoPromo, p.textoPromo, l.nombreLocal, u.nombreUsuario AS cliente
                    FROM uso_promociones up
                    JOIN promociones p ON up.codPromo = p.codPromo
                    JOIN locales l ON p.codLocal = l.codLocal
                    JOIN usuarios u ON up.codUsuario = u.codUsuario
                    WHERE 1=1";
            $params = [];
            if ($fecha_desde) {
                $sql .= " AND DATE(up.fechaUsoPromo) >= :desde";
                $params[':desde'] = $fecha_desde;
            }
            if ($fecha_hasta) {
                $sql .= " AND DATE(up.fechaUsoPromo) <= :hasta";
                $params[':hasta'] = $fecha_hasta;
            }
            if ($isOwner) {
                $sql .= " AND l.codUsuario = :owner";
                $params[':owner'] = $user['id'];
            }
            $sql .= " ORDER BY up.fechaUsoPromo DESC";
            $stmt = $conn->prepare($sql);
            foreach ($params as $k => $v) $stmt->bindValue($k, $v);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $result['rows'][] = [
                    'Fecha' => $r['fechaUsoPromo'],
                    'Promoción' => $r['textoPromo'],
                    'Local' => $r['nombreLocal'],
                    'Cliente' => $r['cliente']
                ];
            }
            break;
        case 'estadisticas':
            $q = "SELECT 
                COUNT(DISTINCT CASE WHEN u.tipoUsuario = 'cliente' THEN u.codUsuario END) as total_clientes,
                COUNT(DISTINCT CASE WHEN u.tipoUsuario = 'dueño de local' THEN u.codUsuario END) as total_duenos,
                COUNT(DISTINCT CASE WHEN p.estadoPromo = 'aprobada' AND p.fechaHastaPromo >= CURDATE() THEN p.codPromo END) as promociones_activas,
                COUNT(DISTINCT CASE WHEN DATE(up.fechaUsoPromo) = CURDATE() THEN up.codUso END) as usos_hoy
                FROM usuarios u
                LEFT JOIN promociones p ON 1=1
                LEFT JOIN uso_promociones up ON 1=1";
            $stmt = $conn->prepare($q);
            $stmt->execute();
            $s = $stmt->fetch(PDO::FETCH_ASSOC);
            $result['rows'][] = ['Métrica' => 'Total Clientes', 'Valor' => (int)($s['total_clientes'] ?? 0)];
            $result['rows'][] = ['Métrica' => 'Dueños de Local', 'Valor' => (int)($s['total_duenos'] ?? 0)];
            $result['rows'][] = ['Métrica' => 'Promociones Activas', 'Valor' => (int)($s['promociones_activas'] ?? 0)];
            $result['rows'][] = ['Métrica' => 'Usos Hoy', 'Valor' => (int)($s['usos_hoy'] ?? 0)];
            break;
        default:
            http_response_code(400);
            echo json_encode(['error' => 'tipo_invalido']);
            exit;
    }
    echo json_encode($result);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'servidor', 'detalle' => $e->getMessage()]);
}
