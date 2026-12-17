/**
 * Pre-deploy Integrity Validation Script: Course Catalog & Blog Listing
 * Verifies parity across courses.js, JSON caches, sitemap, Home filters, and Blog UI.
 */

const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const ROOT = path.resolve(__dirname, '..');

function readText(relPath) {
  return fs.readFileSync(path.join(ROOT, relPath), 'utf8');
}

function readJson(relPath) {
  return JSON.parse(readText(relPath));
}

function runChecks() {
  // 1. Load courses.js in simulated classic browser <script> context (no ESM export allowed)
  const coursesCode = readText('src/data/courses.js');
  assert(!/^\s*export\s+/m.test(coursesCode), 'src/data/courses.js must not contain top-level ESM export statements');

  const sandbox = { window: {}, console };
  vm.runInNewContext(coursesCode, sandbox);

  const portalData = sandbox.window.PORTAL_DATA;
  assert(portalData && Array.isArray(portalData.courses), 'window.PORTAL_DATA.courses missing');
  assert(Array.isArray(portalData.categories) && portalData.categories.length > 1, 'window.PORTAL_DATA.categories missing');
  assert(Array.isArray(portalData.providers) && portalData.providers.length > 1, 'window.PORTAL_DATA.providers missing');
  assert(Array.isArray(portalData.tracks) && portalData.tracks.length > 0, 'window.PORTAL_DATA.tracks missing');

  // Also test CommonJS require compatibility
  const cjsCourses = require(path.join(ROOT, 'src/data/courses.js'));
  assert(Array.isArray(cjsCourses.courses) && cjsCourses.courses.length === portalData.courses.length, 'CommonJS export mismatch');

  // 2. Parity across courses.js, seed_courses.json, cache_courses.json, sitemap.xml
  const seedCourses = readJson('api/seed_courses.json');
  const cacheCourses = readJson('api/cache_courses.json');
  const seedIds = new Set(seedCourses.map(c => c.id));
  const cacheIds = new Set(cacheCourses.map(c => c.id));
  const jsIds = new Set(portalData.courses.map(c => c.id));

  assert.strictEqual(jsIds.size, seedCourses.length, 'Duplicate or missing IDs between courses.js and seed_courses.json');
  assert.strictEqual(cacheIds.size, seedCourses.length, 'Duplicate or missing IDs between cache_courses.json and seed_courses.json');
  for (const id of seedIds) {
    assert(jsIds.has(id), `Missing course ID in courses.js: ${id}`);
    assert(cacheIds.has(id), `Missing course ID in cache_courses.json: ${id}`);
  }

  // Parity of description & verifiedAt across courses.js, seed_courses.json, cache_courses.json
  const jsCourseMap = new Map(portalData.courses.map(c => [c.id, c]));
  const cacheCourseMap = new Map(cacheCourses.map(c => [c.id, c]));
  for (const s of seedCourses) {
    const j = jsCourseMap.get(s.id);
    const ch = cacheCourseMap.get(s.id);
    assert.strictEqual(j.description, s.description, `Description mismatch courses.js vs seed on ${s.id}`);
    assert.strictEqual(ch.description, s.description, `Description mismatch cache vs seed on ${s.id}`);
    assert.strictEqual(j.verifiedAt || null, s.verifiedAt || null, `verifiedAt mismatch courses.js vs seed on ${s.id}`);
    assert.strictEqual(ch.verifiedAt || null, s.verifiedAt || null, `verifiedAt mismatch cache vs seed on ${s.id}`);
  }

  const sitemapXml = readText('sitemap.xml');
  const sitemapCourseIds = new Set([...sitemapXml.matchAll(/<loc>https:\/\/vocepodetudo\.com\/curso\/([^<]+)<\/loc>/g)].map(m => m[1]));
  for (const id of seedIds) {
    assert(sitemapCourseIds.has(id), `Course missing in sitemap.xml: ${id}`);
  }

  // 3. Category, provider, and track integrity
  const validCatIds = new Set(portalData.categories.map(c => c.id));
  const validProviders = new Set(portalData.providers);

  for (const course of portalData.courses) {
    assert(validCatIds.has(course.category), `Orphan course category "${course.category}" on ${course.id}`);
    assert(validProviders.has(course.provider), `Missing provider "${course.provider}" from window.PORTAL_DATA.providers`);
  }

  for (const track of portalData.tracks) {
    assert(Array.isArray(track.courses) && track.courses.length > 0, `Empty track: ${track.id}`);
    for (const cid of track.courses) {
      assert(jsIds.has(cid), `Broken course ID "${cid}" in track "${track.id}"`);
    }
  }

  // 4. Home HTML & app checks
  const indexHtml = readText('index.html');
  assert(!indexHtml.includes("selectCategoryFilter('profissionalização')"), 'Accented category slug found in index.html');
  assert(new RegExp(`id="stat-total-courses">${seedCourses.length}\\+?`).test(indexHtml), 'Hero total courses KPI out of sync in index.html');
  const freeCertCount = seedCourses.filter(c => c.hasFreeCertificate).length;
  assert(indexHtml.includes(`id="stat-free-certs">${freeCertCount} Cursos`), 'Hero free certs KPI out of sync in index.html');
  const providerCount = new Set(seedCourses.map(c => c.provider)).size;
  assert(new RegExp(`id="stat-total-providers">${providerCount}\\+?`).test(indexHtml), 'Hero provider count KPI out of sync in index.html');

  // 5. Blog integrity checks
  const blogHtml = readText('blog.html');
  const blogJs = readText('src/blog.js');
  assert(!blogHtml.includes("getElementById('blog-posts-grid')"), 'Broken #blog-posts-grid selector still in blog.html');
  assert(blogHtml.includes('id="blog-grid"'), 'Missing #blog-grid in blog.html');
  assert(blogHtml.includes('id="blog-pagination"'), 'Missing #blog-pagination in blog.html');
  assert(!blogJs.includes('onclick="window.openBlogReaderById'), 'Duplicate inline onclick on .read-post-btn still in src/blog.js');

  const seedBlog = readJson('api/seed_blog.json');
  const now = new Date();
  const publishedPosts = seedBlog.filter(p => Number(p.is_published) === 1 && (!p.created_at || new Date(p.created_at.replace(/-/g, '/')) <= now));
  const pillCats = new Set([...blogHtml.matchAll(/class="[^"]*blog-cat-btn[^"]*"[^>]*data-category="([^"]+)"/g)].map(m => m[1]));
  for (const post of publishedPosts) {
    assert(pillCats.has(post.category), `Published blog category "${post.category}" missing pill in blog.html`);
    assert(blogJs.includes(`'${post.category}':`), `Published blog category "${post.category}" missing label in src/blog.js`);
  }

  // 6. Stale course counts check across public pages
  const staleRegex = /(?:150|155|174|190|200|85)\+?\s*[Cc]ursos|\bde\s+(?:150|155|174|190|200)\s+cursos/g;
  const pagesToCheck = [
    '404.html', 'admin.html', 'artigo.php', 'como-funciona.html', 'curso.php',
    'funcionalidades.html', 'index.html', 'lgpd.html', 'midia-kit.html',
    'planos.html', 'recursos.html', 'src/app.js', 'src/blog.js', 'src/admin.js'
  ];
  for (const file of pagesToCheck) {
    const matches = readText(file).match(staleRegex);
    assert(!matches, `Stale course count strings in ${file}: ${matches ? matches.join(', ') : ''}`);
  }

  console.log(`✅ [PASS] Catalog & Blog integrity verified: ${portalData.courses.length} courses, ${freeCertCount} free certs, ${providerCount} providers, ${portalData.categories.length - 1} categories, ${portalData.tracks.length} tracks, ${publishedPosts.length} published blog posts.`);
}

runChecks();
