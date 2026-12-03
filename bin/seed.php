<?php
// Uso (CLI, uma vez): php bin/seed.php   -> cria escola e usuários de DEMONSTRAÇÃO. Apague depois.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../app/bootstrap.php';
use App\Core\{Db, Security};

Db::run("INSERT IGNORE INTO institutions (code, name) VALUES ('CEMSO-2026','CEMSO'),('HORIZONTE-2026','Colégio Horizonte')");
$users = [ ['111.222.333-44','Ana Souza','student',['CEMSO-2026']],
           ['555.666.777-88','Carlos Lima','teacher',['CEMSO-2026','HORIZONTE-2026']],
           ['NC-FAM-0042','Mariana Souza','family',['CEMSO-2026']],
           ['ADM-CEMSO-01','Gestão CEMSO','inst',['CEMSO-2026']] ];
foreach ($users as [$ident,$name,$role,$codes]) {
    Db::run('INSERT IGNORE INTO identities (ident_idx, password_hash, display_name) VALUES (?,?,?)',
            [Security::blindIndex($ident), password_hash('TroqueEstaSenha!2026', PASSWORD_ARGON2ID), $name]);
    $id = Db::one('SELECT id FROM identities WHERE ident_idx=?', [Security::blindIndex($ident)])['id'];
    foreach ($codes as $c) {
        $i = Db::one('SELECT id FROM institutions WHERE code=?', [$c])['id'];
        Db::run('INSERT IGNORE INTO memberships (identity_id, institution_id, role) VALUES (?,?,?)', [$id,$i,$role]);
    }
}
echo "Seed ok. Senha de demonstração: TroqueEstaSenha!2026\n";
