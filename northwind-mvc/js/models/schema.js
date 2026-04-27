/**
 * js/models/schema.js — Esquemas de Módulos (capa Modelo JS)
 * ============================================================
 * Define la metadata de cada entidad Northwind:
 *   - columns:    columnas visibles en la tabla (con formato opcional)
 *   - formFields: campos del formulario modal
 *   - pk:         nombre del campo clave primaria
 *   - label:      nombre para mostrar en la UI
 *
 * NO contiene lógica de negocio ni hace peticiones HTTP.
 * Las llamadas a la API las realiza AppController.
 *
 * Patrón MVC → esta parte de la "M" en el frontend define
 * la estructura de datos que espera cada módulo.
 * ============================================================
 */

const Schema = {

  /* ──────────────────────────────────────────────────────
     PRODUCTOS
  ────────────────────────────────────────────────────── */
  products: {
    label: 'Productos',
    pk:    'product_id',

    columns: [
      { key: 'product_id',    label: 'ID',          sortable: true },
      { key: 'product_name',  label: 'Nombre',       sortable: true },
      { key: 'category_id',   label: 'Categoría',    sortable: true },
      { key: 'supplier_id',   label: 'Proveedor',    sortable: true },
      {
        key: 'unit_price', label: 'Precio', sortable: true,
        format: v => `$${parseFloat(v || 0).toFixed(2)}`
      },
      { key: 'units_in_stock', label: 'Stock',       sortable: true },
      {
        key: 'discontinued', label: 'Descontinuado', sortable: false,
        format: v => Number(v)
          ? '<span class="badge badge-err">Sí</span>'
          : '<span class="badge badge-ok">No</span>'
      },
    ],

    formFields: [
      { name: 'product_id',    label: 'ID',                  type: 'number', readonly: true  },
      { name: 'product_name',  label: 'Nombre del producto', type: 'text',   required: true  },
      { name: 'category_id',   label: 'ID Categoría',        type: 'number' },
      { name: 'supplier_id',   label: 'ID Proveedor',        type: 'number' },
      { name: 'unit_price',    label: 'Precio unitario',     type: 'number', step: '0.01'    },
      { name: 'units_in_stock',label: 'Stock',               type: 'number' },
      { name: 'units_on_order',label: 'En pedido',           type: 'number' },
      { name: 'discontinued',  label: 'Descontinuado (0/1)', type: 'number', min: 0, max: 1  },
    ],
  },

  /* ──────────────────────────────────────────────────────
     CLIENTES
  ────────────────────────────────────────────────────── */
  customers: {
    label: 'Clientes',
    pk:    'customer_id',

    columns: [
      { key: 'customer_id',   label: 'ID',       sortable: true },
      { key: 'company_name',  label: 'Empresa',  sortable: true },
      { key: 'contact_name',  label: 'Contacto', sortable: true },
      { key: 'contact_title', label: 'Cargo',    sortable: false },
      { key: 'city',          label: 'Ciudad',   sortable: true },
      { key: 'country',       label: 'País',     sortable: true },
      { key: 'phone',         label: 'Teléfono', sortable: false },
    ],

    formFields: [
      { name: 'customer_id',   label: 'ID (máx 5 letras)', type: 'text',   required: true, maxlength: 5 },
      { name: 'company_name',  label: 'Empresa',           type: 'text',   required: true  },
      { name: 'contact_name',  label: 'Nombre contacto',   type: 'text'   },
      { name: 'contact_title', label: 'Cargo contacto',    type: 'text'   },
      { name: 'city',          label: 'Ciudad',            type: 'text'   },
      { name: 'country',       label: 'País',              type: 'text'   },
      { name: 'phone',         label: 'Teléfono',          type: 'text'   },
    ],
  },

  /* ──────────────────────────────────────────────────────
     EMPLEADOS
  ────────────────────────────────────────────────────── */
  employees: {
    label: 'Empleados',
    pk:    'employee_id',

    columns: [
      { key: 'employee_id', label: 'ID',         sortable: true },
      { key: 'first_name',  label: 'Nombre',     sortable: true },
      { key: 'last_name',   label: 'Apellido',   sortable: true },
      { key: 'title',       label: 'Cargo',      sortable: true },
      { key: 'city',        label: 'Ciudad',     sortable: true },
      { key: 'country',     label: 'País',       sortable: true },
      { key: 'hire_date',   label: 'Contratado', sortable: true },
    ],

    formFields: [
      { name: 'employee_id', label: 'ID',                     type: 'number', readonly: true },
      { name: 'first_name',  label: 'Nombre',                 type: 'text',   required: true },
      { name: 'last_name',   label: 'Apellido',               type: 'text',   required: true },
      { name: 'title',       label: 'Cargo',                  type: 'text'   },
      { name: 'city',        label: 'Ciudad',                 type: 'text'   },
      { name: 'country',     label: 'País',                   type: 'text'   },
      { name: 'hire_date',   label: 'Fecha contratación',     type: 'date'   },
      { name: 'reports_to',  label: 'Reporta a (ID empleado)',type: 'number' },
    ],
  },

  /* ──────────────────────────────────────────────────────
     PEDIDOS
  ────────────────────────────────────────────────────── */
  orders: {
    label: 'Pedidos',
    pk:    'order_id',

    columns: [
      { key: 'order_id',    label: 'ID Pedido',   sortable: true  },
      { key: 'customer_id', label: 'Cliente',     sortable: true  },
      { key: 'employee_id', label: 'Empleado',    sortable: true  },
      { key: 'order_date',  label: 'Fecha',       sortable: true  },
      { key: 'shipped_date',label: 'Enviado',     sortable: true  },
      {
        key: 'freight', label: 'Flete', sortable: true,
        format: v => `$${parseFloat(v || 0).toFixed(2)}`
      },
      { key: 'ship_country',label: 'País destino',sortable: true  },
    ],

    formFields: [
      { name: 'order_id',     label: 'ID Pedido',       type: 'number', readonly: true },
      { name: 'customer_id',  label: 'ID Cliente',      type: 'text',   required: true },
      { name: 'employee_id',  label: 'ID Empleado',     type: 'number' },
      { name: 'order_date',   label: 'Fecha de pedido', type: 'date'   },
      { name: 'required_date',label: 'Fecha requerida', type: 'date'   },
      { name: 'shipped_date', label: 'Fecha de envío',  type: 'date'   },
      { name: 'ship_via',     label: 'Transportista ID',type: 'number' },
      { name: 'freight',      label: 'Flete ($)',       type: 'number', step: '0.01' },
      { name: 'ship_country', label: 'País destino',    type: 'text'   },
    ],
  },
};
