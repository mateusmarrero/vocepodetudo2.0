#!/usr/bin/env node
'use strict';

const fs = require('fs');
const path = require('path');
const crypto = require('crypto');

const ROOT = path.resolve(__dirname, '..');
const files = fs.readdirSync(ROOT).filter((f) => /\.(html|php)$/i.test(f) && f !== 'admin.html');

const scriptHashes = new Set();
const styleHashes = new Set();
const publicHandlerFiles = new Set(['index.html', 'blog.php', 'artigo.php', 'curso.php', 'trilha.php', 'trilhas.php', 'vaga.php', 'contato.html', 'sobre.html', 'downloads.html', 'recursos.html']);
const handlerHashes = new Set();

function sha256(str) {
  return "'sha256-" + crypto.createHash('sha256').update(str, 'utf8').digest('base64') + "'";
}

for (const f of files) {
  const txt = fs.readFileSync(path.join(ROOT, f), 'utf8');
  for (const m of txt.matchAll(/<script\b([^>]*)>([\s\S]*?)<\/script>/gi)) {
    const attrs = m[1] || '';
    if (/\bsrc\s*=/i.test(attrs) || /application\/(?:ld\+)?json/i.test(attrs)) continue;
    if (!m[2].trim()) continue;
    scriptHashes.add(sha256(m[2]));
  }
  for (const m of txt.matchAll(/<style\b([^>]*)>([\s\S]*?)<\/style>/gi)) {
    if (!m[2].trim()) continue;
    styleHashes.add(sha256(m[2]));
  }
  if (publicHandlerFiles.has(f)) {
    for (const m of txt.matchAll(/\son(?:click|load|error|change|submit|input)\s*=\s*"([^"]*)"/gi)) {
      if (!m[1].trim() || m[1].includes('<?')) continue;
      handlerHashes.add(sha256(m[1]));
    }
  }
}

const scriptSrc = [
  "'self'",
  "'unsafe-hashes'",
  ...scriptHashes,
  ...handlerHashes,
  'https://pagead2.googlesyndication.com',
  'https://*.googlesyndication.com',
  'https://*.google.com',
  'https://*.google.com.br',
  'https://accounts.google.com',
  'https://*.googleadservices.com',
  'https://*.doubleclick.net',
  'https://*.adtrafficquality.google',
  'https://*.gstatic.com',
  'https://adservice.google.com',
  'https://adservice.google.com.br',
  'https://*.googletagmanager.com',
  'https://static.cloudflareinsights.com',
  'https://unpkg.com',
  'https://cdn.jsdelivr.net',
  'https://cdnjs.cloudflare.com',
  'https://vlibras.gov.br',
  'https://*.vlibras.gov.br'
].join(' ');

const styleSrc = [
  "'self'",
  ...styleHashes,
  'https://fonts.googleapis.com',
  'https://accounts.google.com/gsi/style',
  'https://vlibras.gov.br',
  'https://*.vlibras.gov.br'
].join(' ');

const csp = [
  "default-src 'self'",
  `script-src ${scriptSrc}`,
  `style-src ${styleSrc}`,
  "style-src-attr 'unsafe-inline'",
  "font-src 'self' https://fonts.gstatic.com https://vlibras.gov.br https://*.vlibras.gov.br data:",
  "img-src 'self' data: https: blob: https://*.google.com https://*.google.com.br https://*.googlesyndication.com https://*.doubleclick.net https://*.adtrafficquality.google",
  "connect-src 'self' https://api.open-meteo.com https://geocoding-api.open-meteo.com https://nominatim.openstreetmap.org https://api.bigdatacloud.net https://get.geojs.io https://ipwho.is https://pagead2.googlesyndication.com https://*.googlesyndication.com https://*.google.com https://*.google.com.br https://accounts.google.com https://*.doubleclick.net https://*.googleadservices.com https://*.adtrafficquality.google https://*.gstatic.com https://adservice.google.com https://adservice.google.com.br https://*.googletagmanager.com https://static.cloudflareinsights.com https://vlibras.gov.br https://*.vlibras.gov.br",
  "frame-src 'self' https://googleads.g.doubleclick.net https://*.googlesyndication.com https://*.google.com https://*.google.com.br https://accounts.google.com https://*.doubleclick.net https://*.googleadservices.com https://*.adtrafficquality.google https://vlibras.gov.br https://*.vlibras.gov.br",
  "object-src 'none'",
  "base-uri 'self'",
  "frame-ancestors 'self'",
  "form-action 'self'"
].join('; ') + ';';

const htaccessPath = path.join(ROOT, '.htaccess');
let ht = fs.readFileSync(htaccessPath, 'utf8');
const lineRegex = /Header (?:always )?set Content-Security-Policy "[^"]*"/;
if (!lineRegex.test(ht)) {
  throw new Error('Content-Security-Policy header not found in .htaccess');
}
ht = ht.replace(lineRegex, `Header set Content-Security-Policy "${csp}"`);
fs.writeFileSync(htaccessPath, ht, 'utf8');

console.log(`✅ CSP atualizada sem 'unsafe-inline' em script-src/style-src (${scriptHashes.size} scripts, ${styleHashes.size} styles, ${handlerHashes.size} handlers, ${Buffer.byteLength(csp)} bytes).`);
