# NEWCLASS · PHP + Apache

## Estrutura
```
newclass/
├── public/                  <- ÚNICO DocumentRoot (Apache)
│   ├── index.html           <- frontend (protótipo)
│   ├── api/index.php        <- front controller (roteia /api/*)
│   └── assets/js/           <- api.js (fetch + CSRF), login-bridge.js
├── app/                     <- lógica (FORA do DocumentRoot)
│   ├── bootstrap.php
│   ├── Core/                <- Env, Db, Security, Auth, Response
│   └── Controllers/         <- Auth, Activity, Id
├── database/schema.sql
├── bin/seed.php             <- dados de demonstração (CLI)
├── config/                  <- apache-newclass.conf, php-hardening.ini
├── storage/{logs,sessions}  <- gravável só pelo usuário do PHP-FPM
└── .env                     <- segredos (copie de .env.example)
```

## Instalação (Ubuntu + Apache + PHP-FPM 8.2 + MySQL)
```bash
sudo apt install apache2 php8.2-fpm php8.2-mysql mysql-server
sudo a2enmod rewrite headers ssl proxy_fcgi setenvif remoteip
sudo cp -r newclass /var/www/ && cd /var/www/newclass
cp .env.example .env && nano .env            # APP_KEY: php -r "echo bin2hex(random_bytes(32));"
mysql -u root -p < database/schema.sql        # depois crie o usuário newclass_app (comentado no fim do arquivo)
sudo cp config/apache-newclass.conf /etc/apache2/sites-available/newclass.conf
sudo cp config/php-hardening.ini /etc/php/8.2/fpm/conf.d/99-newclass.ini
sudo chown -R www-data:www-data storage && sudo chmod 700 storage/sessions
sudo chmod 600 .env && sudo chown root:www-data .env && sudo chmod 640 .env
php bin/seed.php                              # só em teste; senha: TroqueEstaSenha!2026
sudo a2ensite newclass && sudo systemctl reload apache2 php8.2-fpm
```
Em desenvolvimento local sem HTTPS: `APP_ENV=local` no .env.

## O que protege a lógica
- **Autoridade no servidor:** login, perfil, permissões, instituição (tenant), QR da ID e gravações são decididos em `app/`. O JS só exibe.
- **Tenant isolation:** `institution_id` vem da sessão, nunca do cliente.
- **Senha:** argon2id; resposta e tempo iguais para qualquer falha; bloqueio por IP/identificador.
- **Identificador (CPF/ID):** guardado como HMAC (índice cego), não em texto puro.
- **Sessão:** cookie HttpOnly, Secure, SameSite=Strict; regenerada no login; expira por inatividade.
- **CSRF:** token por sessão no header `X-CSRF-Token` + checagem de Origin.
- **SQL:** PDO com prepared statements reais; usuário do banco sem DDL.
- **Apache:** só `public/` exposto, sem listagem, arquivos ocultos bloqueados, HSTS, CSP, limite de corpo.
- **Auditoria:** login, falhas, acessos negados, entradas e criações em `audit_log`.

## Limites a conhecer
- JavaScript enviado ao navegador **sempre pode ser lido**; ofuscar só atrasa. Por isso nada sensível fica no front.
- A CSP atual usa `'unsafe-inline'` por causa dos `onclick` do protótipo. Meta: mover para arquivos JS e usar nonce.
- Falta (próximas etapas): recuperação de senha, 2FA para gestão/admin, upload seguro, backups, WAF/Fail2ban, testes automatizados.
