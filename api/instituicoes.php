<?php
/**
 * api/instituicoes.php - Helper e Curadoria Editorial por Instituição
 * Portal Você Pode Tudo — vocepodetudo.com
 */

declare(strict_types=1);

function vptSlugifyInstitution(string $name): string {
    $map = [
        'IFRS (Instituto Federal do RS)' => 'ifrs',
        'AEB Escola Virtual (Gov.br)' => 'aeb-escola-virtual',
        'Escola Virtual de Governo (EV.G)' => 'evg-enap',
        'Sebrae' => 'sebrae',
        'FIAP ON' => 'fiap-on',
        'Fundação Bradesco' => 'fundacao-bradesco',
        'CIEE - Saber Virtual' => 'ciee-saber-virtual',
        'FGV' => 'fgv',
        'Escola do Trabalhador 4.0 (MTE / Microsoft)' => 'escola-do-trabalhador-40',
        'Curso em Vídeo' => 'curso-em-video',
    ];
    if (isset($map[$name])) {
        return $map[$name];
    }
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
    if ($ascii === false) {
        $ascii = $name;
    }
    $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $ascii), '-'));
    return $slug !== '' ? $slug : 'instituicao';
}

function vptGetTopInstitutionsEditorial(): array {
    return [
        'ifrs' => [
            'headline' => 'Ensino público federal com forte carga horária e certificado gratuito no Moodle',
            'profile' => 'O Instituto Federal de Educação, Ciência e Tecnologia do Rio Grande do Sul (IFRS) oferece cursos abertos MOOC de acesso gratuito, sem tutoria presencial, voltados à qualificação técnica, docência, idiomas e gestão.',
            'strongAreas' => 'Educação, Profissionalização, Concursos Públicos, Idiomas e Tecnologia.',
            'certHowItWorks' => 'Todos os cursos do IFRS catalogados no portal possuem aulas e certificado digital gratuitos em PDF, emitidos diretamente no Moodle após atingir a nota mínima nas avaliações dentro do prazo da turma.',
            'curationNote' => 'Boa parte dos cursos do IFRS tem carga horária robusta (20h a 200h), sendo uma das fontes mais procuradas para horas complementares universitárias e provas de títulos.'
        ],
        'aeb-escola-virtual' => [
            'headline' => 'Formação aberta da Agência Espacial Brasileira em tecnologia, ciência e educação',
            'profile' => 'A Escola Virtual da Agência Espacial Brasileira (AEB / Gov.br) disponibiliza capacitações gratuitas com foco em ciências espaciais, educação, sustentabilidade e tecnologias aplicadas.',
            'strongAreas' => 'Educação, Agronegócio & Sustentabilidade, Tecnologia, Geral e Inteligência Artificial.',
            'certHowItWorks' => 'Acesso gratuito mediante cadastro na plataforma Gov.br/AEB, com emissão de certificado digital gratuito ao concluir módulos e avaliações.',
            'curationNote' => 'Destaca-se pela oferta de cursos com recursos de acessibilidade (Libras e audiodescrição) indicados no próprio título.'
        ],
        'evg-enap' => [
            'headline' => 'Capacitação pública da ENAP voltada à gestão, legislação e serviço público',
            'profile' => 'A Escola Virtual de Governo (EV.G), mantida pela Fundação Escola Nacional de Administração Pública (ENAP), reúne cursos autoinstrucionais abertos a servidores públicos e cidadãos em geral.',
            'strongAreas' => 'Gestão Pública, Concursos Públicos, Direito/LGPD, Profissionalização e Tecnologia.',
            'certHowItWorks' => 'Aulas e certificado digital gratuitos com código de validação emitidos pela ENAP ao concluir a trilha avaliativa.',
            'curationNote' => 'Excelente escolha para quem estuda para concursos ou atua em gestão, governança, ética e proteção de dados (LGPD).'
        ],
        'sebrae' => [
            'headline' => 'Cursos práticos e objetivos para empreendedores, MEIs e pequenos negócios',
            'profile' => 'O Sebrae oferece capacitações online curtas e aplicadas para quem deseja tirar uma ideia do papel, formalizar um MEI, organizar finanças ou vender melhor pela internet.',
            'strongAreas' => 'Empreendedorismo, Finanças, Gestão, Marketing Digital e Negócios.',
            'certHowItWorks' => 'Aulas e certificado digital gratuito com autenticação eletrônica emitidos diretamente pelo portal EAD do Sebrae após conclusão.',
            'curationNote' => 'Cursos geralmente curtos (3h a 15h) com linguagem acessível e foco direto em aplicação prática no negócio.'
        ],
        'fiap-on' => [
            'headline' => 'Nano Courses gratuitos em tecnologia, negócios digitais e design',
            'profile' => 'A plataforma FIAP ON disponibiliza Nano Courses abertos e gratuitos com foco em tecnologia, cloud, cibersegurança, gestão de produtos e habilidades digitais.',
            'strongAreas' => 'Tecnologia, Gestão, Artes & Design, Finanças e Empreendedorismo.',
            'certHowItWorks' => 'Acesso gratuito com certificado digital emitido pela FIAP ao concluir as aulas e avaliações do Nano Course.',
            'curationNote' => 'Indicada para quem busca visão atualizada de mercado em cargas horárias enxutas.'
        ],
        'fundacao-bradesco' => [
            'headline' => 'Tradição brasileira em inclusão digital, pacote Office, lógica e finanças',
            'profile' => 'A Escola Virtual da Fundação Bradesco é uma das principais portas de entrada no Brasil para quem busca informática básica, Excel, programação inicial e desenvolvimento profissional.',
            'strongAreas' => 'Tecnologia, Negócios, Produtividade (Excel/Office) e Profissionalização.',
            'certHowItWorks' => 'Aulas e certificado 100% gratuitos emitidos pela própria plataforma mediante aproveitamento nas avaliações (em geral 70% de acerto).',
            'curationNote' => 'Muito recomendada para primeiro emprego e currículos administrativos; atenção para eventuais atualizações de links individuais no portal.'
        ],
        'ciee-saber-virtual' => [
            'headline' => 'Preparação gratuita voltada a estudantes, estagiários e jovens aprendizes',
            'profile' => 'O CIEE Saber Virtual reúne trilhas curtas focadas em postura profissional, comunicação, inclusão e habilidades para quem está entrando no mercado de trabalho.',
            'strongAreas' => 'Profissionalização, Acessibilidade, Gestão e Preparação para Estágio/Aprendizagem.',
            'certHowItWorks' => 'Cadastro gratuito para estudantes e jovens com emissão de certificado digital gratuito na plataforma após conclusão.',
            'curationNote' => 'Ótimo complemento para combinar com o Mural de Vagas e o Criador de Currículo ATS do portal.'
        ],
        'fgv' => [
            'headline' => 'Cursos gratuitos de curta e média duração da Fundação Getulio Vargas',
            'profile' => 'A FGV Educação Executiva oferece cursos gratuitos online em parceria com a rede OEC, cobrindo gestão, direito, ciência de dados e finanças pessoais.',
            'strongAreas' => 'Gestão, Direito & Atendimento, Tecnologia/Dados, Concursos Públicos e Finanças.',
            'certHowItWorks' => 'Aulas e declaração/certificado gratuitos disponíveis após conclusão e aprovação no pós-teste na plataforma FGV.',
            'curationNote' => 'Boa opção para reforçar currículo em áreas administrativas, jurídicas e analíticas.'
        ],
        'escola-do-trabalhador-40' => [
            'headline' => 'Parceria entre Ministério do Trabalho e Microsoft focada em empregabilidade digital',
            'profile' => 'A Escola do Trabalhador 4.0 (MTE / Microsoft) oferece capacitações gratuitas em português que vão do letramento digital básico à análise de dados e inteligência artificial.',
            'strongAreas' => 'Tecnologia, Produtividade Microsoft 365, Dados e Fundamentos de IA (Azure).',
            'certHowItWorks' => 'Inscrição gratuita no portal do programa com certificado gratuito emitido ao concluir cada curso.',
            'curationNote' => 'Excelente ponte entre informática básica e temas modernos como Power BI e IA em nuvem.'
        ],
        'curso-em-video' => [
            'headline' => 'Didática passo a passo em vídeo do zero à programação web e Python',
            'profile' => 'O projeto Curso em Vídeo, ministrado pelo professor Gustavo Guanabara, é referência nacional no ensino gratuito de Lógica de Programação, Python, HTML5/CSS3 e JavaScript.',
            'strongAreas' => 'Tecnologia (Lógica, Python, HTML/CSS, JavaScript e Git).',
            'certHowItWorks' => 'Todas as videoaulas são gratuitas e abertas; os cursos catalogados no portal contam com emissão gratuita de certificado após avaliação na plataforma.',
            'curationNote' => 'Recomendado como primeira escolha para quem nunca programou e precisa de explicação detalhada com exercícios corrigidos.'
        ],
    ];
}

function vptLoadAllCoursesForInstitutions(): array {
    $cacheFile = __DIR__ . '/cache_courses.json';
    $seedFile = __DIR__ . '/seed_courses.json';
    $courses = [];
    if (file_exists($cacheFile)) {
        $data = json_decode((string)@file_get_contents($cacheFile), true);
        if (is_array($data)) {
            $courses = $data;
        }
    }
    if (empty($courses) && file_exists($seedFile)) {
        $data = json_decode((string)@file_get_contents($seedFile), true);
        if (is_array($data)) {
            $courses = $data;
        }
    }
    return array_values(array_filter($courses, static fn($c) => !isset($c['isActive']) || !empty($c['isActive'])));
}

function vptGetAllInstitutionsSummary(): array {
    $courses = vptLoadAllCoursesForInstitutions();
    $editorialMap = vptGetTopInstitutionsEditorial();
    $grouped = [];

    foreach ($courses as $c) {
        $name = trim((string)($c['provider'] ?? ''));
        if ($name === '') {
            continue;
        }
        $slug = vptSlugifyInstitution($name);
        if (!isset($grouped[$slug])) {
            $grouped[$slug] = [
                'slug' => $slug,
                'name' => $name,
                'total' => 0,
                'free' => 0,
                'paid' => 0,
                'none' => 0,
                'verifiedCount' => 0,
                'totalHours' => 0,
                'areasMap' => [],
                'courses' => [],
                'editorial' => $editorialMap[$slug] ?? null,
            ];
        }
        $grouped[$slug]['total']++;
        $status = (string)($c['certificateStatus'] ?? (!empty($c['hasFreeCertificate']) ? 'free' : 'none'));
        if ($status === 'free') {
            $grouped[$slug]['free']++;
        } elseif ($status === 'paid_optional') {
            $grouped[$slug]['paid']++;
        } else {
            $grouped[$slug]['none']++;
        }
        if (!empty($c['verifiedAt'])) {
            $grouped[$slug]['verifiedCount']++;
        }
        $grouped[$slug]['totalHours'] += max(1, (int)($c['workloadHours'] ?? 20));
        $catName = trim((string)($c['categoryName'] ?? $c['category'] ?? ''));
        if ($catName !== '' && strtolower($catName) !== 'outros') {
            $grouped[$slug]['areasMap'][$catName] = ($grouped[$slug]['areasMap'][$catName] ?? 0) + 1;
        }
        $grouped[$slug]['courses'][] = $c;
    }

    foreach ($grouped as &$inst) {
        arsort($inst['areasMap']);
        $inst['topAreas'] = array_slice(array_keys($inst['areasMap']), 0, 5);
        unset($inst['areasMap']);
    }
    unset($inst);

    usort($grouped, static function ($a, $b) {
        if ($a['total'] !== $b['total']) {
            return $b['total'] <=> $a['total'];
        }
        return strcmp($a['name'], $b['name']);
    });

    return $grouped;
}

function vptFindInstitutionBySlug(string $slug): ?array {
    $clean = strtolower(trim($slug));
    if ($clean === '') {
        return null;
    }
    foreach (vptGetAllInstitutionsSummary() as $inst) {
        if ($inst['slug'] === $clean) {
            return $inst;
        }
    }
    return null;
}
