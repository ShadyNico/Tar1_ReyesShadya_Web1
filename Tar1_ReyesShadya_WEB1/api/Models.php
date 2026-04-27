<?php
/**
 * api/Models.php — Modelos Concretos de Northwind
 * ============================================================
 * Cada clase hereda de BaseModel y declara su tabla, PK y
 * la lista blanca de columnas permitidas para INSERT/UPDATE.
 *
 * Añade validaciones o lógica de negocio específica al
 * sobreescribir create() o update() cuando sea necesario.
 *
 * Patrón MVC → estas clases son la "M" específica de cada
 * entidad del dominio Northwind.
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

    // Columnas que el cliente puede enviar (nunca product_id)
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

    /**
     * Valida que product_name no esté vacío antes de crear.
     */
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
────────────────────────────────────────────────────────── */
class CustomerModel extends BaseModel
{
    protected string $table = 'customers';
    protected string $pk    = 'customer_id';   // PK varchar(5)

    protected array $fields = [
        'customer_id',      // Se incluye en CREATE (es PK manual)
        'company_name',
        'contact_name',
        'contact_title',
        'city',
        'country',
        'phone',
    ];

    /**
     * Para customers el ID lo provee el usuario (no auto_increment).
     * Se valida que sea exactamente 5 caracteres alfanuméricos.
     */
    public function create(array $data): string
    {
        $id = strtoupper(trim($data['customer_id'] ?? ''));
        if (!preg_match('/^[A-Z0-9]{2,5}$/', $id)) {
            throw new InvalidArgumentException('El ID de cliente debe tener entre 2 y 5 letras mayúsculas.');
        }
        if (empty(trim($data['company_name'] ?? ''))) {
            throw new InvalidArgumentException('El nombre de la empresa es obligatorio.');
        }
        $data['customer_id'] = $id;

        // INSERT manual porque customer_id no es auto_increment
        $cols   = array_intersect($this->fields, array_keys($data));
        $ph     = implode(', ', array_fill(0, count($cols), '?'));
        $colStr = implode(', ', array_map(fn($c) => "`{$c}`", $cols));
        $vals   = array_map(fn($c) => $data[$c], $cols);

        $stmt = $this->db->prepare(
            "INSERT INTO `{$this->table}` ({$colStr}) VALUES ({$ph})"
        );
        $stmt->execute($vals);
        return $id;
    }

    /**
     * En UPDATE se excluye customer_id (no se puede cambiar la PK).
     */
    public function update(mixed $id, array $data): int
    {
        $allowed = array_diff($this->fields, ['customer_id']);
        $cols    = array_intersect($allowed, array_keys($data));
        if (empty($cols)) {
            throw new InvalidArgumentException('No se recibieron campos válidos.');
        }
        $setParts = implode(', ', array_map(fn($c) => "`{$c}` = ?", $cols));
        $values   = array_map(fn($c) => $data[$c], $cols);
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
        // reports_to vacío se guarda como NULL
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
        // Fechas vacías → NULL
        foreach (['required_date', 'shipped_date'] as $dateField) {
            if (isset($data[$dateField]) && $data[$dateField] === '') {
                $data[$dateField] = null;
            }
        }
        return parent::create($data);
    }
}
