/* Cliente da API: o navegador só pede e exibe; quem decide é o servidor. */
window.NC = (() => {
  let csrf = null;
  async function token() {
    if (!csrf) csrf = (await (await fetch('/api/csrf', { credentials: 'same-origin' })).json()).csrf;
    return csrf;
  }
  async function api(method, path, body) {
    const h = { 'Accept': 'application/json' };
    if (method !== 'GET') { h['Content-Type'] = 'application/json'; h['X-CSRF-Token'] = await token(); }
    const r = await fetch(path, { method, headers: h, credentials: 'same-origin',
                                  body: body ? JSON.stringify(body) : undefined });
    const data = await r.json().catch(() => ({}));
    if (r.status === 401 && path !== '/api/auth/login') { S.login = 1; draw(); }   // sessão expirada -> login
    return { ok: r.ok, status: r.status, data };
  }
  return { api, resetCsrf: () => { csrf = null; }, setCsrf: t => { csrf = t; } };
})();
