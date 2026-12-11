/**
 * api.js — Módulo compartido por todas las páginas.
 *
 *  - Envuelve fetch() para consumir la API REST y procesar JSON.
 *  - Guarda / lee / elimina el token JWT en localStorage.
 *  - Agrega la cabecera "Authorization: Bearer <token>" en las rutas protegidas.
 *  - Dibuja la barra de navegación según el estado de autenticación.
 *
 * Importante: en localStorage solo se guarda el token y datos públicos
 * del usuario, NUNCA la contraseña.
 */

const API_URL = '/api';
const TOKEN_KEY = 'cv_token';
const USER_KEY = 'cv_user';

/* ---------------- Gestión del token ---------------- */

const Auth = {
  getToken: () => localStorage.getItem(TOKEN_KEY),

  getUser() {
    try {
      return JSON.parse(localStorage.getItem(USER_KEY));
    } catch {
      return null;
    }
  },

  guardarSesion(token, user) {
    localStorage.setItem(TOKEN_KEY, token);
    localStorage.setItem(USER_KEY, JSON.stringify(user));
  },

  limpiarSesion() {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
  },

  estaAutenticado() {
    return Boolean(this.getToken());
  },

  /** Redirige al login si no hay token (protege páginas de administración). */
  requerirLogin() {
    if (!this.estaAutenticado()) {
      window.location.href = 'login.html';
      return false;
    }
    return true;
  },
};

/* ---------------- Cliente HTTP ---------------- */

class ApiError extends Error {
  constructor(status, data) {
    super(data?.message || `Error ${status}`);
    this.status = status;
    this.errors = data?.errors || {};
  }
}

/**
 * Realiza una petición a la API y devuelve el JSON de la respuesta.
 * @param {string} ruta    Ej: '/cursos'
 * @param {object} opts    { method, body, auth }
 */
async function api(ruta, { method = 'GET', body, auth = false } = {}) {
  const headers = { Accept: 'application/json' };

  if (body !== undefined && !(body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(body);
  }

  if (auth) {
    headers.Authorization = `Bearer ${Auth.getToken()}`;
  }

  const res = await fetch(API_URL + ruta, { method, headers, body });
  const data = await res.json().catch(() => ({}));

  // Token inválido o expirado: se cierra la sesión local y se vuelve al login.
  if (res.status === 401 && auth) {
    Auth.limpiarSesion();
    window.location.href = 'login.html?expirado=1';
  }

  if (!res.ok) throw new ApiError(res.status, data);
  return data;
}

async function cerrarSesion() {
  try {
    await api('/logout', { method: 'POST', auth: true }); // invalida el token en el back-end
  } catch {
    /* aunque falle, se elimina el token local */
  }
  Auth.limpiarSesion();
  window.location.href = 'index.html';
}

/* ---------------- Utilidades de interfaz ---------------- */

/** Escapa texto antes de insertarlo como HTML (evita XSS). */
function esc(valor) {
  return String(valor ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  })[c]);
}

/** Solo permite enlaces http(s) o rutas locales. */
function urlSegura(url) {
  return /^(https?:\/\/|\/)/i.test(url || '') ? esc(url) : '';
}

function formatearFecha(iso, opciones = { month: 'short', year: 'numeric' }) {
  if (!iso) return '';
  const [y, m, d] = iso.split('-').map(Number);
  return new Date(y, m - 1, d || 1).toLocaleDateString('es-CL', opciones);
}

function rangoFechas(inicio, fin, textoActual = 'Actualidad') {
  if (!inicio && !fin) return '';
  return `${formatearFecha(inicio)} – ${fin ? formatearFecha(fin) : textoActual}`;
}

function avatar(perfil, clase = 'avatar') {
  const src = urlSegura(perfil.foto);
  const iniciales = esc((perfil.nombre_completo || '?').split(' ').map((p) => p[0]).slice(0, 2).join(''));
  return src
    ? `<img class="${clase}" src="${src}" alt="Fotografía de ${esc(perfil.nombre_completo)}" loading="lazy">`
    : `<div class="${clase} avatar--iniciales" aria-hidden="true">${iniciales}</div>`;
}

function toast(mensaje, tipo = 'ok') {
  const el = document.createElement('div');
  el.className = `toast toast--${tipo}`;
  el.setAttribute('role', 'status');
  el.textContent = mensaje;
  document.body.appendChild(el);
  setTimeout(() => el.classList.add('toast--visible'), 10);
  setTimeout(() => {
    el.classList.remove('toast--visible');
    setTimeout(() => el.remove(), 300);
  }, 3000);
}

/** Barra de navegación: cambia según si hay sesión iniciada. */
function renderNav() {
  const nav = document.getElementById('nav');
  if (!nav) return;
  const user = Auth.getUser();

  nav.innerHTML = `
    <a class="nav__brand" href="index.html"><span class="nav__logo">CV</span> Team Portfolio</a>
    <div class="nav__links">
      <a href="index.html">Equipo</a>
      ${Auth.estaAutenticado()
        ? `<a href="admin.html">Mi panel</a>
           <span class="nav__user" title="${esc(user?.email)}">${esc(user?.name?.split(' ')[0] || '')}</span>
           <button class="btn btn--ghost btn--sm" id="btn-logout" type="button">Cerrar sesión</button>`
        : '<a class="btn btn--primary btn--sm" href="login.html">Iniciar sesión</a>'}
    </div>`;

  document.getElementById('btn-logout')?.addEventListener('click', cerrarSesion);
}

document.addEventListener('DOMContentLoaded', renderNav);
