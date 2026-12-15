<?php
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(403);
    exit;
}

return [
    'DB_HOST' => 'localhost',
    'DB_NAME' => 'nome_do_banco',
    'DB_USER' => 'usuario_do_banco',
    'DB_PASS' => 'sua_senha_aqui',
    'JWT_SECRET' => 'troque_este_segredo_hmac_256_admin',
    'JWT_STUDENT_SECRET' => 'troque_este_segredo_hmac_256_aluno',
    'CRON_SECRET_JOBS' => 'troque_esta_chave_cron_jobs',
    'CRON_SECRET_COURSES' => 'troque_esta_chave_cron_cursos',
    'CRON_SECRET_LINKS' => 'troque_esta_chave_cron_links',
    'CRON_SECRET_SOCIAL' => 'troque_esta_chave_cron_social',
    'GOOGLE_CLIENT_ID' => 'seu_client_id_google_oauth',
];
