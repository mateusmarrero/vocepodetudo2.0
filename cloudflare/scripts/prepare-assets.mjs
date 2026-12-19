import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const CF_DIR = path.resolve(__dirname, '..');
const ROOT_DIR = path.resolve(CF_DIR, '..');
const PUBLIC_DIR = path.join(CF_DIR, 'public');

// Allowlist estrita de arquivos e pastas públicos (nunca expõe .env, *.php, *.sql, backups/, scratch/, etc.)
const ALLOWED_ROOT_DIRS = ['assets', 'src', '.well-known'];
const ALLOWED_ROOT_FILES = new Set([
  'manifest.json',
  'sw.js',
  'robots.txt',
  'ads.txt',
  'llms.txt',
  'security.txt',
  'assetlinks.json',
  'logo.png',
  'rss.xml',
  'sitemap.xml',
]);

const BLOCKED_EXTENSIONS = new Set([
  '.php',
  '.sql',
  '.env',
  '.zip',
  '.7z',
  '.tar',
  '.gz',
  '.log',
  '.keystore',
  '.jks',
  '.bak',
  '.old',
  '.orig',
  '.swp',
  '.md',
  '.apk',
  '.idsig',
  '.pdf',
]);

function copyDirFiltered(src, dest) {
  if (!fs.existsSync(src)) return 0;
  fs.mkdirSync(dest, { recursive: true });
  let count = 0;

  for (const entry of fs.readdirSync(src, { withFileTypes: true })) {
    const srcPath = path.join(src, entry.name);
    const destPath = path.join(dest, entry.name);

    if (entry.isDirectory()) {
      count += copyDirFiltered(srcPath, destPath);
    } else if (entry.isFile()) {
      const ext = path.extname(entry.name).toLowerCase();
      if (BLOCKED_EXTENSIONS.has(ext) || entry.name.endsWith('.input.css')) {
        continue;
      }
      fs.copyFileSync(srcPath, destPath);
      count++;
    }
  }
  return count;
}

function main() {
  fs.rmSync(PUBLIC_DIR, { recursive: true, force: true });
  fs.mkdirSync(PUBLIC_DIR, { recursive: true });

  let copiedFiles = 0;

  // 1. Copiar páginas .html da raiz e arquivos estáticos da allowlist
  for (const entry of fs.readdirSync(ROOT_DIR, { withFileTypes: true })) {
    if (!entry.isFile()) continue;
    const name = entry.name;
    const ext = path.extname(name).toLowerCase();

    if (ext === '.html' || ALLOWED_ROOT_FILES.has(name)) {
      fs.copyFileSync(path.join(ROOT_DIR, name), path.join(PUBLIC_DIR, name));
      copiedFiles++;
    }
  }

  // 2. Copiar diretórios públicos permitidos
  for (const dirName of ALLOWED_ROOT_DIRS) {
    copiedFiles += copyDirFiltered(path.join(ROOT_DIR, dirName), path.join(PUBLIC_DIR, dirName));
  }

  console.log(`[prepare-assets] ${copiedFiles} arquivos públicos copiados para cloudflare/public/`);
}

main();
