/**
 * home.js — Página principal: obtiene los perfiles desde GET /api/perfiles
 * y dibuja una tarjeta por integrante.
 */
async function cargarEquipo() {
  const contenedor = document.getElementById('equipo');

  try {
    const { data: perfiles } = await api('/perfiles');

    contenedor.innerHTML = perfiles.map((p) => `
      <article class="card member">
        ${avatar(p)}
        <h3>${esc(p.nombre_completo)}</h3>
        <div class="member__title">${esc(p.titulo)}</div>
        <p class="member__summary">${esc(p.resumen)}</p>
        <a class="btn btn--primary" href="perfil.html?id=${p.id}">Ver currículum</a>
      </article>`).join('') || '<p class="empty">Aún no hay perfiles registrados.</p>';
  } catch (e) {
    contenedor.innerHTML = `<div class="alert alert--error">No se pudo cargar el equipo: ${esc(e.message)}</div>`;
  }
}

cargarEquipo();
