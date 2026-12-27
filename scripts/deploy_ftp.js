const ftp = require('basic-ftp');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const { getFtpConfig, projectRoot } = require('./ftp_config');

const ftpConfig = getFtpConfig();

async function uploadWithRetry(client, localPath, remotePath, maxRetries = 3) {
  for (let attempt = 1; attempt <= maxRetries; attempt++) {
    try {
      await client.uploadFrom(localPath, remotePath);
      return;
    } catch (err) {
      if (attempt === maxRetries) throw err;
      console.warn(`\n⚠️ Tentativa ${attempt} falhou (${err.message}). Reconectando em 2s...`);
      await new Promise(r => setTimeout(r, 2000));
      try {
        client.close();
        await client.access(ftpConfig);
        await client.cd('public_html');
      } catch (e) {}
    }
  }
}

async function deploy() {
  if (!process.argv.includes('--skip-tests')) {
    console.log('🔒 Executando suíte de segurança P0 antes do deploy...');
    execFileSync(process.execPath, [path.resolve(projectRoot, 'scripts/test_p0_security.js')], {
      cwd: projectRoot,
      stdio: 'inherit'
    });
  }

  const client = new ftp.Client();
  client.ftp.verbose = false;
  client.ftp.timeout = 60000; // 60s timeout para estabilidade

  console.log('🚀 Iniciando deploy automático via FTP para Você Pode Tudo...');
  const uploadedFilesLog = [];

  try {
    await client.access(ftpConfig);
    console.log('✅ Conexão FTP autenticada com sucesso!');

    await client.cd('public_html');

    const filesToUpload = [
      { local: '.htaccess', remote: '.htaccess' },
      { local: 'manifest.json', remote: 'manifest.json' },
      { local: 'sw.js', remote: 'sw.js' },
      { local: 'ads.txt', remote: 'ads.txt' },
      { local: 'politica-privacidade.html', remote: 'politica-privacidade.html' },
      { local: 'exclusao-de-dados.html', remote: 'exclusao-de-dados.html' },
      { local: 'termos-de-uso.html', remote: 'termos-de-uso.html' },
      { local: 'robots.txt', remote: 'robots.txt' },
      { local: 'favicon.ico', remote: 'favicon.ico' },
      { local: 'llms.txt', remote: 'llms.txt' },
      { local: 'security.txt', remote: 'security.txt' },
      { local: 'sitemap.xml', remote: 'sitemap.xml' },
      { local: 'sitemap.php', remote: 'sitemap.php' },
      { local: 'rss.xml', remote: 'rss.xml' },
      { local: 'artigo.php', remote: 'artigo.php' },
      { local: 'blog.php', remote: 'blog.php' },
      { local: 'curso.php', remote: 'curso.php' },
      { local: 'trilha.php', remote: 'trilha.php' },
      { local: 'trilhas.php', remote: 'trilhas.php' },
      { local: 'instituicoes.php', remote: 'instituicoes.php' },
      { local: 'instituicao.php', remote: 'instituicao.php' },
      { local: 'comparativos.php', remote: 'comparativos.php' },
      { local: 'como-curamos.php', remote: 'como-curamos.php' },
      { local: 'vaga.php', remote: 'vaga.php' },
      { local: 'index.html', remote: 'index.html' },
      { local: 'midia-kit.html', remote: 'midia-kit.html' },
      { local: 'admin.php', remote: 'admin.php' },
      { local: 'admin.html', remote: 'admin.html' },
      { local: 'aluno.html', remote: 'aluno.html' },
      { local: 'curriculo.html', remote: 'curriculo.html' },
      { local: 'vagas.html', remote: 'vagas.html' },
      { local: 'blog.html', remote: 'blog.html' },
      { local: 'calculadora-trabalhista.html', remote: 'calculadora-trabalhista.html' },
      { local: 'materiais-gratuitos.html', remote: 'materiais-gratuitos.html' },
      { local: 'downloads.html', remote: 'downloads.html' },
      ...(process.argv.includes('--apk') ? [{ local: 'vocepodetudo.apk', remote: 'vocepodetudo.apk' }] : []),
      { local: '404.html', remote: '404.html' },
      { local: 'offline.html', remote: 'offline.html' },
      { local: 'politica-editorial.html', remote: 'politica-editorial.html' },
      { local: 'politica-editorial.php', remote: 'politica-editorial.php' },
      { local: 'includes/header-publico.php', remote: 'includes/header-publico.php' },
      { local: 'includes/footer-publico.php', remote: 'includes/footer-publico.php' },
      { local: 'sobre.html', remote: 'sobre.html' },
      { local: 'contato.html', remote: 'contato.html' },
      { local: 'funcionalidades.html', remote: 'funcionalidades.html' },
      { local: 'planos.html', remote: 'planos.html' },
      { local: 'como-funciona.html', remote: 'como-funciona.html' },
      { local: 'parcerias.html', remote: 'parcerias.html' },
      { local: 'ja-te-contaram-pcd.html', remote: 'ja-te-contaram-pcd.html' },
      { local: 'ja-te-contaram-pcd-empresas.html', remote: 'ja-te-contaram-pcd-empresas.html' },
      { local: 'recursos.html', remote: 'recursos.html' },
      { local: 'central-de-ajuda.html', remote: 'central-de-ajuda.html' },
      { local: 'politica-de-cookies.html', remote: 'politica-de-cookies.html' },
      { local: 'lgpd.html', remote: 'lgpd.html' },
      { local: 'termos-de-servico.html', remote: 'termos-de-servico.html' },
      { local: 'src/cookie-banner.js', remote: 'src/cookie-banner.js' },
      { local: 'src/shared-shell.js', remote: 'src/shared-shell.js' },
      { local: 'src/vlibras.js', remote: 'src/vlibras.js' },
      { local: 'api/contact.php', remote: 'api/contact.php' },
      { local: 'api/cron_retention.php', remote: 'api/cron_retention.php' },
      { local: 'api/cron_backup.php', remote: 'api/cron_backup.php' },
      { local: 'api/institutions.json', remote: 'api/institutions.json' },
      { local: 'simulador-entrevista.html', remote: 'simulador-entrevista.html' },
      { local: 'teste-vocacional.html', remote: 'teste-vocacional.html' },
      { local: 'central-academica.html', remote: 'central-academica.html' },
      { local: 'gerador-referencias-abnt.html', remote: 'gerador-referencias-abnt.html' },
      { local: 'assistente-curriculo-lattes.html', remote: 'assistente-curriculo-lattes.html' },
      { local: 'cursos-gratis-informatica.html', remote: 'cursos-gratis-informatica.html' },
      { local: 'cursos-gratis-excel.html', remote: 'cursos-gratis-excel.html' },
      { local: 'cursos-gratis-primeiro-emprego.html', remote: 'cursos-gratis-primeiro-emprego.html' },
      { local: 'cursos-gratis-administrativo.html', remote: 'cursos-gratis-administrativo.html' },
      { local: 'cursos-gratis-saude-sus.html', remote: 'cursos-gratis-saude-sus.html' },
      { local: 'cursos-gratis-programacao.html', remote: 'cursos-gratis-programacao.html' },
      { local: 'cursos-gratis-ia.html', remote: 'cursos-gratis-ia.html' },
      { local: 'cursos-gratis-administracao.html', remote: 'cursos-gratis-administracao.html' },
      { local: 'cursos-gratis-ingles.html', remote: 'cursos-gratis-ingles.html' },
      { local: 'vagas-jovem-aprendiz-2026.html', remote: 'vagas-jovem-aprendiz-2026.html' },
      { local: 'concursos.html', remote: 'concursos.html' },
      { local: 'concurso.php', remote: 'concurso.php' },
      { local: 'como-estudar-para-concursos.html', remote: 'como-estudar-para-concursos.html' },
      { local: 'src/concursos.js', remote: 'src/concursos.js' },
      { local: 'src/estudos-concursos.js', remote: 'src/estudos-concursos.js' },
      { local: 'assets/icon-192.png', remote: 'assets/icon-192.png' },
      { local: 'assets/icon-512.png', remote: 'assets/icon-512.png' },
      { local: 'assets/logo.png', remote: 'assets/logo.png' },
      { local: 'assets/logo-icon.png', remote: 'assets/logo-icon.png' },
      { local: 'assets/logo.webp', remote: 'assets/logo.webp' },
      { local: 'assets/logo-light.webp', remote: 'assets/logo-light.webp' },
      { local: 'assets/logo-icon.webp', remote: 'assets/logo-icon.webp' },
      { local: 'assets/og-banner.jpg', remote: 'assets/og-banner.jpg' },
      { local: 'assets/og-thumb.jpg', remote: 'assets/og-thumb.jpg' },
      { local: 'assets/ja-te-contaram-pcd-parceria.jpg', remote: 'assets/ja-te-contaram-pcd-parceria.jpg' },
      { local: 'assets/moises-souza.jpg', remote: 'assets/moises-souza.jpg' },
      { local: 'assets/pcd/pcd-protagonismo-profissional.webp', remote: 'assets/pcd/pcd-protagonismo-profissional.webp' },
      { local: 'assets/pcd/pcd-comunidade-inclusao-social.webp', remote: 'assets/pcd/pcd-comunidade-inclusao-social.webp' },
      { local: 'assets/pcd/pcd-empreendedorismo-oficina-tecnica.webp', remote: 'assets/pcd/pcd-empreendedorismo-oficina-tecnica.webp' },
      { local: 'assets/pcd/pcd-mobilidade-urbana-transporte.webp', remote: 'assets/pcd/pcd-mobilidade-urbana-transporte.webp' },
      { local: 'assets/pcd/pcd-tecnologia-assistiva-mobilidade.webp', remote: 'assets/pcd/pcd-tecnologia-assistiva-mobilidade.webp' },
      { local: 'assets/pcd/pcd-direitos-sine-carteira-trabalho.webp', remote: 'assets/pcd/pcd-direitos-sine-carteira-trabalho.webp' },
      { local: 'assets/pcd/pcd-educacao-capacitacao-online.webp', remote: 'assets/pcd/pcd-educacao-capacitacao-online.webp' },
      { local: 'assets/pcd/pcd-colaboracao-ambiente-trabalho.webp', remote: 'assets/pcd/pcd-colaboracao-ambiente-trabalho.webp' },
      { local: 'assets/pcd/pcd-autonomia-trabalho-remoto.webp', remote: 'assets/pcd/pcd-autonomia-trabalho-remoto.webp' },
      { local: 'assets/pcd/pcd-acessibilidade-digital-braille.webp', remote: 'assets/pcd/pcd-acessibilidade-digital-braille.webp' },
      { local: 'assets/pcd/logo-ja-te-contaram-pcd.webp', remote: 'assets/pcd/logo-ja-te-contaram-pcd.webp' },
      { local: 'assets/pcd/originais/pcd-protagonismo-profissional.jpg', remote: 'assets/pcd/originais/pcd-protagonismo-profissional.jpg' },
      { local: 'assets/pcd/originais/pcd-comunidade-inclusao-social.jpg', remote: 'assets/pcd/originais/pcd-comunidade-inclusao-social.jpg' },
      { local: 'assets/pcd/originais/pcd-empreendedorismo-oficina-tecnica.jpg', remote: 'assets/pcd/originais/pcd-empreendedorismo-oficina-tecnica.jpg' },
      { local: 'assets/pcd/originais/pcd-mobilidade-urbana-transporte.jpg', remote: 'assets/pcd/originais/pcd-mobilidade-urbana-transporte.jpg' },
      { local: 'assets/pcd/originais/pcd-tecnologia-assistiva-mobilidade.jpg', remote: 'assets/pcd/originais/pcd-tecnologia-assistiva-mobilidade.jpg' },
      { local: 'assets/pcd/originais/pcd-direitos-sine-carteira-trabalho.jpg', remote: 'assets/pcd/originais/pcd-direitos-sine-carteira-trabalho.jpg' },
      { local: 'assets/pcd/originais/pcd-educacao-capacitacao-online.jpg', remote: 'assets/pcd/originais/pcd-educacao-capacitacao-online.jpg' },
      { local: 'assets/pcd/originais/pcd-colaboracao-ambiente-trabalho.jpg', remote: 'assets/pcd/originais/pcd-colaboracao-ambiente-trabalho.jpg' },
      { local: 'assets/pcd/originais/pcd-autonomia-trabalho-remoto.jpg', remote: 'assets/pcd/originais/pcd-autonomia-trabalho-remoto.jpg' },
      { local: 'assets/pcd/originais/pcd-acessibilidade-digital-braille.jpg', remote: 'assets/pcd/originais/pcd-acessibilidade-digital-braille.jpg' },
      { local: 'assets/pcd/originais/logo-ja-te-contaram-pcd.jpg', remote: 'assets/pcd/originais/logo-ja-te-contaram-pcd.jpg' },
      { local: 'assets/mascote.png', remote: 'assets/mascote.png' },
      { local: 'assets/mascote.webp', remote: 'assets/mascote.webp' },
      { local: 'assets/pcd/portfolio/fi-group.webp', remote: 'assets/pcd/portfolio/fi-group.webp' },
      { local: 'assets/vagas/job-6.webp', remote: 'assets/vagas/job-6.webp' },
      { local: 'assets/vagas/job-36.webp', remote: 'assets/vagas/job-36.webp' },
      { local: 'src/ads-consent-init.js', remote: 'src/ads-consent-init.js' },
      { local: 'src/course-cert.js', remote: 'src/course-cert.js' },
      { local: 'src/app.js', remote: 'src/app.js' },
      { local: 'src/app.min.js', remote: 'src/app.min.js' },
      { local: 'src/aluno.js', remote: 'src/aluno.js' },
      { local: 'src/aluno.min.js', remote: 'src/aluno.min.js' },
      { local: 'src/lucide-home.min.js', remote: 'src/lucide-home.min.js' },
      { local: 'src/admin.js', remote: 'src/admin.js' },
      { local: 'src/admin/blog.js', remote: 'src/admin/blog.js' },
      { local: 'src/admin/newsletter-push.js', remote: 'src/admin/newsletter-push.js' },
      { local: 'src/admin/operations-marketing.js', remote: 'src/admin/operations-marketing.js' },
      { local: 'src/admin/seo-panel.js', remote: 'src/admin/seo-panel.js' },
      { local: 'src/admin/social-links.js', remote: 'src/admin/social-links.js' },
      { local: 'src/admin/users.js', remote: 'src/admin/users.js' },
      { local: 'src/admin/command-center.js', remote: 'src/admin/command-center.js' },
      { local: 'src/tailwind.css', remote: 'src/tailwind.css' },
      { local: 'src/style.css', remote: 'src/style.css' },
      { local: 'src/style.min.css', remote: 'src/style.min.css' },
      { local: 'src/curriculo.js', remote: 'src/curriculo.js' },
      { local: 'src/curriculo.css', remote: 'src/curriculo.css' },
      { local: 'src/vagas.js', remote: 'src/vagas.js' },
      { local: 'src/blog.js', remote: 'src/blog.js' },
      { local: 'src/home-blog-carousel.js', remote: 'src/home-blog-carousel.js' },
      { local: 'src/calculadora.js', remote: 'src/calculadora.js' },
      { local: 'src/simulador.js', remote: 'src/simulador.js' },
      { local: 'src/teste-vocacional.js', remote: 'src/teste-vocacional.js' },
      { local: 'src/data/courses.js', remote: 'src/data/courses.js' },
      { local: 'src/data/courses.min.js', remote: 'src/data/courses.min.js' },
      { local: 'src/data/course_details.js', remote: 'src/data/course_details.js' },
      { local: 'src/data/course_details.min.js', remote: 'src/data/course_details.min.js' },
      { local: 'src/data/verified_syllabi.json', remote: 'src/data/verified_syllabi.json' },
      { local: 'src/data/job_images_map.json', remote: 'src/data/job_images_map.json' },
      { local: 'src/data/career_quiz.js', remote: 'src/data/career_quiz.js' },
      { local: 'api/auth.php', remote: 'api/auth.php' },
      { local: 'api/secrets.php', remote: 'api/secrets.php' },
      { local: 'api/config.php', remote: 'api/config.php' },
      { local: 'api/permissions.php', remote: 'api/permissions.php' },
      { local: 'api/admin_users.php', remote: 'api/admin_users.php' },
      { local: 'api/courses.php', remote: 'api/courses.php' },
      { local: 'api/trilhas.php', remote: 'api/trilhas.php' },
      { local: 'api/instituicoes.php', remote: 'api/instituicoes.php' },
      { local: 'api/curation.php', remote: 'api/curation.php' },
      { local: 'api/resumes.php', remote: 'api/resumes.php' },
      { local: 'api/cache_generated_resumes.json', remote: 'api/cache_generated_resumes.json' },
      { local: 'api/cache_courses.json', remote: 'api/cache_courses.json' },
      { local: 'api/cache_course_details.json', remote: 'api/cache_course_details.json' },
      { local: 'api/seed_courses.json', remote: 'api/seed_courses.json' },
      { local: 'api/student.php', remote: 'api/student.php' },
      { local: 'api/admin_students.php', remote: 'api/admin_students.php' },
      { local: 'api/announcement.php', remote: 'api/announcement.php' },
      { local: 'api/cache_announcement.json', remote: 'api/cache_announcement.json' },
      { local: 'api/backup.php', remote: 'api/backup.php' },
      { local: 'api/jobs.php', remote: 'api/jobs.php' },
      { local: 'api/jobs_sync.php', remote: 'api/jobs_sync.php' },
      { local: 'api/social_autopost.php', remote: 'api/social_autopost.php' },
      { local: 'api/check_course_links.php', remote: 'api/check_course_links.php' },
      { local: 'api/courses_sync.php', remote: 'api/courses_sync.php' },
      { local: 'api/cache_jobs.json', remote: 'api/cache_jobs.json' },
      { local: 'api/seed_jobs.json', remote: 'api/seed_jobs.json' },
      { local: 'api/concursos.php', remote: 'api/concursos.php' },
      { local: 'api/concursos_sync.php', remote: 'api/concursos_sync.php' },
      { local: 'api/cache_concursos.json', remote: 'api/cache_concursos.json' },
      { local: 'api/seed_concursos.json', remote: 'api/seed_concursos.json' },
      { local: 'api/job_images_map.json', remote: 'api/job_images_map.json' },
      { local: 'api/blog.php', remote: 'api/blog.php' },
      { local: 'api/cache_blog.json', remote: 'api/cache_blog.json' },
      { local: 'api/seed_blog.json', remote: 'api/seed_blog.json' },
      { local: 'api/analytics.php', remote: 'api/analytics.php' },
      { local: 'api/news.php', remote: 'api/news.php' },
      { local: 'api/rss.php', remote: 'api/rss.php' },
      { local: 'api/newsletter.php', remote: 'api/newsletter.php' },
      { local: 'api/cache_newsletter.json', remote: 'api/cache_newsletter.json' },
      { local: 'api/push.php', remote: 'api/push.php' },
      { local: 'api/cache_push_subscriptions.json', remote: 'api/cache_push_subscriptions.json' },
      { local: 'api/cache_push_notifications.json', remote: 'api/cache_push_notifications.json' },
      { local: 'api/ratings.php', remote: 'api/ratings.php' },
      { local: 'api/cache_ratings.json', remote: 'api/cache_ratings.json' },
      { local: 'api/audit_logs.php', remote: 'api/audit_logs.php' },
      { local: 'api/cache_audit_logs.json', remote: 'api/cache_audit_logs.json' },
      { local: 'api/banners.php', remote: 'api/banners.php' },
      { local: 'api/cache_banners.json', remote: 'api/cache_banners.json' },
      { local: 'curadoria_pendente/cursos_pendentes.json', remote: 'curadoria_pendente/cursos_pendentes.json' }
    ];

    const vagasAssetsDir = path.join(__dirname, '..', 'assets', 'vagas');
    if (fs.existsSync(vagasAssetsDir)) {
      for (const fileName of fs.readdirSync(vagasAssetsDir)) {
        const fullFile = path.join(vagasAssetsDir, fileName);
        if (fs.statSync(fullFile).isFile()) {
          filesToUpload.push({
            local: `assets/vagas/${fileName}`,
            remote: `assets/vagas/${fileName}`
          });
        }
      }
    }

    const concursosAssetsDir = path.join(__dirname, '..', 'assets', 'concursos');
    if (fs.existsSync(concursosAssetsDir)) {
      for (const fileName of fs.readdirSync(concursosAssetsDir)) {
        const fullFile = path.join(concursosAssetsDir, fileName);
        if (fs.statSync(fullFile).isFile()) {
          filesToUpload.push({
            local: `assets/concursos/${fileName}`,
            remote: `assets/concursos/${fileName}`
          });
        }
      }
    }

    try { await client.send('MKD assets'); } catch (e) {}
    try { await client.send('MKD assets/vagas'); } catch (e) {}
    try { await client.send('MKD assets/concursos'); } catch (e) {}
    try { await client.send('MKD assets/pcd'); } catch (e) {}
    try { await client.send('MKD assets/pcd/originais'); } catch (e) {}
    try { await client.send('MKD curadoria_pendente'); } catch (e) {}
    try { await client.send('MKD src/admin'); } catch (e) {}
    try { await client.send('MKD includes'); } catch (e) {}

    // Ordem atômica de deploy: assets/dados (src/, api/, assets/) primeiro, index.html e sw.js por último
    const deployPriority = (remotePath) => {
      if (remotePath === 'index.html' || remotePath === 'sw.js') return 2;
      if (/^(src|api|assets|includes|curadoria_pendente)\//.test(remotePath)) return 0;
      return 1;
    };
    const orderedFilesToUpload = filesToUpload
      .map((item, idx) => ({ item, idx, prio: deployPriority(item.remote) }))
      .sort((a, b) => (a.prio - b.prio) || (a.idx - b.idx))
      .map((entry) => entry.item);

    for (const item of orderedFilesToUpload) {
      const localPath = path.resolve(projectRoot, item.local);
      if (fs.existsSync(localPath)) {
        process.stdout.write(`📤 Enviando ${item.local} -> ${item.remote}... `);
        await uploadWithRetry(client, localPath, item.remote);
        const size = fs.statSync(localPath).size;
        console.log(`OK (${size} bytes)`);
        uploadedFilesLog.push(`${item.local} -> ${item.remote}... OK (${size} bytes)`);
      } else {
        console.warn(`⚠️ Arquivo não encontrado localmente: ${localPath}`);
      }
    }

    // Remoção defensiva de arquivos sensíveis e utilitários obsoletos na produção
    const obsoleteFiles = [
      'api/setup.php',
      'api/test_db.php',
      'api/reset_admin.php',
      'database.sql',
      'package.zip',
      'index.html.bak_v4.15.0_pre_remove_sections'
    ];

    for (const obs of obsoleteFiles) {
      try {
        await client.remove(obs);
        console.log(`🗑️ Removido de public_html: ${obs}`);
      } catch (errIgnore) {
        // Arquivo já não existe no servidor
      }
    }

    try {
      try { await client.send('MKD .well-known'); } catch (e) {}
      const secPath = path.resolve(projectRoot, '.well-known/security.txt');
      if (fs.existsSync(secPath)) {
        process.stdout.write('📤 Enviando .well-known/security.txt... ');
        await uploadWithRetry(client, secPath, '.well-known/security.txt');
        console.log('OK');
        uploadedFilesLog.push('.well-known/security.txt... OK');
      }
      const assetlinksPath = path.resolve(projectRoot, '.well-known/assetlinks.json');
      if (fs.existsSync(assetlinksPath)) {
        process.stdout.write('📤 Enviando .well-known/assetlinks.json... ');
        await uploadWithRetry(client, assetlinksPath, '.well-known/assetlinks.json');
        console.log('OK');
        uploadedFilesLog.push('.well-known/assetlinks.json... OK');
      }
    } catch (e) {}

    console.log('\n🎉 Deploy concluído com sucesso no servidor de produção!');

    // Registro automático no histórico de deploys (deploy_history.json)
    try {
      const historyFile = path.resolve(projectRoot, 'deploy_history.json');
      let history = [];
      if (fs.existsSync(historyFile)) {
        history = JSON.parse(fs.readFileSync(historyFile, 'utf8'));
      }

      // Detecção de versão a partir do package.json (fallback para index.html)
      let detectedVersion = 'v0.0.0';
      try {
        const pkg = JSON.parse(fs.readFileSync(path.resolve(projectRoot, 'package.json'), 'utf8'));
        if (pkg && pkg.version) detectedVersion = `v${pkg.version}`;
      } catch (e) {}
      if (detectedVersion === 'v0.0.0') {
        try {
          const indexHtml = fs.readFileSync(path.resolve(projectRoot, 'index.html'), 'utf8');
          const match = indexHtml.match(/app(?:\.min)?\.js\?v=([0-9\.]+)/);
          if (match) detectedVersion = `v${match[1]}`;
        } catch (e) {}
      }

      const customTitle = process.argv[2] || 'Deploy automático via FTP';
      const customDesc = process.argv[3] || 'Deploy e sincronização de arquivos para ambiente de produção.';
      const lastNumber = history.length > 0 ? Number(history[history.length - 1].deployNumber || history.length) : 0;

      history.push({
        deployNumber: lastNumber + 1,
        version: process.env.DEPLOY_VERSION || detectedVersion,
        title: customTitle,
        description: customDesc,
        taskId: process.env.TASK_ID || `cli-${Date.now()}`,
        timestamp: new Date().toISOString(),
        timestampBr: new Date().toLocaleString('pt-BR', { timeZone: 'America/Sao_Paulo' }),
        status: 'SUCCESS',
        filesCount: uploadedFilesLog.length,
        files: uploadedFilesLog
      });

      // Mantém histórico enxuto com os últimos 30 deploys
      const MAX_HISTORY_ENTRIES = 30;
      if (history.length > MAX_HISTORY_ENTRIES) {
        history = history.slice(-MAX_HISTORY_ENTRIES);
      }

      fs.writeFileSync(historyFile, JSON.stringify(history, null, 2), 'utf8');
      console.log(`📝 Registro de deploy (${process.env.DEPLOY_VERSION || detectedVersion}) salvo em ${historyFile} (${uploadedFilesLog.length} arquivos, mantendo últimos ${history.length} deploys).`);
    } catch (histErr) {
      console.warn('⚠️ Não foi possível salvar registro no histórico:', histErr.message);
    }

  } catch (err) {
    console.error('❌ Erro durante o deploy via FTP:', err.message || 'Falha na conexão');
    process.exit(1);
  } finally {
    client.close();
  }
}

deploy();
