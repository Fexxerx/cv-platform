/**
 * login.js — Envía las credenciales a POST /api/login.
 * Si son correctas, guarda el JWT en localStorage y redirige al panel.
 */
if (Auth.estaAutenticado()) window.location.href = 'admin.html';

const form = document.getElementById('form-login');
const alerta = document.getElementById('alerta');

if (new URLSearchParams(location.search).has('expirado')) {
  alerta.innerHTML = '<div class="alert alert--info">Tu sesión expiró. Inicia sesión nuevamente.</div>';
}

form.addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const boton = form.querySelector('button');
  alerta.innerHTML = '';
  boton.disabled = true;

  try {
    const res = await api('/login', {
      method: 'POST',
      body: { email: form.email.value.trim(), password: form.password.value },
    });
    Auth.guardarSesion(res.access_token, { id: res.user.id, name: res.user.name, email: res.user.email, perfil_id: res.user.perfil?.id });
    window.location.href = 'admin.html';
  } catch (e) {
    const detalle = Object.values(e.errors || {}).flat().join(' ');
    alerta.innerHTML = `<div class="alert alert--error">${esc(detalle || e.message)}</div>`;
    form.password.value = '';
  } finally {
    boton.disabled = false;
  }
});
