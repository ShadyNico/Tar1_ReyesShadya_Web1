/**
 * js/views/TableView.js — Vista de Tabla
 * ============================================================
 * Responsabilidad: generar y actualizar el HTML de la tabla
 * de datos, la barra de herramientas y el estado de carga.
 *
 * Reglas MVC:
 *   ✔ Solo genera HTML y escucha eventos de la UI.
 *   ✖ No llama a la API directamente.
 *   ✖ No modifica datos.
 *
 * El Controller le pasa los datos ya listos y los callbacks.
 * ============================================================
 */

const TableView = {

  /**
   * Renderiza el módulo completo en #appMain.
   *
   * @param {Object} opts
   * @param {string}   opts.title       Nombre del módulo
   * @param {Array}    opts.columns     Definición de columnas (del Schema)
   * @param {Array}    opts.data        Registros ya cargados
   * @param {boolean}  opts.loading     Si true → muestra spinner en tbody
   * @param {string}   opts.sortKey     Columna activa de ordenación
   * @param {string}   opts.sortDir     'ASC' | 'DESC'
   * @param {string}   opts.searchVal   Valor actual del buscador
   * @param {Function} opts.onSearch    Callback al escribir en el buscador
   * @param {Function} opts.onSort      Callback al hacer clic en cabecera
   * @param {Function} opts.onNew       Callback botón "Nuevo"
   * @param {Function} opts.onEdit      Callback botón "Editar" de cada fila
   * @param {Function} opts.onDelete    Callback botón "Eliminar" de cada fila
   */
  render(opts) {
    const container = document.getElementById('appMain');
    container.innerHTML = '';

    /* ── Tarjeta contenedora ──────────────────────────── */
    const card = document.createElement('div');
    card.className = 'module-card';

    card.appendChild(this._buildToolbar(opts));
    card.appendChild(this._buildTable(opts));

    container.appendChild(card);
  },

  /* ────────────────────────────────────────────────────
     Sólo actualiza el tbody sin re-renderizar todo.
     Se usa después de una operación CRUD exitosa.
  ──────────────────────────────────────────────────── */
  updateBody(opts) {
    const tbody = document.querySelector('.data-table tbody');
    if (!tbody) return;
    tbody.innerHTML = '';
    this._fillTbody(tbody, opts);

    // Actualizar contador
    const counter = document.querySelector('.record-count');
    if (counter) counter.textContent = `${opts.data.length} registro(s)`;
  },

  /* ────────────────────────────────────────────────────
     PRIVADOS — construcción de fragmentos HTML
  ──────────────────────────────────────────────────── */

  /** Construye la barra superior (toolbar). */
  _buildToolbar(opts) {
    const toolbar = document.createElement('div');
    toolbar.className = 'module-toolbar';

    // Título
    const title = document.createElement('h2');
    title.className = 'module-title';
    title.textContent = opts.title;

    // Contador de registros
    const count = document.createElement('span');
    count.className = 'record-count';
    count.textContent = opts.loading ? '…' : `${opts.data.length} registro(s)`;

    // Buscador — dispara búsqueda en la API (debounce en Controller)
    const searchInput = document.createElement('input');
    searchInput.type = 'search';
    searchInput.placeholder = '🔍 Buscar…';
    searchInput.value = opts.searchVal || '';
    searchInput.className = 'search-input';
    searchInput.addEventListener('input', e => opts.onSearch(e.target.value));

    // Botón nuevo registro
    const newBtn = document.createElement('button');
    newBtn.className = 'btn btn-primary';
    newBtn.innerHTML = '＋ Nuevo';
    newBtn.addEventListener('click', opts.onNew);

    toolbar.append(title, count, searchInput, newBtn);
    return toolbar;
  },

  /** Construye el wrapper + table completa. */
  _buildTable(opts) {
    const wrapper = document.createElement('div');
    wrapper.className = 'table-wrapper';

    const table = document.createElement('table');
    table.className = 'data-table';

    // ── Thead ────────────────────────────────────────
    const thead = document.createElement('thead');
    const headerRow = document.createElement('tr');

    opts.columns.forEach(col => {
      const th = document.createElement('th');
      const isActive = opts.sortKey === col.key;

      let icon = '';
      if (col.sortable) {
        icon = `<span class="sort-icon">${isActive
          ? (opts.sortDir === 'ASC' ? '▲' : '▼')
          : '⇅'}</span>`;
        if (isActive) th.classList.add('sorted');
        th.addEventListener('click', () => opts.onSort(col.key));
      }
      th.innerHTML = col.label + icon;
      headerRow.appendChild(th);
    });

    // Columna acciones (no sortable)
    const thAct = document.createElement('th');
    thAct.textContent = 'Acciones';
    headerRow.appendChild(thAct);
    thead.appendChild(headerRow);

    // ── Tbody ─────────────────────────────────────────
    const tbody = document.createElement('tbody');
    this._fillTbody(tbody, opts);

    table.append(thead, tbody);
    wrapper.appendChild(table);
    return wrapper;
  },

  /** Rellena el tbody con filas de datos o estado especial. */
  _fillTbody(tbody, opts) {
    const colSpan = opts.columns.length + 1;

    if (opts.loading) {
      // Fila de carga
      const tr = document.createElement('tr');
      const td = document.createElement('td');
      td.colSpan = colSpan;
      td.className = 'td-loading';
      td.innerHTML = '<div class="spinner" style="margin:0 auto;width:28px;height:28px"></div>';
      tr.appendChild(td);
      tbody.appendChild(tr);
      return;
    }

    if (!opts.data || opts.data.length === 0) {
      // Estado vacío
      const tr = document.createElement('tr');
      const td = document.createElement('td');
      td.colSpan = colSpan;
      td.innerHTML = `
        <div class="empty-state">
          <span class="empty-icon">📭</span>
          <p>No se encontraron registros.</p>
        </div>`;
      tr.appendChild(td);
      tbody.appendChild(tr);
      return;
    }

    // Filas normales
    opts.data.forEach(row => {
      const tr = document.createElement('tr');

      opts.columns.forEach(col => {
        const td = document.createElement('td');
        const val = row[col.key];
        td.innerHTML = col.format ? col.format(val) : (val ?? '—');
        tr.appendChild(td);
      });

      // Celda de acciones
      const tdAct = document.createElement('td');
      tdAct.className = 'td-actions';

      const editBtn = document.createElement('button');
      editBtn.className = 'btn btn-secondary btn-icon';
      editBtn.textContent = '✏️ Editar';
      editBtn.addEventListener('click', () => opts.onEdit(row));

      const delBtn = document.createElement('button');
      delBtn.className = 'btn btn-danger btn-icon';
      delBtn.textContent = '🗑️ Borrar';
      delBtn.addEventListener('click', () => opts.onDelete(row));

      tdAct.append(editBtn, delBtn);
      tr.appendChild(tdAct);
      tbody.appendChild(tr);
    });
  },
};
