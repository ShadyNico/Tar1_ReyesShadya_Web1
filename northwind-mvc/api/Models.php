<?php
/**
 * api/Models.php — Modelos Concretos de Northwind
 * ============================================================
 * Cada clase hereda de BaseModel y declara su tabla, PK y
 * la lista blanca de columnas permitidas para INSERT/UPDATE.
 *
 * NOTA sobre $fields:
 *   - NO incluir la PK auto_increment (product_id, employee_id,
 *     order_id). BaseModel.create() no la necesita.
 *   - CustomerModel SÍ incluye customer_id porque es PK manual
 *     (varchar, la asigna el usuario).
 * ============================================================
 */

require_once __DIR__ . '/BaseModel.php';


/* ──────────────────────────────────────────────────────────
   ProductModel — tabla: products
────────────────────────────────────────────────────────── */
class ProductModel extends BaseModel
{
    protected string $table = 'products';
    protected string $pk    = 'product_id';

    // product_id NO está aquí: es auto_increment, BaseModel lo excluye
    protected array $fields = [
        'product_name',
        'supplier_id',
        'category_id',
        'unit_price',
        'units_in_stock',
        'units_on_order',
        'reorder_level',
        'discontinued',
    ];

    public function create(array $data): string
    {
        if (empty(trim($data['product_name'] ?? ''))) {
            throw new InvalidArgumentException('El nombre del producto es obligatorio.');
        }
        return parent::create($data);
    }
}


/* ──────────────────────────────────────────────────────────
   CustomerModel — tabla: customers
   La PK (customer_id) es varchar(5) asignada por el usuario,
   por eso sí está en $fields y se maneja manualmente en create().
────────────────────────────────────────────────────────── */
class CustomerModel extends BaseModel
{
    protected string $table = 'customers';
    protected string $pk    = 'customer_id';

    protected array $fields = [
        'customer_id',
        'company_name',
        'contact_name',
        'contact_title',
        'city',
        'country',
        'phone',
    ];

    public function create(array $data): string
    {
        $id = strtoupper(trim($data['customer_id'] ?? ''));
        if (!preg_match('/^[A-Z0-9]{2,5}$/', $id)) {
            throw new InvalidArgumentException('El ID debe tener entre 2 y 5 letras/números mayúsculas.');
        }
        if (empty(trim($data['company_name'] ?? ''))) {
            throw new InvalidArgumentException('El nombre de la empresa es obligatorio.');
        }
        $data['customer_id'] = $id;

        // FIX: array_values() para reindexar tras array_intersect
        $cols   = array_values(array_intersect($this->fields, array_keys($data)));
        $ph     = implode(', ', array_fill(0, count($cols), '?'));
        $colStr = implode(', ', array_map(fn($c) => "`{$c}`", $cols));
        $vals   = array_map(fn($c) => ($data[$c] === '' ? null : $data[$c]), $cols);

        $stmt = $this->db->prepare(
            "INSERT INTO `{$this->table}` ({$colStr}) VALUES ({$ph})"
        );
        $stmt->execute($vals);
        return $id;
    }

    public function update(mixed $id, array $data): int
    {
        // customer_id no se puede actualizar (es la PK)
        $allowed  = array_diff($this->fields, ['customer_id']);
        $cols     = array_values(array_intersect($allowed, array_keys($data)));

        if (empty($cols)) {
            throw new InvalidArgumentException('No se recibieron campos válidos para actualizar.');
        }

        $setParts = implode(', ', array_map(fn($c) => "`{$c}` = ?", $cols));
        $values   = array_map(fn($c) => ($data[$c] === '' ? null : $data[$c]), $cols);
        $values[] = strtoupper($id);

        $stmt = $this->db->prepare(
            "UPDATE `{$this->table}` SET {$setParts} WHERE `{$this->pk}` = ?"
        );
        $stmt->execute($values);
        return $stmt->rowCount();
    }
}


/* ──────────────────────────────────────────────────────────
   EmployeeModel — tabla: employees
────────────────────────────────────────────────────────── */
class EmployeeModel extends BaseModel
{
    protected string $table = 'employees';
    protected string $pk    = 'employee_id';

    // employee_id NO está: es auto_increment
    protected array $fields = [
        'last_name',
        'first_name',
        'title',
        'city',
        'country',
        'hire_date',
        'reports_to',
    ];

    public function create(array $data): string
    {
        if (empty(trim($data['last_name'] ?? '')) || empty(trim($data['first_name'] ?? ''))) {
            throw new InvalidArgumentException('Nombre y apellido son obligatorios.');
        }
        // reports_to vacío → NULL para no violar FK de tipo INT
        if (isset($data['reports_to']) && $data['reports_to'] === '') {
            $data['reports_to'] = null;
        }
        return parent::create($data);
    }
}


/* ──────────────────────────────────────────────────────────
   OrderModel — tabla: orders
────────────────────────────────────────────────────────── */
class OrderModel extends BaseModel
{
    protected string $table = 'orders';
    protected string $pk    = 'order_id';

    // order_id NO está: es auto_increment
    protected array $fields = [
        'customer_id',
        'employee_id',
        'order_date',
        'required_date',
        'shipped_date',
        'ship_via',
        'freight',
        'ship_country',
    ];

    public function create(array $data): string
    {
        if (empty(trim($data['customer_id'] ?? ''))) {
            throw new InvalidArgumentException('El ID de cliente es obligatorio.');
        }
        // Fechas y núméricos vacíos → NULL
        foreach (['required_date', 'shipped_date', 'employee_id', 'ship_via', 'freight'] as $f) {
            if (isset($data[$f]) && $data[$f] === '') {
                $data[$f] = null;
            }
        }
        return parent::create($data);
    }
}
