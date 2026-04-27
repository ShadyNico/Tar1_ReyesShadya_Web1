<?php
/**
 * api/BaseModel.php — Modelo Base (abstracto)
 * ============================================================
 * Define las operaciones CRUD genéricas que heredan todos los
 * modelos concretos (ProductModel, CustomerModel, etc.).
 *
 * Cada modelo hijo solo necesita declarar:
 *   - $table    → nombre de la tabla en MySQL
 *   - $pk       → nombre de la clave primaria
 *   - $fields   → columnas permitidas (evita inyección de columnas)
 *
 * Patrón MVC → esta clase es la "M" (capa de datos).
 * ============================================================
 */

require_once __DIR__ . '/Database.php';

abstract class BaseModel
{
    /** @var PDO Conexión compartida */
    protected PDO $db;

    /** @var string Nombre de la tabla en MySQL */
    protected string $table;

    /** @var string Nombre del campo clave primaria */
    protected string $pk;

    /**
     * Lista blanca de columnas permitidas en INSERT/UPDATE.
     * Evita que el cliente envíe columnas arbitrarias.
     * @var string[]
     */
    protected array $fields = [];

    public function __construct()
    {
        // Obtener la conexión Singleton
        $this->db = Database::getConnection();
    }

    // ──────────────────────────────────────────────────────
    //  READ — Obtener todos los registros
    // ──────────────────────────────────────────────────────

    /**
     * Devuelve todos los registros de la tabla.
     * Admite búsqueda y ordenación dinámicas.
     *
     * @param string $search   Texto de búsqueda (filtra columna por columna)
     * @param string $orderBy  Columna por la que ordenar
     * @param string $dir      'ASC' | 'DESC'
     * @return array
     */
    public function getAll(string $search = '', string $orderBy = '', string $dir = 'ASC'): array
    {
        $sql    = "SELECT * FROM `{$this->table}`";
        $params = [];

        // Búsqueda: genera un WHERE col LIKE ? OR col2 LIKE ? ...
        if ($search !== '') {
            $conditions = [];
            foreach ($this->fields as $col) {
                $conditions[] = "`{$col}` LIKE ?";
                $params[]     = "%{$search}%";
            }
            $sql .= ' WHERE ' . implode(' OR ', $conditions);
        }

        // Ordenación — solo se permite una columna de la lista blanca
        if ($orderBy !== '' && in_array($orderBy, array_merge($this->fields, [$this->pk]), true)) {
            $dir  = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
            $sql .= " ORDER BY `{$orderBy}` {$dir}";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ──────────────────────────────────────────────────────
    //  READ — Obtener un registro por ID
    // ──────────────────────────────────────────────────────

    /**
     * Busca un registro por su clave primaria.
     *
     * @param mixed $id
     * @return array|null  El registro o null si no existe.
     */
    public function getById(mixed $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM `{$this->table}` WHERE `{$this->pk}` = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // ──────────────────────────────────────────────────────
    //  CREATE — Insertar nuevo registro
    // ──────────────────────────────────────────────────────

    /**
     * Inserta un nuevo registro usando solo las columnas de $fields.
     *
     * @param array $data  Datos del formulario (clave => valor).
     * @return string      El ID del registro insertado.
     * @throws InvalidArgumentException Si faltan campos obligatorios.
     */
    public function create(array $data): string
    {
        // Filtrar: solo columnas permitidas que vengan en $data
        $cols   = array_intersect($this->fields, array_keys($data));
        if (empty($cols)) {
            throw new InvalidArgumentException('No se recibieron campos válidos.');
        }

        $placeholders = implode(', ', array_fill(0, count($cols), '?'));
        $columnList   = implode(', ', array_map(fn($c) => "`{$c}`", $cols));
        $values       = array_map(fn($c) => $data[$c], $cols);

        $stmt = $this->db->prepare(
            "INSERT INTO `{$this->table}` ({$columnList}) VALUES ({$placeholders})"
        );
        $stmt->execute($values);
        return $this->db->lastInsertId();
    }

    // ──────────────────────────────────────────────────────
    //  UPDATE — Actualizar registro existente
    // ──────────────────────────────────────────────────────

    /**
     * Actualiza los campos enviados de un registro existente.
     *
     * @param mixed $id    Valor de la clave primaria.
     * @param array $data  Campos a actualizar.
     * @return int         Número de filas afectadas.
     */
    public function update(mixed $id, array $data): int
    {
        $cols = array_intersect($this->fields, array_keys($data));
        if (empty($cols)) {
            throw new InvalidArgumentException('No se recibieron campos válidos.');
        }

        $setParts = implode(', ', array_map(fn($c) => "`{$c}` = ?", $cols));
        $values   = array_map(fn($c) => $data[$c], $cols);
        $values[] = $id;   // Parámetro para el WHERE

        $stmt = $this->db->prepare(
            "UPDATE `{$this->table}` SET {$setParts} WHERE `{$this->pk}` = ?"
        );
        $stmt->execute($values);
        return $stmt->rowCount();
    }

    // ──────────────────────────────────────────────────────
    //  DELETE — Eliminar registro
    // ──────────────────────────────────────────────────────

    /**
     * Elimina el registro con la clave primaria indicada.
     *
     * @param mixed $id
     * @return int  Número de filas eliminadas (0 = no existía).
     */
    public function delete(mixed $id): int
    {
        $stmt = $this->db->prepare(
            "DELETE FROM `{$this->table}` WHERE `{$this->pk}` = ?"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }
}
