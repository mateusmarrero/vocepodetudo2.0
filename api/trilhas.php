<?php
/**
 * api/trilhas.php - Definição canônica das Trilhas Guiadas por Objetivo
 * Portal Você Pode Tudo — vocepodetudo.com
 *
 * Regra absoluta: nenhum curso, carga horária, instituição ou condição de certificado
 * é inventado aqui. Todos os dados são resolvidos em tempo de execução a partir de
 * api/cache_courses.json (com fallback em api/seed_courses.json) e api/cache_blog.json.
 */

declare(strict_types=1);

/**
 * Retorna a lista completa das 6 trilhas aprovadas.
 */
function vptGetTracksCatalog(): array
{
    return [
        'primeiro-emprego' => [
            'slug' => 'primeiro-emprego',
            'published' => true,
            'title' => 'Trilha Primeiro Emprego e Entrada no Mercado',
            'shortTitle' => 'Primeiro Emprego',
            'subtitle' => 'Do computador básico à entrevista de emprego, em ordem lógica para conquistar sua primeira oportunidade formal.',
            'objective' => 'Ideal para jovens, estudantes ou quem busca a primeira vaga formal e precisa dominar informática básica, montar um currículo compatível com filtros ATS, estruturar o LinkedIn e se preparar para entrevistas.',
            'audience' => 'Jovens, estudantes e candidatos em busca da primeira oportunidade formal',
            'badge' => 'Iniciante',
            'icon' => 'briefcase',
            'courseIds' => [
                'windows-basico',
                'word-basico',
                'curriculo-ats',
                'linkedin-profissional',
                'preparacao-entrevistas',
            ],
            'stepReasons' => [
                'windows-basico' => 'Passo 1: domine o uso do computador, arquivos e pastas no dia a dia de trabalho.',
                'word-basico' => 'Passo 2: aprenda a redigir e formatar documentos profissionais e textos sem erros.',
                'curriculo-ats' => 'Passo 3: transforme seus conhecimentos em um currículo legível para recrutadores e sistemas ATS.',
                'linkedin-profissional' => 'Passo 4: crie um perfil estratégico para ser encontrado por empresas e vagas.',
                'preparacao-entrevistas' => 'Passo 5: treine postura, respostas e segurança para mandar bem na entrevista.',
            ],
            'closingTools' => [
                [
                    'title' => 'Criador de Currículo ATS',
                    'description' => 'Monte seu currículo gratuito já estruturado para sistemas de triagem.',
                    'url' => '/curriculo',
                    'cta' => 'Criar meu currículo',
                    'icon' => 'file-text',
                ],
                [
                    'title' => 'Simulador de Entrevista STAR',
                    'description' => 'Pratique respostas estruturadas para as perguntas mais comuns de RH.',
                    'url' => '/simulador-entrevista',
                    'cta' => 'Treinar entrevista',
                    'icon' => 'mic',
                ],
                [
                    'title' => 'Mural de Vagas Atualizado',
                    'description' => 'Confira oportunidades de Jovem Aprendiz, estágio e primeiro emprego.',
                    'url' => '/vagas',
                    'cta' => 'Ver vagas abertas',
                    'icon' => 'briefcase',
                ],
            ],
            'blogSlugs' => [
                'como-montar-curriculo-sem-experiencia-ats',
                'primeiro-emprego-jovem-aprendiz-guia-completo',
                '10-perguntas-entrevistas-metodo-star',
            ],
        ],

        'tecnologia-do-zero' => [
            'slug' => 'tecnologia-do-zero',
            'published' => true,
            'title' => 'Trilha Tecnologia e Programação do Zero',
            'shortTitle' => 'TI do Zero',
            'subtitle' => 'Construa base sólida em lógica, Git e GitHub, desenvolvimento web e programação em Python.',
            'objective' => 'Pensada para iniciantes absolutos que querem entrar na área de tecnologia passo a passo, aprendendo lógica de programação, versionamento de código, HTML/CSS, JavaScript e Python.',
            'audience' => 'Iniciantes absolutos interessados em programação e tecnologia',
            'badge' => 'Iniciante',
            'icon' => 'code-2',
            'courseIds' => [
                'fb-logica',
                'git-github',
                'html-css',
                'cv-javascript',
                'cv-python3',
            ],
            'stepReasons' => [
                'fb-logica' => 'Passo 1: entenda raciocínio lógico, variáveis, condições e laços antes de escolher uma linguagem.',
                'git-github' => 'Passo 2: aprenda a salvar versões do seu código e publicar projetos em portfólio.',
                'html-css' => 'Passo 3: construa suas primeiras páginas web estruturadas e responsivas.',
                'cv-javascript' => 'Passo 4: dê interatividade às páginas web com JavaScript moderno.',
                'cv-python3' => 'Passo 5: consolide sua base de programação com uma das linguagens mais usadas do mercado.',
            ],
            'closingTools' => [
                [
                    'title' => 'Criador de Currículo ATS',
                    'description' => 'Liste seus projetos, GitHub e cursos técnicos em um currículo objetivo.',
                    'url' => '/curriculo',
                    'cta' => 'Montar currículo tech',
                    'icon' => 'file-text',
                ],
                [
                    'title' => 'Mural de Vagas em Tecnologia',
                    'description' => 'Acompanhe vagas de estágio, suporte e desenvolvimento júnior.',
                    'url' => '/vagas',
                    'cta' => 'Explorar vagas',
                    'icon' => 'briefcase',
                ],
                [
                    'title' => 'Simulador de Entrevista STAR',
                    'description' => 'Treine como explicar projetos e desafios técnicos ao recrutador.',
                    'url' => '/simulador-entrevista',
                    'cta' => 'Praticar entrevista',
                    'icon' => 'mic',
                ],
            ],
            'blogSlugs' => [
                'seguranca-digital-como-proteger-seus-dados-e-dispositivos',
                'inteligencia-artificial-10-ferramentas-gratuitas-produtividade',
                'os-10-melhores-cursos-gratuitos-com-certificado-oficial-2026',
            ],
        ],

        'administracao-e-gestao' => [
            'slug' => 'administracao-e-gestao',
            'published' => true,
            'title' => 'Trilha Administração, Escritório e Gestão',
            'shortTitle' => 'Administração e Gestão',
            'subtitle' => 'Da base administrativa e planilhas no Excel até gestão do tempo e projetos.',
            'objective' => 'Voltada para quem busca vagas de auxiliar ou assistente administrativo, escritório, backoffice e coordenação inicial, unindo fundamentos de gestão, Excel e organização de projetos.',
            'audience' => 'Candidatos a vagas administrativas, escritório e coordenação inicial',
            'badge' => 'Iniciante a Intermediário',
            'icon' => 'building-2',
            'courseIds' => [
                'administracao-fgv',
                'excel-basico',
                'evg-gestao-tempo',
                'gestao-projetos-fgv',
            ],
            'stepReasons' => [
                'administracao-fgv' => 'Passo 1: compreenda processos organizacionais, funções administrativas e rotina empresarial.',
                'excel-basico' => 'Passo 2: domine planilhas, fórmulas e gráficos exigidos na maioria das vagas de escritório.',
                'evg-gestao-tempo' => 'Passo 3: organize prioridades, prazos e produtividade no ambiente corporativo.',
                'gestao-projetos-fgv' => 'Passo 4: dê o próximo passo aprendendo a planejar e acompanhar projetos.',
            ],
            'closingTools' => [
                [
                    'title' => 'Criador de Currículo ATS',
                    'description' => 'Destaque seus conhecimentos em Excel, rotinas administrativas e gestão.',
                    'url' => '/curriculo',
                    'cta' => 'Criar currículo',
                    'icon' => 'file-text',
                ],
                [
                    'title' => 'Calculadora Trabalhista CLT',
                    'description' => 'Simule salário líquido, férias, 13º e rescisão com transparência.',
                    'url' => '/calculadora-trabalhista',
                    'cta' => 'Abrir calculadoras',
                    'icon' => 'calculator',
                ],
                [
                    'title' => 'Mural de Vagas Atualizado',
                    'description' => 'Veja vagas abertas para assistente e auxiliar administrativo.',
                    'url' => '/vagas',
                    'cta' => 'Ver vagas',
                    'icon' => 'briefcase',
                ],
            ],
            'blogSlugs' => [
                'excel-do-zero-por-onde-comecar-e-onde-aprender-gratuitamente',
                'habilidades-mais-pedidas-nas-empresas-em-2026',
                'soft-skills-12-habilidades-comportamentais-mais-valorizadas',
            ],
        ],

        'atendimento-e-vendas' => [
            'slug' => 'atendimento-e-vendas',
            'published' => true,
            'title' => 'Trilha Atendimento ao Cliente e Vendas',
            'shortTitle' => 'Atendimento e Vendas',
            'subtitle' => 'Comunicação, técnicas de vendas, direitos do consumidor, redes sociais e sucesso do cliente.',
            'objective' => 'Para quem quer atuar no comércio, varejo, recepção, SAC ou vendas digitais, indo da comunicação inicial ao relacionamento pós-venda e Customer Success.',
            'audience' => 'Profissionais de comércio, varejo, recepção, SAC e vendas',
            'badge' => 'Iniciante a Intermediário',
            'icon' => 'shopping-bag',
            'courseIds' => [
                'ifrs-comunicacao-e-atendimento-ao-cliente',
                'vendas-atendimento',
                'fgv-relacoes-de-consumo-cdc',
                'orango-vender-redes',
                'sebrae-customer-success',
            ],
            'stepReasons' => [
                'ifrs-comunicacao-e-atendimento-ao-cliente' => 'Passo 1: aperfeiçoe clareza, escuta ativa e postura no atendimento.',
                'vendas-atendimento' => 'Passo 2: aprenda abordagem comercial e condução do cliente até a decisão.',
                'fgv-relacoes-de-consumo-cdc' => 'Passo 3: conheça o Código de Defesa do Consumidor para atender com segurança.',
                'orango-vender-redes' => 'Passo 4: amplie suas vendas usando canais digitais e redes sociais.',
                'sebrae-customer-success' => 'Passo 5: avance para fidelização e sucesso do cliente no pós-venda.',
            ],
            'closingTools' => [
                [
                    'title' => 'Simulador de Entrevista STAR',
                    'description' => 'Pratique exemplos reais de atendimento difícil e metas batidas.',
                    'url' => '/simulador-entrevista',
                    'cta' => 'Treinar entrevista',
                    'icon' => 'mic',
                ],
                [
                    'title' => 'Mural de Vagas Atualizado',
                    'description' => 'Confira oportunidades em vendas, atendimento, comércio e recepção.',
                    'url' => '/vagas',
                    'cta' => 'Ver vagas abertas',
                    'icon' => 'briefcase',
                ],
                [
                    'title' => 'Criador de Currículo ATS',
                    'description' => 'Monte um currículo focado em resultados comerciais e atendimento.',
                    'url' => '/curriculo',
                    'cta' => 'Criar currículo',
                    'icon' => 'file-text',
                ],
            ],
            'blogSlugs' => [
                'como-comecar-a-vender-pela-internet-sem-loja-fisica',
                'como-divulgar-pequenos-negocios-gratuitamente-pela-internet',
                '10-perguntas-entrevistas-metodo-star',
            ],
        ],

        'financas-e-negocios' => [
            'slug' => 'financas-e-negocios',
            'published' => true,
            'title' => 'Trilha Educação Financeira e Finanças para Negócios',
            'shortTitle' => 'Finanças e Negócios',
            'subtitle' => 'Organização pessoal, matemática financeira, fluxo de caixa e economia empresarial.',
            'objective' => 'Indicada para quem deseja organizar as finanças pessoais, dominar cálculos financeiros e atuar em rotinas financeiras de pequenos negócios ou departamentos financeiros.',
            'audience' => 'Quem quer organizar finanças ou atuar em rotinas financeiras',
            'badge' => 'Iniciante a Intermediário',
            'icon' => 'wallet',
            'courseIds' => [
                'bcb-financas-pessoais',
                'ifrs-matematica-financeira',
                'sebrae-gestao-financeira-caixa',
                'fgv-financas-e-economia-empresarial',
            ],
            'stepReasons' => [
                'bcb-financas-pessoais' => 'Passo 1: estruture orçamento e hábitos financeiros com a metodologia do Banco Central.',
                'ifrs-matematica-financeira' => 'Passo 2: domine juros simples, compostos, descontos e taxas na prática.',
                'sebrae-gestao-financeira-caixa' => 'Passo 3: aprenda a controlar entradas, saídas e capital de giro em empresas.',
                'fgv-financas-e-economia-empresarial' => 'Passo 4: conecte finanças corporativas ao cenário econômico.',
            ],
            'closingTools' => [
                [
                    'title' => 'Calculadora Trabalhista CLT',
                    'description' => 'Calcule salário líquido, descontos, férias e verbas rescisórias.',
                    'url' => '/calculadora-trabalhista',
                    'cta' => 'Usar calculadoras',
                    'icon' => 'calculator',
                ],
                [
                    'title' => 'Mural de Vagas Atualizado',
                    'description' => 'Busque vagas em auxiliar financeiro, contas a pagar/receber e administrativo.',
                    'url' => '/vagas',
                    'cta' => 'Ver vagas abertas',
                    'icon' => 'briefcase',
                ],
                [
                    'title' => 'Criador de Currículo ATS',
                    'description' => 'Destaque seus cursos do Banco Central, IFRS, Sebrae e FGV.',
                    'url' => '/curriculo',
                    'cta' => 'Criar currículo',
                    'icon' => 'file-text',
                ],
            ],
            'blogSlugs' => [
                'como-calcular-o-preco-de-venda-de-um-produto-artesanal',
                'direitos-trabalhador-domingos-e-feriados-regras-clt',
                'seguro-desemprego-2026-regras-tabela-como-pedir',
            ],
        ],

        'servico-publico-concursos' => [
            'slug' => 'servico-publico-concursos',
            'published' => true,
            'title' => 'Trilha Serviço Público e Base para Concursos',
            'shortTitle' => 'Serviço Público e Concursos',
            'subtitle' => 'Matemática básica, redação, ética no serviço público, SEI! 4.0 e Nova Lei de Licitações.',
            'objective' => 'Reúne disciplinas de base e rotinas normativas oficiais da Escola Virtual de Governo (EV.G) e do IFRS para quem se prepara para seleções públicas ou atua no setor público.',
            'audience' => 'Candidatos a seleções públicas e profissionais do setor público',
            'badge' => 'Iniciante a Intermediário',
            'icon' => 'landmark',
            'courseIds' => [
                'ifrs-matematica',
                'ifrs-redacao-enem',
                'evg-etica',
                'evg-sei-usar-4',
                'evg-nova-lei-licitacoes-14133',
            ],
            'stepReasons' => [
                'ifrs-matematica' => 'Passo 1: reforce a base de matemática cobrada em provas de nível médio e técnico.',
                'ifrs-redacao-enem' => 'Passo 2: estruture textos dissertativos claros para provas e seleções.',
                'evg-etica' => 'Passo 3: estude o Decreto nº 1.171/94 e os princípios da ética pública.',
                'evg-sei-usar-4' => 'Passo 4: conheça o sistema eletrônico de processos adotado em órgãos públicos.',
                'evg-nova-lei-licitacoes-14133' => 'Passo 5: compreenda as regras atuais da Lei nº 14.133/2021.',
            ],
            'closingTools' => [
                [
                    'title' => 'Teste Vocacional Gratuito',
                    'description' => 'Avalie afinidades de carreira e áreas de atuação compatíveis com seu perfil.',
                    'url' => '/teste-vocacional',
                    'cta' => 'Fazer teste',
                    'icon' => 'target',
                ],
                [
                    'title' => 'Central Acadêmica (ABNT & Lattes)',
                    'description' => 'Organize referências e currículo acadêmico para editais e seleções.',
                    'url' => '/central-academica',
                    'cta' => 'Abrir Central',
                    'icon' => 'graduation-cap',
                ],
                [
                    'title' => 'Mural de Vagas Atualizado',
                    'description' => 'Acompanhe oportunidades e processos seletivos ativos.',
                    'url' => '/vagas',
                    'cta' => 'Ver vagas',
                    'icon' => 'briefcase',
                ],
            ],
            'blogSlugs' => [
                'concursos-publicos-2026-bancos-correios-como-estudar',
                '10-sites-oferecem-cursos-gratuitos-certificado-oficial',
                'fundacao-bradesco-como-estudar-gratuitamente-escola-virtual',
            ],
        ],
    ];
}

/**
 * Carrega o mapa de cursos reais indexados por ID.
 */
function vptLoadCoursesMap(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }

    $map = [];
    $cacheFile = __DIR__ . '/cache_courses.json';
    $seedFile  = __DIR__ . '/seed_courses.json';
    $raw = file_exists($cacheFile) ? @file_get_contents($cacheFile) : false;
    if (!$raw && file_exists($seedFile)) {
        $raw = @file_get_contents($seedFile);
    }

    $list = $raw ? json_decode($raw, true) : [];
    if (is_array($list)) {
        foreach ($list as $c) {
            if (!empty($c['id']) && (!isset($c['isActive']) || $c['isActive'])) {
                $map[(string)$c['id']] = $c;
            }
        }
    }
    return $map;
}

/**
 * Carrega artigos reais do blog indexados por slug.
 */
function vptLoadBlogPostsMap(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }

    $map = [];
    $blogFile = __DIR__ . '/cache_blog.json';
    if (!file_exists($blogFile)) {
        return $map;
    }

    $decoded = json_decode((string)@file_get_contents($blogFile), true);
    $posts = is_array($decoded) && isset($decoded['posts']) && is_array($decoded['posts'])
        ? $decoded['posts']
        : (is_array($decoded) ? $decoded : []);

    foreach ($posts as $p) {
        $slug = (string)($p['slug'] ?? $p['id'] ?? '');
        if ($slug !== '') {
            $map[$slug] = $p;
        }
    }
    return $map;
}

/**
 * Resolve uma trilha pelo slug, hidratando exclusivamente com dados reais do dataset.
 */
function vptResolveTrack(string $slug, bool $includeUnpublished = false): ?array
{
    $catalog = vptGetTracksCatalog();
    if (!isset($catalog[$slug])) {
        return null;
    }

    $track = $catalog[$slug];
    if (!$includeUnpublished && empty($track['published'])) {
        return null;
    }

    $coursesMap = vptLoadCoursesMap();
    $blogMap = vptLoadBlogPostsMap();

    $steps = [];
    $totalHours = 0;
    $freeCertCount = 0;
    $paidOptionalCount = 0;
    $noneCertCount = 0;

    foreach ($track['courseIds'] as $courseId) {
        if (!isset($coursesMap[$courseId])) {
            continue;
        }
        $c = $coursesMap[$courseId];
        $hours = isset($c['workloadHours']) && is_numeric($c['workloadHours']) ? (int)$c['workloadHours'] : 0;
        if ($hours > 0) {
            $totalHours += $hours;
        }

        $certMeta = function_exists('vptGetCourseCertMeta')
            ? vptGetCourseCertMeta($c)
            : [
                'status' => ($c['certificateStatus'] ?? (!empty($c['hasFreeCertificate']) ? 'free' : 'none')),
                'hasFreeCertificate' => !empty($c['hasFreeCertificate']),
                'pageBadgeLabel' => !empty($c['hasFreeCertificate']) ? 'Certificado Gratuito' : 'Aulas Gratuitas',
                'pageBadgeClasses' => 'bg-emerald-50 text-[#00702a] border border-emerald-200',
                'badgeIcon' => 'award',
                'cardCostLabel' => 'Certificado Grátis',
            ];

        if ($certMeta['status'] === 'free') {
            $freeCertCount++;
        } elseif ($certMeta['status'] === 'paid_optional') {
            $paidOptionalCount++;
        } else {
            $noneCertCount++;
        }

        $verifiedDateBr = function_exists('vptFormatCourseVerifiedDate')
            ? vptFormatCourseVerifiedDate($c['verifiedAt'] ?? null)
            : '';

        $steps[] = [
            'course' => $c,
            'certMeta' => $certMeta,
            'hours' => $hours,
            'verifiedDateBr' => $verifiedDateBr,
            'reason' => $track['stepReasons'][$courseId] ?? '',
        ];
    }

    $relatedPosts = [];
    foreach (($track['blogSlugs'] ?? []) as $bSlug) {
        if (isset($blogMap[$bSlug])) {
            $relatedPosts[] = $blogMap[$bSlug];
        }
    }

    $track['steps'] = $steps;
    $track['stepsCount'] = count($steps);
    $track['totalHours'] = $totalHours;
    $track['freeCertCount'] = $freeCertCount;
    $track['paidOptionalCount'] = $paidOptionalCount;
    $track['noneCertCount'] = $noneCertCount;
    $track['allFreeCert'] = ($track['stepsCount'] > 0 && $freeCertCount === $track['stepsCount']);
    $track['relatedPosts'] = $relatedPosts;

    return $track;
}

/**
 * Retorna todas as trilhas publicadas já resolvidas com dados reais.
 */
function vptGetAllPublishedTracks(): array
{
    $out = [];
    foreach (array_keys(vptGetTracksCatalog()) as $slug) {
        $resolved = vptResolveTrack($slug);
        if ($resolved && !empty($resolved['steps'])) {
            $out[] = $resolved;
        }
    }
    return $out;
}
