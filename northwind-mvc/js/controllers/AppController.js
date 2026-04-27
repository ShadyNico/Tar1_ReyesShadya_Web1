/**
 * js/controllers/AppController.js — Controlador Principal
 * ============================================================
 * Orquesta toda la lógica de la aplicación:
 *   1. Lee el Schema (Modelo) para saber qué mostrar.
 *   2. Llama a la API PHP (router.php) para obtener/guardar datos.
 *   3. Pasa los datos a TableView / FormView para renderizar.
 *   4. Maneja eventos de usuario (búsqueda, ordenación, CRUD).
 *   5. Muestra notificaciones (toast) de resultado.
 *
 * Patrón MVC  esta clase es la "C" (Controlador).
 *
 * URL de la API:
 *   Ajusta API_BASE si tu carpeta en XAMPP tiene otro nombre.
 *   Por defecto apunta a: http://localhost/northwind-mvc/api/router.php
 * ============================================================
 */

const AppController = {

  /* ──────────────────────────────────────────────────────
     Configuración de la API
     Cambia 'northwind-mvc' si pusiste la carpeta con otro nombre
     dentro de htdocs de XAMPP.
  ────────────────────────────────────────────────────── */
  API_BASE: 'api/router.php',

  /* ──────────────────────────────────────────────────────
     Estado interno de la UI
  ────────────────────────────────────────────────────── */
  state: {
    module:   'products',   // módulo activo
    data:     [],           // registros en pantalla
    search:   '',           // texto del buscador
    sortKey:  '',           // columna de ordenación activa
    sortDir:  'ASC',        // dirección de orden
  },

  /** Temporizador para el debounce del buscador */
  _searchTimer: null,

  /* ══════════════════════════════════════════════════════
     INICIALIZACIÓN
  ══════════════════════════════════════════════════════ */

  init() {
    this._buildNav();
    this.loadModule('products');
    this._checkConnection();
  },

  /* ──────────────────────────────────────────────────────
     Comprueba la conexión a la BD haciendo un ping ligero.
     Actualiza el indicador en el header.
  ────────────────────────────────────────────────────── */
  async _checkConnection() {
    const statusEl = document.getElementById('dbStatus');
    const labelEl  = statusEl.querySelector('.status-label');
    try {
      const res = await fetch(`${this.API_BASE}?module=products&orderBy=product_id&dir=ASC`);
      if (res.ok) {
        statusEl.classList.add('connected');
        labelEl.textContent = 'MySQL conectado';
      } else throw new Error();
    } catch {
      statusEl.classList.add('error');
      labelEl.textContent = 'Sin conexión';
    }
  },

  /* ══════════════════════════════════════════════════════
     NAVEGACIÓN
  ══════════════════════════════════════════════════════ */

  /** Genera los botones del menú superior. */
  _buildNav() {
    const nav = document.getElementById('mainNav');
    nav.innerHTML = '';
    Object.keys(Schema).forEach(key => {
      const btn = document.createElement('button');
      btn.className = 'nav-btn';
      btn.dataset.module = key;
      btn.textContent = Schema[key].label;
      btn.addEventListener('click', () => this.loadModule(key));
      nav.appendChild(btn);
    });
  },

  /**
   * Carga un módulo: resetea estado y pide datos a la API.
   * @param {string} moduleName - Clave del Schema (ej: 'products')
   */
  loadModule(moduleName) {
    this.state.module  = moduleName;
    this.state.search  = '';
    this.state.sortKey = '';
    this.state.sortDir = 'ASC';
    this.state.data    = [];

    // Marcar botón activo
    document.querySelectorAll('.nav-btn').forEach(b =>
      b.classList.toggle('active', b.dataset.module === moduleName)
    );

    // Renderizar con spinner y luego cargar datos reales
    this._renderTable({ loading: true });
    this._fetchData();
  },

  /* ══════════════════════════════════════════════════════
     CAPA DE ACCESO A DATOS (llama a la API PHP)
  ══════════════════════════════════════════════════════ */

  /**
   * GET — Obtiene todos los registros del módulo activo.
   * Aplica búsqueda y ordenación vía query params.
   */
  async _fetchData() {
    const { module, search, sortKey, sortDir } = this.state;

    // Construir URL con parámetros opcionales
    const params = new URLSearchParams({ module });
    if (search)  params.set('search',  search);
    if (sortKey) params.set('orderBy', sortKey);
    if (sortDir) params.set('dir',     sortDir);

    try {
      const res  = await fetch(`${this.API_BASE}?${params}`);
      const json = await res.json();

      if (!res.ok) throw new Error(json.error || 'Error al cargar datos.');

      this.state.data = json;
      this._renderTable({ loading: false });

    } catch (err) {
      this._toast(err.message, 'err');
      this._renderTable({ loading: false });
    }
  },

  /**
   * POST — Crea un nuevo registro.
   * @param {Object} data  Datos del formulario
   */
  async _createRecord(data) {
    FormView.setSaving(true);
    try {
      const res  = await fetch(`${this.API_BASE}?module=${this.state.module}`, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(data),
      });
      const json = await res.json();
      if (!res.ok) throw new Error(json.error || 'Error al crear registro.');

      this._toast('Registro creado correctamente.', 'ok');
      FormView.close();
      await this._fetchData();   // Recargar tabla desde la BD

    } catch (err) {
      this._toast(err.message, 'err');
    } finally {
      FormView.setSaving(false);
    }
  },

  /**
   * PUT — Actualiza un registro existente.
   * @param {string|number} id   Valor de la clave primaria
   * @param {Object}        data Datos del formulario
   */
  async _updateRecord(id, data) {
    FormView.setSaving(true);
    try {
      const res  = await fetch(`${this.API_BASE}?module=${this.state.module}&id=${id}`, {
        method:  'PUT',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(data),
      });
      const json = await res.json();
      if (!res.ok) throw new Error(json.error || 'Error al actualizar registro.');

      this._toast('Registro actualizado correctamente.', 'ok');
      FormView.close();
      await this._fetchData();   // Recargar desde la BD

    } catch (err) {
      this._toast(err.message, 'err');
    } finally {
      FormView.setSaving(false);
    }
  },

  /**
   * DELETE — Elimina un registro.
   * @param {string|number} id   Valor de la clave primaria
   * @param {string}        name Nombre descriptivo para el confirm
   */
  async _deleteRecord(id, name) {
    if (!confirm(`¿Eliminar "${name}"?\nEsta acción no se puede deshacer.`)) return;

    try {
      const res  = await fetch(`${this.API_BASE}?module=${this.state.module}&id=${id}`, {
        method: 'DELETE',
      });
      const json = await res.json();
      if (!res.ok) throw new Error(json.error || 'Error al eliminar registro.');

      this._toast('Registro eliminado.', 'ok');
      await this._fetchData();   // Recargar desde la BD

    } catch (err) {
      this._toast(err.message, 'err');
    }
  },

  /* ══════════════════════════════════════════════════════
     RENDERIZADO
  ══════════════════════════════════════════════════════ */

  /**
   * Pasa los datos actuales a TableView para renderizar.
   * @param {Object} opts  { loading: boolean }
   */
  _renderTable(opts = {}) {
    const schema = Schema[this.state.module];

    TableView.render({
      title:    schema.label,
      columns:  schema.columns,
      data:     this.state.data,
      loading:  opts.loading || false,
      sortKey:  this.state.sortKey,
      sortDir:  this.state.sortDir,
      searchVal: this.state.search,

      /* ── Callbacks de UI ──────────────────────────── */

      // Búsqueda con debounce de 350ms (evita una petición por tecla)
      onSearch: query => {
        clearTimeout(this._searchTimer);
        this.state.search = query;
        this._searchTimer = setTimeout(() => this._fetchData(), 350);
      },

      // Clic en cabecera de columna → ordenar
      onSort: key => {
        this.state.sortDir = (this.state.sortKey === key && this.state.sortDir === 'ASC')
          ? 'DESC' : 'ASC';
        this.state.sortKey = key;
        this._fetchData();
      },

      // Botón "Nuevo" → abrir modal vacío
      onNew: () => this._openForm(null),

      // Botón "Editar" → abrir modal con datos
      onEdit: row => this._openForm(row),

      // Botón "Eliminar" → confirmar y borrar
      onDelete: row => {
        const schema = Schema[this.state.module];
        const pk     = row[schema.pk];
        // Nombre descriptivo: segundo campo del registro
        const name   = row[Object.keys(row)[1]] || pk;
        this._deleteRecord(pk, name);
      },
    });
  },

  /* ══════════════════════════════════════════════════════
     FORMULARIO
  ══════════════════════════════════════════════════════ */

  /**
   * Abre el modal de formulario.
   * @param {Object|null} record  Registro a editar, o null para nuevo.
   */
  _openForm(record) {
    const schema = Schema[this.state.module];
    const isEdit = record !== null;
    const modLabel = schema.label.slice(0, -1); // "Productos" → "Producto"

    FormView.open({
      title:  isEdit ? `Editar ${modLabel}` : `Nuevo ${modLabel}`,
      fields: schema.formFields,
      data:   record || {},
      isEdit,

      onSave: formData => {
        if (isEdit) {
          // En edición, enviar todos los campos (el PHP excluye la PK del SET)
          this._updateRecord(record[schema.pk], formData);
        } else {
          // En creación, eliminar la PK del payload (es auto_increment en MySQL,
          // no debe enviarse o el PHP lanzará "campos inválidos" al filtrarla)
          const pk = schema.pk;
          const { [pk]: _removed, ...dataWithoutPk } = formData;
          this._createRecord(dataWithoutPk);
        }
      },
    });
  },

  /* ══════════════════════════════════════════════════════
     NOTIFICACIONES
  ══════════════════════════════════════════════════════ */

  /**
   * Muestra un mensaje toast temporal.
   * @param {string}        message
   * @param {'ok'|'err'}    type
   */
  _toast(message, type = 'ok') {
    const el = document.getElementById('toast');
    el.textContent = message;
    el.className = `toast ${type} show`;
    clearTimeout(this._toastTimer);
    this._toastTimer = setTimeout(() => el.classList.remove('show'), 3200);
  },
};
