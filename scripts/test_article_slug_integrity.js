const fs = require('fs');
const path = require('path');
const http = require('http');
const https = require('https');
const { spawn } = require('child_process');

const ROOT = path.resolve(__dirname, '..');
const IS_LIVE = process.argv.includes('--live');
const LOCAL_PORT = 8789;
const BASE_URL = IS_LIVE ? 'https://vocepodetudo.com' : `http://127.0.0.1:${LOCAL_PORT}`;

let passed = 0;
let failed = 0;

function assert(cond, msg) {
  if (cond) {
    console.log(`✅ [PASS] ${msg}`);
    passed++;
  } else {
    console.error(`❌ [FAIL] ${msg}`);
    failed++;
  }
}

function httpGet(urlStr) {
  return new Promise((resolve, reject) => {
    const mod = urlStr.startsWith('https') ? https : http;
    const req = mod.get(urlStr, {
      headers: { 'User-Agent': 'curl/8.0 IntegrityTestBot' }
    }, (res) => {
      let body = '';
      res.on('data', c => body += c);
      res.on('end', () => resolve({ status: res.statusCode, headers: res.headers, body }));
    });
    req.on('error', reject);
    req.setTimeout(15000, () => req.destroy(new Error('Timeout')));
  });
}

function checkCatalogAndHtmlStatic() {
  console.log('\n=== 1. AUDITORIA ESTÁTICA DE CATÁLOGO, SLUGS E LINKS HTML ===');
  const cache = JSON.parse(fs.readFileSync(path.join(ROOT, 'api/cache_blog.json'), 'utf8'));
  const seed = JSON.parse(fs.readFileSync(path.join(ROOT, 'api/seed_blog.json'), 'utf8'));
  assert(cache.length === seed.length, `cache_blog.json (${cache.length}) e seed_blog.json (${seed.length}) têm mesma quantidade`);

  let syncDiffs = 0;
  for (let i = 0; i < cache.length; i++) {
    if (cache[i].id !== seed[i].id || cache[i].slug !== seed[i].slug || cache[i].title !== seed[i].title) syncDiffs++;
  }
  assert(syncDiffs === 0, `cache_blog.json e seed_blog.json sincronizados sem divergências (${syncDiffs})`);

  const slugMap = new Map();
  const badFormat = [];
  const zeroOverlap = [];
  const stop = new Set(['para','como','com','sem','dos','das','nos','nas','que','por','uma','uns','mais','nao','em','de','do','da','2026','guia','completo','voce','pode','tudo','seu','sua','seus','suas','sobre','entre','qual','quais']);
  const norm = s => String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, ' ').trim().split(/\s+/).filter(w => w.length >= 3 && !stop.has(w));

  for (const p of cache) {
    slugMap.set(p.slug, (slugMap.get(p.slug) || 0) + 1);
    if (!/^[a-z0-9-]+$/.test(p.slug)) badFormat.push(p.id);
    const sw = norm(p.slug);
    const tw = new Set(norm(p.title));
    if (sw.length >= 2 && tw.size > 0) {
      const matched = sw.filter(w => tw.has(w)).length;
      if (matched === 0) zeroOverlap.push({ id: p.id, slug: p.slug, title: p.title });
    }
  }

  const dups = [...slugMap.entries()].filter(([, c]) => c > 1);
  assert(dups.length === 0, `Zero slugs duplicados no catálogo (encontrados: ${dups.length})`);
  assert(badFormat.length === 0, `Todos os slugs seguem ^[a-z0-9-]+$ (inválidos: ${badFormat.length})`);
  assert(zeroOverlap.length === 0, `Zero inconsistências severas slug↔título (encontradas: ${zeroOverlap.length})`);

  // Verificar links de artigos em páginas HTML públicas
  const nowStr = new Date().toLocaleString('sv-SE', { timeZone: 'America/Sao_Paulo' }).replace('T', ' ');
  const postBySlug = new Map(cache.map(p => [p.slug, p]));
  const brokenHtmlLinks = [];
  for (const f of fs.readdirSync(ROOT).filter(x => x.endsWith('.html'))) {
    const txt = fs.readFileSync(path.join(ROOT, f), 'utf8');
    for (const m of txt.matchAll(/href=["']([^"']*(?:\/artigo\/|\?artigo=)[^"']*)["']/gi)) {
      const slug = m[1].split(/\/artigo\/|\?artigo=/)[1]?.split(/[?#]/)[0];
      if (!slug || slug === '...') continue;
      const post = postBySlug.get(slug);
      if (!post || Number(post.is_published) !== 1 || post.created_at > nowStr) {
        brokenHtmlLinks.push({ file: f, href: m[1], status: post ? `scheduled (${post.created_at})` : 'missing' });
      }
    }
  }
  assert(brokenHtmlLinks.length === 0, `Todos os links para artigos em HTMLs existem e estão publicados (quebrados: ${JSON.stringify(brokenHtmlLinks)})`);

  // Verificar sitemap.xml e rss.xml estáticos
  const smXml = fs.readFileSync(path.join(ROOT, 'sitemap.xml'), 'utf8');
  const rssXml = fs.readFileSync(path.join(ROOT, 'rss.xml'), 'utf8');
  assert(!smXml.includes('soft-skills-vs-hard-skills-mercado-de-trabalho'), 'sitemap.xml estático não contém slug antigo incorreto do ID 6');
  assert(!rssXml.includes('soft-skills-vs-hard-skills-mercado-de-trabalho'), 'rss.xml estático não contém slug antigo incorreto do ID 6');
  assert(smXml.includes('como-passar-em-processos-seletivos-de-jovem-aprendiz-passo-a-passo'), 'sitemap.xml estático contém novo slug do ID 6');
  assert(smXml.includes('os-10-melhores-cursos-gratuitos-com-certificado-oficial-2026'), 'sitemap.xml estático contém novo slug do ID 5');
}

async function runHttpTests() {
  console.log(`\n=== 2. TESTES HTTP DE ROTAS, REDIRECTS 301 E COERÇÃO SQL (${BASE_URL}) ===`);
  const pathPrefix = IS_LIVE ? '/artigo/' : '/artigo.php?slug=';

  // 1. ID 6 com slug corrigido -> 200 e conteúdo Jovem Aprendiz
  const r6 = await httpGet(`${BASE_URL}${pathPrefix}como-passar-em-processos-seletivos-de-jovem-aprendiz-passo-a-passo`);
  assert(r6.status === 200, `ID 6 novo slug retorna HTTP 200 (obteve ${r6.status})`);
  assert(r6.body.includes('Como Passar no Processo Seletivo de Jovem Aprendiz 2026'), 'ID 6 exibe título correto');
  assert(r6.body.includes('https://vocepodetudo.com/artigo/como-passar-em-processos-seletivos-de-jovem-aprendiz-passo-a-passo'), 'ID 6 possui canonical correta');
  assert(r6.body.includes('"@type": "BlogPosting"'), 'ID 6 usa Schema.org BlogPosting');
  assert(!r6.body.includes('Primeiro_emprego'), 'Categoria Primeiro Emprego está formatada (sem underscore cru)');

  // 2. ID 5 com slug corrigido -> 200 e conteúdo 10 Cursos Gratuitos
  const r5 = await httpGet(`${BASE_URL}${pathPrefix}os-10-melhores-cursos-gratuitos-com-certificado-oficial-2026`);
  assert(r5.status === 200, `ID 5 novo slug retorna HTTP 200 (obteve ${r5.status})`);
  assert(r5.body.includes('Os 10 Cursos Gratuitos com Certificado Oficial Mais Valorizados pelas Empresas em 2026'), 'ID 5 exibe título correto');

  // 3. Redirecionamentos 301 dos slugs antigos
  const rOld6 = await httpGet(`${BASE_URL}${pathPrefix}soft-skills-vs-hard-skills-mercado-de-trabalho`);
  assert(rOld6.status === 301, `Slug antigo do ID 6 (soft-skills-vs-hard-skills...) retorna HTTP 301 (obteve ${rOld6.status})`);
  assert(String(rOld6.headers.location || '').endsWith('/artigo/soft-skills-12-habilidades-comportamentais-mais-valorizadas'), `301 de soft-skills aponta para artigo de Soft Skills (Location: ${rOld6.headers.location})`);

  const rOld5 = await httpGet(`${BASE_URL}${pathPrefix}transicao-de-carreira-tecnologia-gratuita`);
  assert(rOld5.status === 301, `Slug antigo do ID 5 (transicao-de-carreira...) retorna HTTP 301 (obteve ${rOld5.status})`);
  assert(String(rOld5.headers.location || '').endsWith('/artigo/os-10-melhores-cursos-gratuitos-com-certificado-oficial-2026'), `301 do ID 5 aponta para novo slug do ID 5 (Location: ${rOld5.headers.location})`);

  // 4. Bloqueio de coerção numérica SQL (slugs iniciados por dígito que não existem -> 404)
  for (const fakeSlug of ['10-qualquer-coisa-inexistente', '6-teste-coercao-sql', '5-nao-existe']) {
    const rFake = await httpGet(`${BASE_URL}${pathPrefix}${fakeSlug}`);
    assert(rFake.status === 404, `Slug inexistente iniciado por dígito (${fakeSlug}) retorna HTTP 404 (obteve ${rFake.status})`);
  }

  // 5. Slug legítimo iniciado por dígito (ID 3) -> 200 com conteúdo exato
  const rDigitValid = await httpGet(`${BASE_URL}${pathPrefix}10-perguntas-entrevistas-metodo-star`);
  assert(rDigitValid.status === 200 && rDigitValid.body.includes('10 Perguntas Mais Comuns em Entrevistas'), 'Slug válido iniciado por dígito (10-perguntas-...) resolve corretamente');

  // 6. Acesso direto por ID numérico publicado -> 301 para slug canônico
  const rNumId = await httpGet(`${BASE_URL}${pathPrefix}6`);
  assert(rNumId.status === 301 && String(rNumId.headers.location || '').includes('como-passar-em-processos-seletivos-de-jovem-aprendiz-passo-a-passo'), `ID numérico publicado (/artigo/6) redireciona 301 para slug canônico (status=${rNumId.status}, loc=${rNumId.headers.location})`);

  // 7. Artigo agendado futuro por slug e por ID -> 404 (sem vazamento)
  const cache = JSON.parse(fs.readFileSync(path.join(ROOT, 'api/cache_blog.json'), 'utf8'));
  const sched = cache.find(p => p.created_at > '2026-12-20 00:00:00');
  if (sched) {
    const rSchedSlug = await httpGet(`${BASE_URL}${pathPrefix}${sched.slug}`);
    const rSchedId = await httpGet(`${BASE_URL}${pathPrefix}${sched.id}`);
    assert(rSchedSlug.status === 404, `Artigo futuro (${sched.slug}) permanece bloqueado com HTTP 404`);
    assert(rSchedId.status === 404, `Artigo futuro por ID (${sched.id}) permanece bloqueado com HTTP 404`);
  }

  // 8. Live-only .htaccess checks (/blog/{slug} -> 301, ?artigo= -> 301, ?post= -> 301, sitemap.xml & rss.xml)
  if (IS_LIVE) {
    const rBlogAlt = await httpGet(`${BASE_URL}/blog/como-passar-em-processos-seletivos-de-jovem-aprendiz-passo-a-passo`);
    assert(rBlogAlt.status === 301 && String(rBlogAlt.headers.location || '').endsWith('/artigo/como-passar-em-processos-seletivos-de-jovem-aprendiz-passo-a-passo'), `/blog/{slug} redireciona 301 para /artigo/{slug} (status=${rBlogAlt.status})`);

    const rPostQ = await httpGet(`${BASE_URL}/blog.html?post=como-passar-em-processos-seletivos-de-jovem-aprendiz-passo-a-passo`);
    assert(rPostQ.status === 301 && String(rPostQ.headers.location || '').endsWith('/artigo/como-passar-em-processos-seletivos-de-jovem-aprendiz-passo-a-passo'), `/blog.html?post=... redireciona 301 para /artigo/{slug} (status=${rPostQ.status})`);

    const rSm = await httpGet(`${BASE_URL}/sitemap.xml`);
    assert(rSm.status === 200 && !rSm.body.includes('soft-skills-vs-hard-skills-mercado-de-trabalho') && rSm.body.includes('como-passar-em-processos-seletivos-de-jovem-aprendiz-passo-a-passo'), 'sitemap.xml em produção atualizado com novo slug');

    const rRss = await httpGet(`${BASE_URL}/rss.xml`);
    assert(rRss.status === 200 && !rRss.body.includes('soft-skills-vs-hard-skills-mercado-de-trabalho') && rRss.body.includes('como-passar-em-processos-seletivos-de-jovem-aprendiz-passo-a-passo'), 'rss.xml em produção atualizado com novo slug');

    const rApi = await httpGet(`${BASE_URL}/api/blog.php?action=list&limit=500`);
    const apiJson = JSON.parse(rApi.body);
    const id6 = (apiJson.posts || []).find(p => Number(p.id) === 6);
    const id5 = (apiJson.posts || []).find(p => Number(p.id) === 5);
    assert(id6 && id6.slug === 'como-passar-em-processos-seletivos-de-jovem-aprendiz-passo-a-passo', 'MySQL via API confirma slug corrigido no ID 6');
    assert(id5 && id5.slug === 'os-10-melhores-cursos-gratuitos-com-certificado-oficial-2026', 'MySQL via API confirma slug corrigido no ID 5');
  }
}

async function main() {
  checkCatalogAndHtmlStatic();
  let phpProc = null;
  try {
    if (!IS_LIVE) {
      phpProc = spawn('php', ['-S', `127.0.0.1:${LOCAL_PORT}`, '-t', ROOT], { stdio: 'ignore' });
      await new Promise(r => setTimeout(r, 1200));
    }
    await runHttpTests();
  } finally {
    if (phpProc) phpProc.kill();
  }

  console.log(`\n=== RESUMO: ${passed} passou | ${failed} falhou ===`);
  process.exit(failed > 0 ? 1 : 0);
}

main().catch(err => {
  console.error('Erro fatal nos testes:', err);
  process.exit(1);
});
