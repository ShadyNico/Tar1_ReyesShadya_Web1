/**
 * js/views/FormView.js — Vista de Formulario
 * ============================================================
 * Abre el modal global y construye el formulario dinámicamente
 * a partir de la definición de campos del Schema.
 *
 * Reglas MVC:
 *   ✔ Solo construye HTML y escucha eventos del formulario.
 *   ✖ No llama a la API.
 *   ✖ No valida lógica de negocio (eso es del Controller/Model).
 * ============================================================
 */

const FormView = {

  /**
   * Abre el modal con el formulario correspondiente al módulo.
   *
   * @param {Object} opts
   * @param {string}   opts.title    Título del modal
   * @param {Array}    opts.fields   Campos del Schema del módulo
   * @param {Object}   opts.data     Datos actuales (edición) o {} (nuevo)
   * @param {boolean}  opts.isEdit   true = edición, false = creación
   * @param {Function} opts.onSave   Callback con el objeto de datos del form
   */
  open(opts) {
    document.getElementById('modalTitle').textContent = opts.title;
    document.getElementById('modalBody').innerHTML = '';

    const form = this._buildForm(opts);
    document.getElementById('modalBody').appendChild(form);
    document.getElementById('modalOverlay').classList.add('open');

    // Enfocar el primer campo editable
    const first = form.querySelector('input:not([readonly])');
    if (first) setTimeout(() => first.focus(), 80);
  },

  /** Cierra el modal y limpia su contenido. */
  close() {
    document.getElementById('modalOverlay').classList.remove('open');
    document.getElementById('modalBody').innerHTML = '';
  },

  /* ────────────────────────────────────────────────────
     PRIVADOS
  ──────────────────────────────────────────────────── */

  /**
   * Construye el div.crud-form con todos los campos y
   * los botones de acción.
   */
  _buildForm(opts) {
    const form = document.createElement('div');
    form.className = 'crud-form';

    // Agrupar campos en filas de 2 columnas si hay más de 4
    const useGrid = opts.fields.length > 4;
    let   row     = null;
    let   rowIdx  = 0;

    opts.fields.forEach((field, i) => {
      // En edición el primer campo (PK) siempre es readonly
      const isReadonly = field.readonly || (i === 0 && opts.isEdit);

      const group = this._buildField(field, opts.data, isReadonly);

      if (useGrid) {
        if (rowIdx % 2 === 0) {
          row = document.createElement('div');
          row.className = 'form-row';
          form.appendChild(row);
        }
        row.appendChild(group);
        rowIdx++;
      } else {
        form.appendChild(group);
      }
    });

    // Botones
    form.appendChild(this._buildActions(opts));
    return form;
  },

  /** Construye un grupo label + input para un campo. */
  _buildField(field, data, isReadonly) {
    const group = document.createElement('div');
    group.className = 'form-group';

    // Label
    const label = document.createElement('label');
    label.className = 'form-label';
    label.htmlFor = `f_${field.name}`;
    label.innerHTML = field.label +
      (field.required ? '<span class="required">*</span>' : '');

    // Input
    const input = document.createElement('input');
    input.type      = field.type || 'text';
    input.id        = `f_${field.name}`;
    input.name      = field.name;
    input.className = 'form-control';
    input.placeholder = field.label;

    if (field.required)   input.required  = true;
    if (field.maxlength)  input.maxLength  = field.maxlength;
    if (field.step)       input.step       = field.step;
    if (field.min != null) input.min       = field.min;
    if (field.max != null) input.max       = field.max;
    if (isReadonly)       input.readOnly   = true;

    // Pre-llenar con datos existentes
    if (data && data[field.name] != null && data[field.name] !== '') {
      input.value = data[field.name];
    }

    group.append(label, input);
    return group;
  },

  /** Construye los botones Cancelar / Guardar. */
  _buildActions(opts) {
    const actions = document.createElement('div');
    actions.className = 'form-actions';

    const cancelBtn = document.createElement('button');
    cancelBtn.className = 'btn btn-ghost';
    cancelBtn.textContent = 'Cancelar';
    cancelBtn.addEventListener('click', () => this.close());

    const saveBtn = document.createElement('button');
    saveBtn.className = 'btn btn-primary';
    saveBtn.id = 'formSaveBtn';
    saveBtn.textContent = opts.isEdit ? '💾 Actualizar' : '💾 Guardar';

    saveBtn.addEventListener('click', () => {
      // Recoger todos los valores en un objeto plano
      const result = {};
      opts.fields.forEach(f => {
        const el = document.getElementById(`f_${f.name}`);
        if (el) result[f.name] = el.value.trim();
      });
      opts.onSave(result);
    });

    actions.append(cancelBtn, saveBtn);
    return actions;
  },

  /**
   * Deshabilita/habilita el botón Guardar mientras se procesa
   * la petición (evita doble clic).
   *
   * @param {boolean} loading
   */
  setSaving(loading) {
    const btn = document.getElementById('formSaveBtn');
    if (!btn) return;
    btn.disabled = loading;
    btn.textContent = loading ? '⏳ Guardando…' : btn.dataset.label || '💾 Guardar';
  },
};

/* ── Cerrar al hacer clic en el overlay o en el botón X ── */
document.getElementById('modalOverlay').addEventListener('click', e => {
  if (e.target === e.currentTarget) FormView.close();
});
document.getElementById('modalClose').addEventListener('click', () => FormView.close());
