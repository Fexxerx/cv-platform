/**
 * admin.js — Panel de administración del integrante autenticado.
 *
 * Todas las operaciones de escritura envían el JWT (auth: true) y el back-end
 * verifica que el recurso pertenezca al usuario. El front-end solo muestra
 * los datos propios, pero la seguridad real está en el servidor.
 */
if (!Auth.requerirLogin()) throw new Error('Sin sesión');

/* Configuración de cada sección CRUD: endpoint, columnas y campos del formulario. */
const SECCIONES = {
  formaciones: {
    titulo: 'Formación académica', singular: 'formación',
    columnas: [['titulo', 'Título'], ['institucion', 'Institución'], ['fecha_inicio', 'Inicio'], ['fecha_fin', 'Término']],
    campos: [
      { name: 'titulo', label: 'Título / Carrera', required: true, full: true },
      { name: 'institucion', label: 'Institución', required: true, full: true },
      { name: 'fecha_inicio', label: 'Fecha de inicio', type: 'date' },
      { name: 'fecha_fin', label: 'Fecha de término (vacío = en curso)', type: 'date' },
      { name: 'descripcion', label: 'Descripción', type: 'textarea', full: true },
    ],
  },
  cursos: {
    titulo: 'Cursos aprobados', singular: 'curso',
    columnas: [['nombre', 'Curso'], ['institucion', 'Institución'], ['fecha', 'Fecha'], ['horas', 'Horas']],
    campos: [
      { name: 'nombre', label: 'Nombre del curso', required: true, full: true },
      { name: 'institucion', label: 'Institución', full: true },
      { name: 'fecha', label: 'Fecha de aprobación', type: 'date' },
      { name: 'horas', label: 'Horas', type: 'number', min: 1 },
      { name: 'url_certificado', label: 'URL del certificado', type: 'url', full: true },
    ],
  },
  habilidades: {
    titulo: 'Habilidades técnicas', singular: 'habilidad',
    columnas: [['nombre', 'Habilidad'], ['categoria', 'Categoría'], ['nivel', 'Nivel (1-5)']],
    campos: [
      { name: 'nombre', label: 'Habilidad', required: true, full: true },
      { name: 'categoria', label: 'Categoría (ej: Front-End)' },
      { name: 'nivel', label: 'Nivel', type: 'select', required: true, options: [1, 2, 3, 4, 5] },
    ],
  },
  experiencias: {
    titulo: 'Experiencia laboral', singular: 'experiencia',
    columnas: [['cargo', 'Cargo'], ['empresa', 'Empresa'], ['fecha_inicio', 'Inicio'], ['fecha_fin', 'Término']],
    campos: [
      { name: 'cargo', label: 'Cargo', required: true },
      { name: 'empresa', label: 'Empresa', required: true },
      { name: 'fecha_inicio', label: 'Fecha de inicio', type: 'date', required: true },
      { name: 'fecha_fin', label: 'Fecha de término (vacío = actual)', type: 'date' },
      { name: 'descripcion', label: 'Descripción', type: 'textarea', full: true },
    ],
  },
  proyectos: {
    titulo: 'Proyectos desarrollados', singular: 'proyecto',
    columnas: [['nombre', 'Proyecto'], ['tecnologias', 'Tecnologías']],
    campos: [
      { name: 'nombre', label: 'Nombre del proyecto', required: true, full: true },
      { name: 'descripcion', label: 'Descripción', type: 'textarea', full: true },
      { name: 'tecnologias', label: 'Tecnologías (separadas por coma)', full: true },
      { name: 'url_repositorio', label: 'URL del repositorio', type: 'url' },
      { name: 'url_demo', label: 'URL de demo', type: 'url' },
    ],
  },
};

const CAMPOS_PERFIL = [
  { name: 'nombre_completo', label: 'Nombre completo', required: true, full: true },
  { name: 'titulo', label: 'Título profesional' },
  { name: 'ubicacion', label: 'Ubicación' },
  { name: 'resumen', label: 'Descripción breve (tarjeta del inicio, máx. 300)', type: 'textarea', full: true, maxlength: 300 },
  { name: 'descripcion', label: 'Presentación profesional', type: 'textarea', full: true },
  { name: 'email_contacto', label: 'Correo de contacto', type: 'email' },
  { name: 'telefono', label: 'Teléfono' },
  { name: 'linkedin', label: 'URL de LinkedIn', type: 'url' },
  { name: 'github', label: 'URL de GitHub', type: 'url' },
];

let perfil = null;          // perfil del usuario autenticado
let seccionActual = 'perfil';

const panel = document.getElementById('panel');
const modal = document.getElementById('modal');
const modalForm = document.getElementById('modal-form');

/* ---------------- Helpers de formularios ---------------- */

function campoHTML(c, valor) {
  const v = valor ?? '';
  const attrs = `id="f-${c.name}" name="${c.name}" ${c.required ? 'required' : ''} ${c.min ? `min="${c.min}"` : ''} ${c.maxlength ? `maxlength="${c.maxlength}"` : ''}`;
  let input;
  if (c.type === 'textarea') input = `<textarea ${attrs}>${esc(v)}</textarea>`;
  else if (c.type === 'select') input = `<select ${attrs}>${c.options.map((o) => `<option ${String(o) === String(v) ? 'selected' : ''}>${o}</option>`).join('')}</select>`;
  else input = `<input type="${c.type || 'text'}" ${attrs} value="${esc(v)}">`;

  return `<div class="field ${c.full ? 'full' : ''}">
    <label for="f-${c.name}">${esc(c.label)}${c.required ? ' *' : ''}</label>
    ${input}<span class="error" data-error="${c.name}"></span></div>`;
}

/** Lee el formulario; los campos vacíos se envían como null. */
function leerFormulario(form, campos) {
  return Object.fromEntries(campos.map((c) => {
    const v = form.elements[c.name].value.trim();
    return [c.name, v === '' ? null : (c.type === 'number' || c.type === 'select' ? Number(v) : v)];
  }));
}

/** Muestra los errores de validación (422) devueltos por Laravel. */
function mostrarErrores(form, e) {
  form.querySelectorAll('[data-error]').forEach((el) => { el.textContent = ''; });
  Object.entries(e.errors || {}).forEach(([campo, msgs]) => {
    const el = form.querySelector(`[data-error="${campo}"]`);
    if (el) el.textContent = msgs.join(' ');
  });
  toast(e.status === 422 ? 'Revisa los campos marcados.' : e.message, 'error');
}

/* ---------------- Pestañas ---------------- */

function renderTabs() {
  const tabs = [['perfil', 'Mi perfil'], ...Object.entries(SECCIONES).map(([k, s]) => [k, s.titulo])];
  document.getElementById('tabs').innerHTML = tabs.map(([k, t]) =>
    `<button class="tab" role="tab" data-tab="${k}" aria-selected="${k === seccionActual}">${esc(t)}</button>`).join('');
}

document.getElementById('tabs').addEventListener('click', (ev) => {
  const tab = ev.target.closest('[data-tab]');
  if (!tab) return;
  seccionActual = tab.dataset.tab;
  renderTabs();
  mostrarSeccion();
});

function mostrarSeccion() {
  if (seccionActual === 'perfil') renderPerfil();
  else cargarRecurso(seccionActual);
}

/* ---------------- Sección: Mi perfil ---------------- */

function renderPerfil() {
  panel.innerHTML = `
    <div class="panel__head"><h1>Mi perfil</h1>
      <a class="btn btn--ghost btn--sm" href="perfil.html?id=${perfil.id}" target="_blank">Ver currículum público ↗</a></div>
    <div class="photo-row" style="margin-bottom:1.5rem">
      ${avatar(perfil)}
      <form id="form-foto" class="field">
        <label for="foto">Fotografía (JPG, PNG o WEBP, máx. 2 MB)</label>
        <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
        <span class="error" data-error="foto"></span>
      </form>
    </div>
    <form class="form" id="form-perfil" novalidate>
      <div class="form-grid">${CAMPOS_PERFIL.map((c) => campoHTML(c, perfil[c.name])).join('')}</div>
      <div><button class="btn btn--primary" type="submit">Guardar cambios</button></div>
    </form>`;

  const form = document.getElementById('form-perfil');
  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    try {
      const { data } = await api(`/perfiles/${perfil.id}`, { method: 'PUT', auth: true, body: leerFormulario(form, CAMPOS_PERFIL) });
      perfil = { ...perfil, ...data };
      toast('Perfil actualizado.');
      renderPerfil();
    } catch (e) { mostrarErrores(form, e); }
  });

  const formFoto = document.getElementById('form-foto');
  formFoto.foto.addEventListener('change', async () => {
    if (!formFoto.foto.files.length) return;
    const fd = new FormData();
    fd.append('foto', formFoto.foto.files[0]);
    try {
      const { data } = await api(`/perfiles/${perfil.id}/foto`, { method: 'POST', auth: true, body: fd });
      perfil.foto = data.foto;
      toast('Fotografía actualizada.');
      renderPerfil();
    } catch (e) { mostrarErrores(formFoto, e); }
  });
}

/* ---------------- Secciones CRUD genéricas ---------------- */

async function cargarRecurso(clave) {
  const s = SECCIONES[clave];
  panel.innerHTML = '<div class="skeleton"></div>';

  try {
    // Consulta (Read): solo los registros del perfil propio.
    const { data } = await api(`/${clave}?perfil_id=${perfil.id}`);
    if (seccionActual !== clave) return; // el usuario cambió de pestaña

    const filas = data.map((item) => `
      <tr>
        ${s.columnas.map(([k]) => `<td>${esc(k.startsWith('fecha') ? formatearFecha(item[k]) || '—' : item[k] ?? '—')}</td>`).join('')}
        <td class="actions">
          <button class="btn btn--ghost btn--sm" data-editar="${item.id}">Editar</button>
          <button class="btn btn--danger btn--sm" data-eliminar="${item.id}">Eliminar</button>
        </td>
      </tr>`).join('');

    panel.innerHTML = `
      <div class="panel__head"><h1>${esc(s.titulo)}</h1>
        <button class="btn btn--primary btn--sm" id="btn-nuevo">+ Agregar ${esc(s.singular)}</button></div>
      ${data.length
        ? `<div class="table-wrap"><table>
            <thead><tr>${s.columnas.map(([, t]) => `<th>${esc(t)}</th>`).join('')}<th></th></tr></thead>
            <tbody>${filas}</tbody></table></div>`
        : `<p class="empty">Aún no tienes registros. Usa “Agregar ${esc(s.singular)}”.</p>`}`;

    document.getElementById('btn-nuevo').addEventListener('click', () => abrirModal(clave));
    panel.querySelectorAll('[data-editar]').forEach((b) => b.addEventListener('click', () =>
      abrirModal(clave, data.find((d) => d.id === Number(b.dataset.editar)))));
    panel.querySelectorAll('[data-eliminar]').forEach((b) => b.addEventListener('click', () =>
      eliminar(clave, Number(b.dataset.eliminar))));
  } catch (e) {
    panel.innerHTML = `<div class="alert alert--error">${esc(e.message)}</div>`;
  }
}

function abrirModal(clave, item = null) {
  const s = SECCIONES[clave];
  document.getElementById('modal-titulo').textContent = `${item ? 'Editar' : 'Agregar'} ${s.singular}`;
  document.getElementById('modal-campos').innerHTML = s.campos.map((c) => campoHTML(c, item?.[c.name])).join('');

  modalForm.onsubmit = async (ev) => {
    ev.preventDefault();
    const boton = modalForm.querySelector('[type="submit"]');
    boton.disabled = true;
    try {
      const body = leerFormulario(modalForm, s.campos);
      // Create (POST) o Update (PUT) según corresponda.
      const res = item
        ? await api(`/${clave}/${item.id}`, { method: 'PUT', auth: true, body })
        : await api(`/${clave}`, { method: 'POST', auth: true, body });
      modal.close();
      toast(res.message);
      cargarRecurso(clave);
    } catch (e) {
      mostrarErrores(modalForm, e);
    } finally {
      boton.disabled = false;
    }
  };
  modal.showModal();
}

async function eliminar(clave, id) {
  if (!confirm(`¿Eliminar este registro de ${SECCIONES[clave].titulo.toLowerCase()}?`)) return;
  try {
    const res = await api(`/${clave}/${id}`, { method: 'DELETE', auth: true });
    toast(res.message);
    cargarRecurso(clave);
  } catch (e) {
    toast(e.message, 'error');
  }
}

document.getElementById('modal-cancelar').addEventListener('click', () => modal.close());

/* ---------------- Inicio ---------------- */

(async function iniciar() {
  try {
    // GET /api/me valida el token y entrega el perfil del usuario autenticado.
    const { data: user } = await api('/me', { auth: true });
    perfil = user.perfil;
    renderTabs();
    mostrarSeccion();
  } catch (e) {
    panel.innerHTML = `<div class="alert alert--error">${esc(e.message)}</div>`;
  }
}());
