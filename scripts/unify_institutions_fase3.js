const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..');
const seedPath = path.join(root, 'api/seed_courses.json');
const cachePath = path.join(root, 'api/cache_courses.json');
const coursesJsPath = path.join(root, 'src/data/courses.js');
const institutionsPath = path.join(root, 'api/institutions.json');

const ALIAS_TO_CANONICAL = new Map([
  ['Escola Virtual de Governo (EV.G / Anvisa)', 'Escola Virtual de Governo (EV.G)'],
  ['Escola Virtual de Governo (EV.G / Microsoft)', 'Escola Virtual de Governo (EV.G)'],
  ['Escola Virtual de Governo (EV.G / RNP)', 'Escola Virtual de Governo (EV.G)'],
  ['Escola Virtual de Governo (EVG)', 'Escola Virtual de Governo (EV.G)'],
  ['Escola Virtual Gov', 'Escola Virtual de Governo (EV.G)'],
  ['Escola Virtual Gov (EV.G / Anvisa)', 'Escola Virtual de Governo (EV.G)'],
  ['EV.G / ENAP', 'Escola Virtual de Governo (EV.G)'],
  ['Governo Federal (EV.G / ENAP)', 'Escola Virtual de Governo (EV.G)'],

  ['FGV', 'FGV'],
  ['FGV Educação Executiva', 'FGV'],
  ['FGV Online', 'FGV'],

  ['Fundação Bradesco', 'Fundação Bradesco'],
  ['Fundação Bradesco (Escola Virtual)', 'Fundação Bradesco'],

  ['Cisco NetAcad Brasil', 'Cisco Networking Academy'],
  ['Cisco Networking Academy', 'Cisco Networking Academy'],

  ['Senar EAD', 'SENAR EaD'],
  ['SENAR EaD', 'SENAR EaD'],

  ['IFRS - MOOC', 'IFRS (Instituto Federal do RS)'],
  ['IFRS (Inst. Federal do RS)', 'IFRS (Instituto Federal do RS)'],

  ['Aprenda Mais (MEC / Rede Federal)', 'Aprenda Mais (MEC)'],
  ['MEC (Aprenda Mais)', 'Aprenda Mais (MEC)'],

  ['AWS (Amazon Web Services)', 'AWS Skill Builder'],
  ['AWS Skill Builder', 'AWS Skill Builder'],

  ['Curso em Vídeo', 'Curso em Vídeo'],
  ['Curso em Vídeo (Guanabara)', 'Curso em Vídeo'],

  ['DIO', 'DIO (Digital Innovation One)'],
  ['DIO (Digital Innovation One)', 'DIO (Digital Innovation One)'],

  ['Ensino Einstein (Instituto Albert Einstein)', 'Hospital Albert Einstein'],
  ['Hospital Albert Einstein', 'Hospital Albert Einstein'],

  ['Escola do Trabalhador 4.0 (MTE / Microsoft)', 'Escola do Trabalhador 4.0 (MTE / Microsoft)'],
  ['Escola do Trabalhador 4.0 / Microsoft', 'Escola do Trabalhador 4.0 (MTE / Microsoft)'],

  ['Google (Ateliê Digital & Cloud)', 'Google Ateliê Digital'],
  ['Google Ateliê Digital', 'Google Ateliê Digital'],

  ['Hackers do Bem (RNP / MCTI)', 'Hackers do Bem (RNP / MCTI)'],
  ['Hackers do Bem (RNP/MCTI)', 'Hackers do Bem (RNP / MCTI)'],

  ['Microsoft Learn', 'Microsoft Learn'],
  ['Microsoft Learn Brasil', 'Microsoft Learn'],

  ['Sebrae', 'Sebrae'],
  ['Sebrae Nacional', 'Sebrae'],

  ['Senac', 'Senac'],
  ['Senac - Orango', 'Senac'],

  ['SENAI / SESI', 'SENAI'],
  ['SENAI-SP', 'SENAI'],

  ['UNA-SUS', 'UNA-SUS'],
  ['UNA-SUS / Fiocruz', 'UNA-SUS'],
  ['UNA-SUS / UFMA', 'UNA-SUS']
]);

function slugifyInstitution(name) {
  return String(name || '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '');
}

const seedCourses = JSON.parse(fs.readFileSync(seedPath, 'utf8'));
const cacheCourses = JSON.parse(fs.readFileSync(cachePath, 'utf8'));

const institutionsMap = new Map();

function migrateCourse(c) {
  const originalProvider = String(c.provider || '').trim();
  const canonicalName = ALIAS_TO_CANONICAL.get(originalProvider) || originalProvider;
  const institutionId = slugifyInstitution(canonicalName);

  if (!institutionsMap.has(institutionId)) {
    institutionsMap.set(institutionId, {
      id: institutionId,
      name: canonicalName,
      aliases: new Set(),
      courseCount: 0
    });
  }
  const inst = institutionsMap.get(institutionId);
  if (originalProvider && originalProvider !== canonicalName) {
    inst.aliases.add(originalProvider);
  }
  inst.courseCount++;

  return {
    ...c,
    institutionId,
    provider: canonicalName
  };
}

const migratedSeed = seedCourses.map(migrateCourse);

// Resetar contadores antes de migrar cache apenas para não dobrar courseCount
const migratedCache = cacheCourses.map(c => {
  const originalProvider = String(c.provider || '').trim();
  const canonicalName = ALIAS_TO_CANONICAL.get(originalProvider) || originalProvider;
  const institutionId = slugifyInstitution(canonicalName);
  return {
    ...c,
    institutionId,
    provider: canonicalName
  };
});

const institutionsList = Array.from(institutionsMap.values())
  .map(inst => ({
    id: inst.id,
    name: inst.name,
    aliases: Array.from(inst.aliases).sort((a, b) => a.localeCompare(b, 'pt-BR')),
    courseCount: inst.courseCount
  }))
  .sort((a, b) => a.name.localeCompare(b.name, 'pt-BR'));

fs.writeFileSync(institutionsPath, JSON.stringify(institutionsList, null, 2) + '\n', 'utf8');
fs.writeFileSync(seedPath, JSON.stringify(migratedSeed, null, 2) + '\n', 'utf8');
fs.writeFileSync(cachePath, JSON.stringify(migratedCache, null, 2) + '\n', 'utf8');

// Atualizar src/data/courses.js mantendo cabeçalho e expondo institutions
const coursesJsRaw = fs.readFileSync(coursesJsPath, 'utf8');
const startMarker = 'const localCourses = [';
const endMarker = '\nif (typeof window !== \'undefined\') {';
const startIdx = coursesJsRaw.indexOf(startMarker);
const endIdx = coursesJsRaw.indexOf(endMarker);
if (startIdx === -1 || endIdx === -1) {
  throw new Error('Marcadores de localCourses não encontrados em src/data/courses.js');
}

const footerJs = `
const institutions = ${JSON.stringify(institutionsList, null, 2)};

if (typeof window !== 'undefined') {
  const providers = buildProviders(localCourses);
  window.localCourses = localCourses;
  window.COURSES_DATA = localCourses;
  window.PORTAL_DATA = {
    categories: categories,
    providers: providers,
    institutions: institutions,
    tracks: tracks,
    courses: localCourses
  };
}

if (typeof module !== 'undefined' && module.exports) {
  const providers = buildProviders(localCourses);
  module.exports = {
    categories: categories,
    providers: providers,
    institutions: institutions,
    tracks: tracks,
    localCourses: localCourses,
    courses: localCourses,
    COURSES: localCourses
  };
}
`;

const updatedCoursesJs =
  coursesJsRaw.slice(0, startIdx) +
  'const localCourses = ' +
  JSON.stringify(migratedSeed, null, 2) +
  ';\n' +
  footerJs;

fs.writeFileSync(coursesJsPath, updatedCoursesJs, 'utf8');

console.log(JSON.stringify({
  totalCourses: migratedSeed.length,
  freeCertCount: migratedSeed.filter(c => c.certificateStatus === 'free').length,
  uniqueInstitutions: institutionsList.length
}, null, 2));
