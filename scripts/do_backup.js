const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const projectRoot = path.resolve(__dirname, '..');
const backupDir = path.resolve(projectRoot, 'backups');
if (!fs.existsSync(backupDir)) fs.mkdirSync(backupDir, { recursive: true });

const now = new Date();
const pad = n => String(n).padStart(2, '0');
const ts = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`;

// 1. Snapshot dos JSONs do blog e cursos
fs.copyFileSync(path.resolve(projectRoot, 'api/seed_blog.json'), path.join(backupDir, `seed_blog_backup_${ts}.json`));
fs.copyFileSync(path.resolve(projectRoot, 'api/cache_blog.json'), path.join(backupDir, `cache_blog_backup_${ts}.json`));
fs.copyFileSync(path.resolve(projectRoot, 'api/seed_courses.json'), path.join(backupDir, `seed_courses_backup_${ts}.json`));
fs.copyFileSync(path.resolve(projectRoot, 'api/cache_courses.json'), path.join(backupDir, `cache_courses_backup_${ts}.json`));
console.log('✅ Backups de segurança de blog e cursos criados.');

// 2. Snapshot em ZIP
const zipName = `backup_vocepodetudo_pre_deploy_${ts}.zip`;
const zipPath = path.join(backupDir, zipName);

const items = [
  'api',
  'src',
  'index.html',
  'blog.html',
  'admin.html',
  'curriculo.html',
  'artigo.php',
  'curso.php',
  '.htaccess',
  'robots.txt',
  'ads.txt',
  'sw.js',
  'manifest.json'
].map(item => `'${path.resolve(projectRoot, item)}'`).join(',');

console.log(`📦 Gerando arquivo compactado: ${zipName}...`);
const psCmd = `powershell -NoProfile -Command "$ProgressPreference = 'SilentlyContinue'; Compress-Archive -Path ${items} -DestinationPath '${zipPath}' -Force"`;
execSync(psCmd, { stdio: 'inherit' });

const size = fs.statSync(zipPath).size;
console.log(`🎉 BACKUP LOCAL CRIADO COM SUCESSO!\n📁 Arquivo: backups/${zipName}\n⚖️ Tamanho: ${(size / 1024 / 1024).toFixed(2)} MB`);
