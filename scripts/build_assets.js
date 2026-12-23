const fs = require('fs');
const path = require('path');
const esbuild = require('esbuild');
const lucide = require('lucide');

const rootDir = path.resolve(__dirname, '..');

function toPascalCase(kebab) {
  return String(kebab)
    .split('-')
    .filter(Boolean)
    .map(part => part.charAt(0).toUpperCase() + part.slice(1))
    .join('');
}

function collectHomeIconNames() {
  const names = new Set([
    'book-open', 'award', 'check', 'copy', 'sun', 'moon', 'chevron-up', 'chevron-down',
    'arrow-right', 'share-2', 'heart', 'volume-2', 'volume-x', 'clock', 'layers',
    'shield-check', 'external-link', 'x', 'menu', 'search', 'bell', 'sparkles', 'star',
    'filter', 'briefcase', 'map-pin', 'building-2', 'wifi', 'accessibility',
    'check-circle-2', 'gift', 'target', 'mic', 'calculator', 'graduation-cap',
    'download', 'handshake', 'user', 'log-out', 'compass', 'link', 'info',
    'alert-triangle', 'alert-circle', 'file-text', 'calendar', 'code', 'cpu',
    'database', 'globe', 'bar-chart-2', 'bar-chart-3', 'trending-up', 'dollar-sign',
    'stethoscope', 'scale', 'sprout', 'palette', 'languages', 'wrench', 'users',
    'flame', 'zap', 'rocket', 'help-circle', 'mail', 'message-circle', 'eye',
    'eye-off', 'type', 'contrast', 'rotate-ccw', 'sliders', 'list', 'layout-grid',
    'folder', 'tag', 'bookmark', 'play', 'pause', 'lock', 'unlock', 'shield', 'shield-alert',
    'trash-2', 'plus', 'minus', 'arrow-up', 'arrow-left', 'refresh-cw'
  ]);

  const filesToScan = [
    'index.html',
    'aluno.html',
    'src/app.js',
    'src/aluno.js',
    'src/data/courses.js',
    'src/data/course_details.js',
    'scripts/prerender_home_catalog.js'
  ];

  for (const rel of filesToScan) {
    const full = path.join(rootDir, rel);
    if (!fs.existsSync(full)) continue;
    const text = fs.readFileSync(full, 'utf8');

    // data-lucide="nome-do-icone"
    for (const m of text.matchAll(/data-lucide=["']([a-z0-9-]+)["']/g)) {
      names.add(m[1]);
    }
    // icon: 'nome-do-icone' (categorias e metadados)
    for (const m of text.matchAll(/\bicon:\s*["']([a-z0-9-]+)["']/g)) {
      names.add(m[1]);
    }
    // { icon: '...', ... } ou icon = '...'
    for (const m of text.matchAll(/return\s+\{\s*icon:\s*["']([a-z0-9-]+)["']/g)) {
      names.add(m[1]);
    }
  }

  return Array.from(names).sort();
}

function buildLucideBundle() {
  const iconNames = collectHomeIconNames();
  const iconsMap = {};
  const missing = [];

  for (const kebab of iconNames) {
    const pascal = toPascalCase(kebab);
    const nodes = (lucide.icons && lucide.icons[pascal]) || lucide[pascal];
    if (Array.isArray(nodes)) {
      iconsMap[kebab] = nodes;
    } else {
      missing.push(kebab);
    }
  }

  const runtimeSource = `
(function (global) {
  'use strict';
  var ICONS = ${JSON.stringify(iconsMap)};
  var SVG_NS = 'http://www.w3.org/2000/svg';

  function createSvgElement(name, attrs, children) {
    var svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('xmlns', SVG_NS);
    svg.setAttribute('width', '24');
    svg.setAttribute('height', '24');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');

    if (attrs) {
      for (var i = 0; i < attrs.length; i++) {
        var a = attrs[i];
        if (a.name === 'class') {
          svg.setAttribute('class', ('lucide lucide-' + name + ' ' + a.value).trim());
        } else {
          svg.setAttribute(a.name, a.value);
        }
      }
      if (!svg.getAttribute('class')) {
        svg.setAttribute('class', 'lucide lucide-' + name);
      }
    }

    for (var j = 0; j < children.length; j++) {
      var item = children[j];
      var el = document.createElementNS(SVG_NS, item[0]);
      var itemAttrs = item[1] || {};
      var keys = Object.keys(itemAttrs);
      for (var k = 0; k < keys.length; k++) {
        el.setAttribute(keys[k], String(itemAttrs[keys[k]]));
      }
      svg.appendChild(el);
    }
    return svg;
  }

  function createIcons(options) {
    var root = (options && options.root) ? options.root : document;
    if (!root || !root.querySelectorAll) return;
    var nodes = root.querySelectorAll('[data-lucide]');
    for (var i = 0; i < nodes.length; i++) {
      var el = nodes[i];
      var name = el.getAttribute('data-lucide');
      if (!name || !ICONS[name]) continue;
      if (el.tagName && el.tagName.toLowerCase() === 'svg') continue;
      var svg = createSvgElement(name, el.attributes, ICONS[name]);
      if (el.parentNode) {
        el.parentNode.replaceChild(svg, el);
      }
    }
  }

  global.lucide = {
    icons: ICONS,
    createIcons: createIcons
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { createIcons(); });
  } else {
    createIcons();
  }
})(typeof window !== 'undefined' ? window : this);
`;

  const result = esbuild.transformSync(runtimeSource, {
    minify: true,
    target: 'es2020',
    legalComments: 'none'
  });

  const outPath = path.join(rootDir, 'src', 'lucide-home.min.js');
  fs.writeFileSync(outPath, result.code, 'utf8');
  console.log(
    `[lucide-home] ${Object.keys(iconsMap).length} ícones empacotados -> src/lucide-home.min.js (${Buffer.byteLength(result.code)} bytes)`
  );
  if (missing.length > 0) {
    console.warn(`[lucide-home] Ícones não encontrados no pacote lucide (${missing.length}): ${missing.join(', ')}`);
  }
}

function minifyFile(relInput, relOutput, loader) {
  const inPath = path.join(rootDir, relInput);
  const outPath = path.join(rootDir, relOutput);
  const raw = fs.readFileSync(inPath, 'utf8');
  const res = esbuild.transformSync(raw, {
    loader,
    minify: true,
    target: loader === 'js' ? 'es2020' : undefined,
    legalComments: 'none'
  });
  fs.writeFileSync(outPath, res.code, 'utf8');
  const inSize = Buffer.byteLength(raw);
  const outSize = Buffer.byteLength(res.code);
  const savedPct = (((inSize - outSize) / inSize) * 100).toFixed(1);
  console.log(`[minify] ${relInput} (${inSize} B) -> ${relOutput} (${outSize} B) [-${savedPct}%]`);
}

function main() {
  buildLucideBundle();
  minifyFile('src/app.js', 'src/app.min.js', 'js');
  minifyFile('src/aluno.js', 'src/aluno.min.js', 'js');
  minifyFile('src/style.css', 'src/style.min.css', 'css');
  minifyFile('src/data/courses.js', 'src/data/courses.min.js', 'js');
  minifyFile('src/data/course_details.js', 'src/data/course_details.min.js', 'js');
}

main();
