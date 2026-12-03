/* Carregue DEPOIS do bloco do login e ANTES do `draw();` final.
   Substitui a validação local (dados de demonstração) pela autenticação no servidor.
   Remova do HTML as constantes LG_ACC / LG_INST / LG_DEMO e o bloco "Acessos de demonstração". */
async function lgSubmit(e) {
  e.preventDefault();
  const code = $('#lgc').value.trim(), id = $('#lgi').value.trim(), pw = $('#lgp').value;
  if (!code || !id || !pw) return lgErr('Preencha o código da instituição, o identificador e a senha.');
  const b = $('#lgb'); b.disabled = true; b.lastChild.textContent = ' Verificando…';
  try {
    const r = await NC.api('POST', '/api/auth/login', { code, identifier: id, password: pw });
    if (!r.ok) {
      b.disabled = false; b.lastChild.textContent = ' Entrar na plataforma';
      return lgErr(r.status === 429 ? r.data.error
        : 'Não foi possível entrar. Confira os dados informados e tente novamente.');
    }
    NC.setCsrf(r.data.csrf);
    $('#lgp').value = '';
    enter(r.data.role);          // perfil definido pelo servidor
  } catch (err) {
    b.disabled = false; b.lastChild.textContent = ' Entrar na plataforma';
    lgErr('Sem conexão com o servidor. Tente novamente.');
  }
}
async function logout() { await NC.api('POST', '/api/auth/logout'); NC.resetCsrf(); S.login = 1; draw(); }
