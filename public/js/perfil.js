/**
 * perfil.js — Currículum individual. Lee el id desde la URL (?id=1)
 * y consulta GET /api/perfiles/{id}, que devuelve el perfil con todas sus relaciones.
 */
const lista = (items, render, vacio = 'Sin registros.') =>
  items.length ? `<ul class="timeline">${items.map(render).join('')}</ul>` : `<p class="empty">${vacio}</p>`;

const bloque = (titulo, contenido) => `<section class="card cv-block"><h2>${titulo}</h2>${contenido}</section>`;

function enlace(url, texto) {
  const href = urlSegura(url);
  return href ? `<a href="${href}" target="_blank" rel="noopener">${texto}</a>` : '';
}

function renderPerfil(p) {
  const contacto = [
    p.ubicacion && `📍 ${esc(p.ubicacion)}`,
    p.email_contacto && `✉️ <a href="mailto:${esc(p.email_contacto)}">${esc(p.email_contacto)}</a>`,
    p.telefono && `📞 ${esc(p.telefono)}`,
    enlace(p.linkedin, 'LinkedIn'),
    enlace(p.github, 'GitHub'),
  ].filter(Boolean).map((c) => `<span>${c}</span>`).join('');

  const experiencias = lista(p.experiencias, (e) => `
    <li><h3>${esc(e.cargo)} · ${esc(e.empresa)}</h3>
      <div class="meta">${rangoFechas(e.fecha_inicio, e.fecha_fin)}</div>
      ${e.descripcion ? `<p>${esc(e.descripcion)}</p>` : ''}</li>`, 'Sin experiencia laboral registrada.');

  const proyectos = lista(p.proyectos, (pr) => `
    <li><h3>${esc(pr.nombre)}</h3>
      ${pr.descripcion ? `<p>${esc(pr.descripcion)}</p>` : ''}
      ${pr.tecnologias ? `<div class="tags">${pr.tecnologias.split(',').map((t) => `<span class="tag">${esc(t.trim())}</span>`).join('')}</div>` : ''}
      <div class="meta">${[enlace(pr.url_repositorio, 'Repositorio'), enlace(pr.url_demo, 'Demo')].filter(Boolean).join(' · ')}</div></li>`);

  const formacion = lista(p.formaciones, (f) => `
    <li><h3>${esc(f.titulo)}</h3>
      <div class="meta">${esc(f.institucion)} · ${rangoFechas(f.fecha_inicio, f.fecha_fin, 'En curso')}</div>
      ${f.descripcion ? `<p>${esc(f.descripcion)}</p>` : ''}</li>`);

  const cursos = lista(p.cursos, (c) => `
    <li><h3>${esc(c.nombre)}</h3>
      <div class="meta">${[esc(c.institucion), formatearFecha(c.fecha), c.horas && `${c.horas} h`].filter(Boolean).join(' · ')}</div>
      ${enlace(c.url_certificado, 'Ver certificado')}</li>`);

  const habilidades = p.habilidades.length
    ? p.habilidades.map((h) => `
      <div class="skill">
        <div class="skill__top"><strong>${esc(h.nombre)}</strong><span class="skill__cat">${esc(h.categoria)}</span></div>
        <div class="bar" role="meter" aria-label="${esc(h.nombre)}" aria-valuemin="1" aria-valuemax="5" aria-valuenow="${h.nivel}"><span style="width:${h.nivel * 20}%"></span></div>
      </div>`).join('')
    : '<p class="empty">Sin habilidades registradas.</p>';

  return `
    <header class="cv-header">
      ${avatar(p, 'avatar avatar--lg')}
      <div>
        <h1>${esc(p.nombre_completo)}</h1>
        <div class="cv-header__title">${esc(p.titulo)}</div>
        <div class="cv-contact">${contacto}</div>
      </div>
    </header>
    <div class="cv-layout">
      <div>
        ${bloque('Sobre mí', `<p>${esc(p.descripcion || p.resumen || '')}</p>`)}
        ${bloque('Experiencia laboral', experiencias)}
        ${bloque('Proyectos desarrollados', proyectos)}
      </div>
      <div>
        ${bloque('Habilidades técnicas', habilidades)}
        ${bloque('Formación académica', formacion)}
        ${bloque('Cursos aprobados', cursos)}
      </div>
    </div>`;
}

async function cargarPerfil() {
  const main = document.getElementById('cv');
  const id = new URLSearchParams(location.search).get('id');

  if (!/^\d+$/.test(id || '')) {
    main.innerHTML = '<div class="alert alert--error" style="margin-top:2rem">Perfil no especificado. <a href="index.html">Volver al equipo</a></div>';
    return;
  }

  try {
    const { data } = await api(`/perfiles/${id}`);
    document.title = `${data.nombre_completo} — CV Team Portfolio`;
    main.innerHTML = renderPerfil(data);
  } catch (e) {
    main.innerHTML = `<div class="alert alert--error" style="margin-top:2rem">${e.status === 404 ? 'El perfil no existe.' : esc(e.message)} <a href="index.html">Volver al equipo</a></div>`;
  }
}

cargarPerfil();
