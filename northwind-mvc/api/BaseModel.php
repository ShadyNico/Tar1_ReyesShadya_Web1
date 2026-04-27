<?php
/**
 * api/BaseModel.php — Modelo Base (abstracto)
 * ============================================================
 * Define las operaciones CRUD genéricas que heredan todos los
 * modelos concretos (ProductModel, CustomerModel, etc.).
 *
 * CORRECCIONES v2:
 *   - create(): array_values() sobre array_intersect evita el bug
 *     de índices no contiguos que causa valores desordenados.
 *   - update(): mismo fix + excluye la PK del SET.
 *   - Valores vacíos "" se convierten a NULL para no violar
 *     restricciones de tipo en MySQL (ej: campos INT vacíos).
 * ============================================================
 */

require_once __DIR__ . '/Database.php';

abstract class BaseModel
{
    protected PDO    $db;
    protected string $table;
    protected string $pk;

    /**
     * Lista blanca de columnas para INSERT/UPDATE.
     * NO debe incluir la PK (auto_increment).
     * @var string[]
     */
    protected array $fields = [];

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // ──────────────────────────────────────────────────────
    //  READ ALL
    // ──────────────────────────────────────────────────────
    public function getAll(string $search = '', string $orderBy = '', string $dir = 'ASC'): array
    {
        $sql    = "SELECT * FROM `{$this->table}`";
        $params = [];

        if ($search !== '') {
            $conditions = [];
            foreach ($this->fields as $col) {
                $conditions[] = "`{$col}` LIKE ?";
                $params[]     = "%{$search}%";
            }
            $sql .= ' WHERE ' . implode(' OR ', $conditions);
        }

        if ($orderBy !== '' && in_array($orderBy, array_merge($this->fields, [$this->pk]), true)) {
            $dir  = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
            $sql .= " ORDER BY `{$orderBy}` {$dir}";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ──────────────────────────────────────────────────────
    //  READ ONE
    // ──────────────────────────────────────────────────────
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
    //  CREATE
    //  FIX: array_values() reindexar el resultado de
    //  array_intersect para que $cols y $values tengan
    //  índices 0,1,2... coincidentes.
    // ──────────────────────────────────────────────────────
    public function create(array $data): string
    {
        // 1. Filtrar solo columnas de la lista blanca presentes en $data
        //    array_values() es OBLIGATORIO: array_intersect preserva los
        //    índices del primer array, por lo que si hay huecos el
        //    array_map siguiente asigna valores al orden incorrecto.
        $cols = array_values(
            array_intersect($this->fields, array_keys($data))
        );

        if (empty($cols)) {
            throw new InvalidArgumentException('No se recibieron campos válidos para insertar.');
        }

        // 2. Extraer valores en el mismo orden que $cols
        $values = array_map(
            fn($c) => ($data[$c] === '' ? null : $data[$c]),
            $cols
        );

        $placeholders = implode(', ', array_fill(0, count($cols), '?'));
        $columnList   = implode(', ', array_map(fn($c) => "`{$c}`", $cols));

        $stmt = $this->db->prepare(
            "INSERT INTO `{$this->table}` ({$columnList}) VALUES ({$placeholders})"
        );
        $stmt->execute($values);
        return $this->db->lastInsertId();
    }

    // ──────────────────────────────────────────────────────
    //  UPDATE
    //  FIX: mismo fix de array_values() + la PK no debe
    //  aparecer en el SET (viene en $data porque el form la
    //  envía como readonly, pero no queremos actualizarla).
    // ──────────────────────────────────────────────────────
    public function update(mixed $id, array $data): int
    {
        // Excluir la PK de los campos a actualizar
        $allowed = array_diff($this->fields, [$this->pk]);

        // array_values() para reindexar y evitar desorden de valores
        $cols = array_values(
            array_intersect($allowed, array_keys($data))
        );

        if (empty($cols)) {
            throw new InvalidArgumentException('No se recibieron campos válidos para actualizar.');
        }

        $values   = array_map(
            fn($c) => ($data[$c] === '' ? null : $data[$c]),
            $cols
        );
        $values[] = $id;  // Parámetro del WHERE al final

        $setParts = implode(', ', array_map(fn($c) => "`{$c}` = ?", $cols));

        $stmt = $this->db->prepare(
            "UPDATE `{$this->table}` SET {$setParts} WHERE `{$this->pk}` = ?"
        );
        $stmt->execute($values);
        return $stmt->rowCount();
    }

    // ──────────────────────────────────────────────────────
    //  DELETE
    // ──────────────────────────────────────────────────────
    public function delete(mixed $id): int
    {
        $stmt = $this->db->prepare(
            "DELETE FROM `{$this->table}` WHERE `{$this->pk}` = ?"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }
}
