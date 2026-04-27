<?php
/**
 * api/Database.php — Clase de Conexión Reutilizable
 * ============================================================
 * Implementa el patrón Singleton para mantener una sola
 * instancia de la conexión PDO durante toda la petición.
 *
 * Patrón MVC → esta clase es la base de la capa Modelo.
 * Todos los modelos la usan para obtener la conexión.
 *
 * Configuración:
 *   Editar las constantes DB_* con tus credenciales de XAMPP.
 *   Por defecto XAMPP usa:
 *     host: localhost
 *     user: root
 *     pass: (vacío)
 *     db:   northwind
 * ============================================================
 */

// ── Credenciales de conexión ──────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'northwind');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP no tiene contraseña por defecto
define('DB_PORT', '3306');
// ─────────────────────────────────────────────────────────

class Database
{
    /** @var PDO|null Instancia única de la conexión */
    private static ?PDO $instance = null;

    /**
     * Constructor privado: impide crear instancias con `new Database()`.
     * El acceso siempre es a través de Database::getConnection().
     */
    private function __construct() {}

    /**
     * Devuelve la conexión PDO, creándola si todavía no existe.
     *
     * @return PDO
     * @throws RuntimeException Si la conexión falla.
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                DB_HOST, DB_PORT, DB_NAME
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // Lanza excepciones en error
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,          // Resultados como arrays asociativos
                PDO::ATTR_EMULATE_PREPARES   => false,                     // Sentencias preparadas reales
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // En producción nunca exponer el mensaje real al cliente
                throw new RuntimeException('Error de conexión a la base de datos: ' . $e->getMessage());
            }
        }

        return self::$instance;
    }
}
