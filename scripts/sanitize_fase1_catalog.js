const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..');
const seedPath = path.join(root, 'api/seed_courses.json');
const cachePath = path.join(root, 'api/cache_courses.json');
const coursesJsPath = path.join(root, 'src/data/courses.js');
const detailsCachePath = path.join(root, 'api/cache_course_details.json');
const cd = require('../src/data/course_details.js');

const PAID_OPTIONAL_IDS = new Set([
  'usp-python',
  'ita-coursera-desenvolvimento-agil-padroes',
  'curso-1793380965-213',
  'unova-contas-a-pagar-e-receber',
  'unova-analise-de-balancos',
  'primecursos-contabilidade-e-financas'
]);

const NONE_IDS = new Set([
  'ingles-basico',
  'espanhol-basico',
  'planejamento-carreira',
  'formalizacao-mei',
  'infomoney-acoes-e-dividendos'
]);

function normalizeCourseCert(c) {
  const copy = { ...c };
  if (PAID_OPTIONAL_IDS.has(copy.id)) {
    copy.certificateStatus = 'paid_optional';
    copy.hasFreeCertificate = false;
    copy.certificateNote = 'Aulas gratuitas • Certificado opcional pago na plataforma';
  } else if (NONE_IDS.has(copy.id)) {
    copy.certificateStatus = 'none';
    copy.hasFreeCertificate = false;
    copy.certificateNote = 'Sem certificado (modo ouvinte gratuito)';
  } else {
    copy.certificateStatus = 'free';
    copy.hasFreeCertificate = true;
    const note = String(copy.certificateNote || '');
    if (!note || /oficial|válido pelo mec|modo ouvinte/i.test(note)) {
      copy.certificateNote = 'Certificado gratuito incluso';
    }
  }
  return copy;
}

const seedCourses = JSON.parse(fs.readFileSync(seedPath, 'utf8')).map(normalizeCourseCert);
const cacheCourses = JSON.parse(fs.readFileSync(cachePath, 'utf8')).map(normalizeCourseCert);

fs.writeFileSync(seedPath, JSON.stringify(seedCourses, null, 2) + '\n', 'utf8');
fs.writeFileSync(cachePath, JSON.stringify(cacheCourses, null, 2) + '\n', 'utf8');

// Atualizar src/data/courses.js preservando cabeçalho e rodapé
const coursesJsRaw = fs.readFileSync(coursesJsPath, 'utf8');
const startMarker = 'const localCourses = [';
const endMarker = '\nif (typeof window !== \'undefined\') {';
const startIdx = coursesJsRaw.indexOf(startMarker);
const endIdx = coursesJsRaw.indexOf(endMarker);
if (startIdx === -1 || endIdx === -1) {
  throw new Error('Marcadores de localCourses não encontrados em src/data/courses.js');
}
const updatedCoursesJs =
  coursesJsRaw.slice(0, startIdx) +
  'const localCourses = ' +
  JSON.stringify(seedCourses, null, 2) +
  ';' +
  coursesJsRaw.slice(endIdx);
fs.writeFileSync(coursesJsPath, updatedCoursesJs, 'utf8');

// Higienizar api/cache_course_details.json
const detailsMap = JSON.parse(fs.readFileSync(detailsCachePath, 'utf8'));

// Títulos de módulo conhecidos de THEMATIC_TEMPLATES / fallback antigo
const TEMPLATE_MODULE_TITLES = new Set([
  'Fundamentos de Saúde, Anatomia e Ética',
  'Avaliação, Cuidados Gerais e Biossegurança',
  'Atendimento Humanizado e Rotinas Clínicas',
  'Algoritmos, Lógica e Ambiente de Desenvolvimento',
  'Estruturas de Dados, Sintaxe e Boas Práticas',
  'Desenvolvimento de Projetos Reais e Git/GitHub',
  'Conceitos Fundamentais de Análise de Dados',
  'Tratamento de Dados, ETL e Visualização',
  'Dashboards, Inteligência de Negócios e IA Aplicada',
  'Interface, Fórmulas e Funções Essenciais',
  'Tabelas Dinâmicas, Gráficos e Relatórios',
  'Automação de Planilhas e Dashboards Executivos',
  'Diagnóstico de Mercado e Modelo de Negócios',
  'Estratégias de Vendas, Marketing e Prospecção',
  'Gestão de Clientes, Métricas e Escala',
  'Educação Financeira e Orçamento',
  'Matemática Financeira e Fluxo de Caixa',
  'Gestão de Riscos, Investimentos e Planejamento',
  'Tricologia, Tipos de Fios e Biossegurança',
  'Colorimetria, Cortes e Procedimentos Estéticos',
  'Atendimento ao Cliente e Gestão de Salão',
  'Introdução à Língua Brasileira de Sinais (Libras)',
  'Comunicação Prática e Vocabulário Cotidiano',
  'Inclusão, Acessibilidade e Atendimento ao Público',
  'Estruturas Básicas e Vocabulário Essencial',
  'Compreensão Auditiva e Leitura Instrumental',
  'Conversação Cotidiana e Inglês Corporativo',
  'Fundamentos Jurídicos e Direito Constitucional',
  'Direito Administrativo e Legislação Aplicada',
  'Interpretação de Questões e Técnicas de Prova'
]);

const VERIFIED_SPECIFIC_IDS = new Set([
  'mec-ingles-1',
  'mec-espanhol-1',
  'mec-programacao-web',
  'mec-atendimento-publico',
  'avamec-tecnologia-educacao'
]);

function isGenericOrTemplateSyllabus(id, syllabus) {
  if (!Array.isArray(syllabus) || syllabus.length === 0) return true;
  if (id.startsWith('ifrs-') || id.startsWith('aeb-') || VERIFIED_SPECIFIC_IDS.has(id)) {
    return false;
  }
  return true;
}

function sanitizeFaqsList(faqs, course) {
  const status = course.certificateStatus;
  const prov = course.provider;
  const hours = course.workloadHours || 20;
  if (!Array.isArray(faqs) || faqs.length === 0) {
    return buildCleanFaqs(course);
  }
  return faqs.map(item => {
    let q = String(item.q || '');
    let a = String(item.a || '');
    if (/como funciona o certificado/i.test(q)) {
      if (status === 'free') {
        a = `Ao concluir as atividades e atender aos critérios de avaliação na plataforma de ${prov}, o certificado gratuito de conclusão pode ser emitido diretamente por ${prov}, sem cobrança de taxa.`;
      } else if (status === 'paid_optional') {
        a = `O acesso às aulas em ${prov} é gratuito no modo ouvinte. Caso deseje emitir certificado de conclusão, a emissão é opcional e pode haver cobrança de taxa diretamente na plataforma ofertante.`;
      } else {
        a = `Este curso é oferecido em modo ouvinte gratuito para aprendizado livre, sem emissão de certificado ao final.`;
      }
    } else if (/horas complementares|válido/i.test(q)) {
      q = 'Pode contar como horas complementares na faculdade?';
      if (status === 'free') {
        a = `Cursos livres seguem a Lei nº 9.394/96 (LDB). O certificado de ${hours}h emitido por ${prov} pode ser aceito como horas complementares, mas recomendamos confirmar previamente os critérios com a sua instituição de ensino ou edital.`;
      } else if (status === 'paid_optional') {
        a = `A aceitação de horas complementares depende da emissão do certificado opcional pago na plataforma ofertante e das regras internas da sua faculdade ou edital. Consulte sua coordenação antes de solicitar a emissão.`;
      } else {
        a = `Como este curso não emite certificado (modalidade ouvinte), ele não gera comprovante formal para horas complementares.`;
      }
    } else if (/acessar as aulas|iniciar o curso/i.test(q)) {
      a = `Clique no botão de acesso nesta página para ir diretamente ao site de ${prov}, onde você realiza seu cadastro gratuito e inicia as aulas.`;
    }
    a = a
      .replace(/Certificado Digital Oficial em PDF/gi, 'Certificado Digital em PDF')
      .replace(/no Modo Ouvinte oficial/gi, 'no modo ouvinte gratuito')
      .replace(/ambiente oficial de /gi, 'site de ');
    return { q, a };
  });
}

function buildCleanFaqs(course) {
  const status = course.certificateStatus;
  const prov = course.provider;
  const hours = course.workloadHours || 20;
  const certA = status === 'free'
    ? `Ao concluir o curso e cumprir os requisitos na plataforma de ${prov}, o certificado gratuito pode ser emitido diretamente por lá.`
    : status === 'paid_optional'
      ? `As aulas são gratuitas em modo ouvinte. A emissão de certificado é opcional e cobrada diretamente pela plataforma ${prov}.`
      : `Este curso é oferecido gratuitamente para estudo em modo ouvinte, sem emissão de certificado.`;
  const accA = status === 'free'
    ? `Cursos livres são amparados pela Lei nº 9.394/96. O certificado de ${hours}h pode ser aceito como horas complementares; confirme previamente com sua instituição de ensino.`
    : status === 'paid_optional'
      ? `Somente o certificado opcional (pago na plataforma ofertante) pode eventualmente ser submetido para horas complementares, conforme regras da sua instituição.`
      : `Este curso não emite certificado, não sendo aplicável para comprovação de horas complementares.`;
  return [
    {
      q: `O curso "${course.title}" tem aulas gratuitas?`,
      a: `Sim. O acesso às aulas ofertadas por ${prov} é gratuito, sem mensalidade.`
    },
    {
      q: `Como funciona o certificado deste curso?`,
      a: certA
    },
    {
      q: `Pode contar como horas complementares na faculdade?`,
      a: accA
    },
    {
      q: `Como faço para acessar as aulas?`,
      a: `Clique no botão de acesso desta página para abrir o curso diretamente no site de ${prov}.`
    }
  ];
}

let verifiedCount = 0;
let clearedCount = 0;

for (const course of seedCourses) {
  const existing = detailsMap[course.id] || {};
  let syllabus = existing.syllabus || [];
  let hasVerifiedSyllabus = false;

  if (course.id === 'avamec-tecnologia-educacao' && isGenericOrTemplateSyllabus(course.id, syllabus)) {
    const specificAvamec = cd.getCourseExpandedDetails({ ...course, id: 'avamec-tecnologia-educação' });
    if (specificAvamec && Array.isArray(specificAvamec.syllabus) && specificAvamec.syllabus.length > 0) {
      syllabus = specificAvamec.syllabus;
      hasVerifiedSyllabus = true;
    }
  } else if (!isGenericOrTemplateSyllabus(course.id, syllabus)) {
    hasVerifiedSyllabus = true;
  }

  if (hasVerifiedSyllabus) {
    verifiedCount++;
  } else {
    syllabus = [];
    clearedCount++;
  }

  // Sanitizar outcomes: se não há ementa real conferida, não herdar outcomes de templates antigos
  let outcomes = hasVerifiedSyllabus && Array.isArray(existing.learningOutcomes) ? existing.learningOutcomes : [];
  if (course.certificateStatus !== 'free') {
    outcomes = outcomes.filter(o => !/certifica/i.test(String(o)));
  } else {
    outcomes = outcomes.map(o => String(o).replace(/por instituição oficial/gi, `por ${course.provider}`));
  }

  // Sanitizar ATS keywords
  let atsKeywords = Array.isArray(existing.resumeTips?.atsKeywords) ? existing.resumeTips.atsKeywords : [course.title, course.provider, course.categoryName || course.category, `${course.workloadHours || 20}h`];
  atsKeywords = atsKeywords
    .map(k => {
      const s = String(k);
      if (/^certificado oficial$/i.test(s)) {
        return course.certificateStatus === 'free' ? 'Certificado de Conclusão' : '';
      }
      return s;
    })
    .filter(Boolean);

  // Sanitizar FAQ (suportando tanto faqs quanto faq legado)
  const rawFaqs = Array.isArray(existing.faqs) && existing.faqs.length > 0
    ? existing.faqs
    : (Array.isArray(existing.faq) && existing.faq.length > 0 ? existing.faq : []);
  const cleanFaqs = sanitizeFaqsList(rawFaqs, course);

  const provProfile = existing.providerProfile || {
    name: course.provider,
    description: `${course.provider} disponibiliza conteúdos educacionais gratuitos online.`,
    badge: 'Instituição Ofertante',
    website: course.url
  };
  if (/instituição oficial parceira/i.test(String(provProfile.badge || ''))) {
    provProfile.badge = 'Instituição Ofertante';
  }

  detailsMap[course.id] = {
    ...existing,
    hasVerifiedSyllabus,
    syllabus,
    learningOutcomes: outcomes,
    passingScore: course.certificateStatus === 'none' ? '' : (existing.passingScore || '60%'),
    minEducation: existing.minEducation || 'Ensino Fundamental II ou Médio em andamento',
    targetAudience: existing.targetAudience || `Estudantes e profissionais interessados em ${course.title}.`,
    certification: {
      status: course.certificateStatus,
      hasFreeCertificate: course.hasFreeCertificate,
      note: course.certificateNote,
      legalBasis: 'Lei Federal nº 9.394/1996 (LDB) e Decreto nº 5.154/2004'
    },
    resumeTips: {
      ...(existing.resumeTips || {}),
      formattedText: `• ${course.title} — ${course.provider} (${course.workloadHours || 20}h)`,
      atsKeywords: Array.from(new Set(atsKeywords)).slice(0, 7)
    },
    providerProfile: provProfile,
    faqs: cleanFaqs
  };
  delete detailsMap[course.id].faq;
}

fs.writeFileSync(detailsCachePath, JSON.stringify(detailsMap, null, 2) + '\n', 'utf8');

console.log(JSON.stringify({
  totalCourses: seedCourses.length,
  certCounts: {
    free: seedCourses.filter(c => c.certificateStatus === 'free').length,
    paid_optional: seedCourses.filter(c => c.certificateStatus === 'paid_optional').length,
    none: seedCourses.filter(c => c.certificateStatus === 'none').length
  },
  verifiedSyllabus: verifiedCount,
  clearedGenericSyllabus: clearedCount
}, null, 2));
