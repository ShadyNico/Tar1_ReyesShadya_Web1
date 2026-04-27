<?php
/**
 * api/router.php — Enrutador de la API REST
 * ============================================================
 * Punto de entrada único para todas las peticiones AJAX del
 * frontend. Recibe la petición HTTP, la valida, la delega al
 * modelo correcto y devuelve una respuesta JSON.
 *
 * Rutas disponibles:
 *   GET    api/router.php?module=products             → Listar
 *   GET    api/router.php?module=products&id=1        → Obtener uno
 *   POST   api/router.php?module=products             → Crear
 *   PUT    api/router.php?module=products&id=1        → Actualizar
 *   DELETE api/router.php?module=products&id=1        → Eliminar
 *
 *  Parámetros GET opcionales para getAll():
 *    &search=chai        → búsqueda de texto
 *    &orderBy=unit_price → columna de ordenación
 *    &dir=desc           → dirección (asc | desc)
 *
 * Patrón MVC → este archivo es el "Controlador de entrada"
 * (Front Controller), equivalente a un router de Laravel/Express.
 * ============================================================
 */

// ── 1. Cabeceras CORS + JSON ─────────────────────────────
// Permiten que el frontend (servido en el mismo XAMPP) llame
// a la API sin problemas de origen cruzado.
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Pre-flight de CORS: el navegador envía OPTIONS antes de PUT/DELETE
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ── 2. Cargar dependencias ───────────────────────────────
require_once __DIR__ . '/Models.php';

// ── 3. Leer parámetros de la URL ─────────────────────────
$module = strtolower(trim($_GET['module'] ?? ''));
$id     = $_GET['id'] ?? null;
$method = $_SERVER['REQUEST_METHOD'];

// ── 4. Mapeo módulo → clase del modelo ──────────────────
$modelMap = [
    'products'  => ProductModel::class,
    'customers' => CustomerModel::class,
    'employees' => EmployeeModel::class,
    'orders'    => OrderModel::class,
];

if (!isset($modelMap[$module])) {
    respond(400, ['error' => "Módulo '{$module}' no válido."]);
}

// Instanciar el modelo correspondiente
$model = new $modelMap[$module]();

// ── 5. Leer cuerpo JSON para POST y PUT ──────────────────
$body = [];
if (in_array($method, ['POST', 'PUT'], true)) {
    $raw  = file_get_contents('php://input');
    $body = json_decode($raw, true) ?? [];
}

// ── 6. Enrutamiento por método HTTP ──────────────────────
try {
    switch ($method) {

        // ── GET: listar todos o uno por ID ──────────────
        case 'GET':
            if ($id !== null) {
                // Obtener un registro específico
                $row = $model->getById($id);
                $row ? respond(200, $row) : respond(404, ['error' => 'Registro no encontrado.']);
            } else {
                // Listar con búsqueda y ordenación opcionales
                $search  = $_GET['search']  ?? '';
                $orderBy = $_GET['orderBy'] ?? '';
                $dir     = $_GET['dir']     ?? 'ASC';
                respond(200, $model->getAll($search, $orderBy, $dir));
            }
            break;

        // ── POST: crear nuevo registro ──────────────────
        case 'POST':
            $newId = $model->create($body);
            respond(201, ['message' => 'Registro creado.', 'id' => $newId]);
            break;

        // ── PUT: actualizar registro existente ──────────
        case 'PUT':
            if ($id === null) respond(400, ['error' => 'Se requiere ?id=']);
            $affected = $model->update($id, $body);
            respond(200, ['message' => 'Registro actualizado.', 'affected' => $affected]);
            break;

        // ── DELETE: eliminar registro ───────────────────
        case 'DELETE':
            if ($id === null) respond(400, ['error' => 'Se requiere ?id=']);
            $affected = $model->delete($id);
            $affected
                ? respond(200, ['message' => 'Registro eliminado.'])
                : respond(404, ['error' => 'Registro no encontrado.']);
            break;

        default:
            respond(405, ['error' => 'Método no permitido.']);
    }

} catch (InvalidArgumentException $e) {
    // Error de validación (datos incorrectos del cliente)
    respond(422, ['error' => $e->getMessage()]);

} catch (RuntimeException $e) {
    // Error de base de datos u otro error del servidor
    respond(500, ['error' => $e->getMessage()]);
}

// ── Función auxiliar: enviar respuesta JSON ──────────────

/**
 * Serializa $data a JSON, establece el código HTTP y termina.
 *
 * @param int   $code  Código HTTP (200, 201, 400, 404…)
 * @param mixed $data  Datos a serializar
 */
function respond(int $code, mixed $data): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
