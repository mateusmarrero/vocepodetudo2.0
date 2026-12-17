<?php
/**
 * API de Controle de Métricas & Analytics
 * Painel Administrativo do Portal Você Pode Tudo
 * 
 * Monitora em tempo real:
 * - Origem de visitantes: Estados do Brasil, Cidades Brasileiras e Países do Mundo
 * - Visualizações da Home (Catálogo)
 * - Visualizações de Trilhas de Aprendizagem
 * - Cursos mais acessados / clicados
 */

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/config.php';
vptApplyCors();

$cacheFile = __DIR__ . '/cache_analytics.json';
$action = $_GET['action'] ?? 'stats';
$method = $_SERVER['REQUEST_METHOD'];

// Nomes completos dos estados do Brasil para exibição rica no dashboard
$brazilStateNames = [
    'SP' => 'São Paulo', 'RJ' => 'Rio de Janeiro', 'MG' => 'Minas Gerais', 'BA' => 'Bahia',
    'RS' => 'Rio Grande do Sul', 'PR' => 'Paraná', 'DF' => 'Distrito Federal', 'CE' => 'Ceará',
    'PE' => 'Pernambuco', 'SC' => 'Santa Catarina', 'GO' => 'Goiás', 'ES' => 'Espírito Santo',
    'PA' => 'Pará', 'MA' => 'Maranhão', 'MT' => 'Mato Grosso', 'MS' => 'Mato Grosso do Sul',
    'PB' => 'Paraíba', 'RN' => 'Rio Grande do Norte', 'AL' => 'Alagoas', 'PI' => 'Piauí',
    'AM' => 'Amazonas', 'SE' => 'Sergipe', 'RO' => 'Rondônia', 'TO' => 'Tocantins',
    'AC' => 'Acre', 'AP' => 'Amapá', 'RR' => 'Roraima'
];

// Nomes completos das 8 áreas profissionais do teste vocacional
$careerAreaTitles = [
    'tecnologia' => 'Tecnologia & Informática',
    'administracao' => 'Administração & Rotinas de Escritório',
    'comunicacao' => 'Atendimento ao Cliente & Comunicação',
    'criatividade' => 'Design, Criatividade & Conteúdo Digital',
    'vendas' => 'Empreendedorismo & Vendas',
    'tecnica' => 'Atividades Técnicas & Práticas Operacionais',
    'gestao' => 'Gestão, Liderança & Organização',
    'educacao' => 'Educação & Desenvolvimento Humano'
];

/**
 * Retorna os dados padrão consolidados caso o arquivo de métricas ainda não exista
 */
function getDefaultAnalyticsData() {
    return [
        'summary' => [
            'total_visits' => 0,
            'unique_visitors_total' => 0,
            'unique_visitors_today' => 0,
            'home_views' => 0,
            'tracks_views' => 0,
            'course_clicks' => 0,
            'unique_clicks_total' => 0,
            'unique_clicks_today' => 0,
            'total_favorites' => 0,
            'career_tests_count' => 0
        ],
        'locations_brazil_states' => [],
        'locations_brazil_cities' => [],
        'locations_world' => [],
        'top_courses' => [],
        'career_test_areas' => [],
        'traffic_sources' => [],
        'click_traffic_sources' => [],
        'click_origins_pages' => [],
        'device_types' => [],
        'utm_campaigns' => [],
        'recent_clicks' => [],
        'timeseries_hourly' => [],
        'timeseries_daily' => [],
        'hour_of_day_views' => [],
        'daily_visitor_hashes' => [],
        'daily_click_hashes' => [],
        'last_updated' => date('c')
    ];
}

/**
 * Classifica o canal de origem a partir de UTM ou Referrer
 */
function classifyTrafficSource($sourceInput = '', $referrer = '', $utmSource = '') {
    $src = trim((string) $sourceInput);
    if (!empty($src) && $src !== 'Desconhecido') {
        return mb_substr($src, 0, 80, 'UTF-8');
    }

    $utm = strtolower(trim((string) $utmSource));
    if (!empty($utm)) {
        if (strpos($utm, 'whatsapp') !== false || $utm === 'wa') return 'WhatsApp';
        if (strpos($utm, 'instagram') !== false || $utm === 'ig') return 'Instagram';
        if (strpos($utm, 'facebook') !== false || $utm === 'fb') return 'Facebook';
        if (strpos($utm, 'tiktok') !== false) return 'TikTok';
        if (strpos($utm, 'google') !== false) return 'Google Ads / Busca';
        if (strpos($utm, 'youtube') !== false || $utm === 'yt') return 'YouTube';
        if (strpos($utm, 'linkedin') !== false) return 'LinkedIn';
        if (strpos($utm, 'email') !== false || strpos($utm, 'newsletter') !== false) return 'Newsletter / E-mail';
        return 'UTM: ' . ucfirst(mb_substr($utm, 0, 50, 'UTF-8'));
    }

    $ref = strtolower(trim((string) $referrer));
    if (empty($ref)) {
        return 'Acesso Direto';
    }

    $host = parse_url($ref, PHP_URL_HOST) ?: $ref;
    $host = preg_replace('/^www\./', '', $host);

    if (strpos($host, 'vocepodetudo.com') !== false || strpos($host, 'localhost') !== false) {
        return 'Navegação Interna';
    }
    if (strpos($host, 'google.') !== false) return 'Google Orgânico';
    if (strpos($host, 'bing.com') !== false || strpos($host, 'yahoo.') !== false || strpos($host, 'duckduckgo.') !== false) return 'Outros Buscadores (Bing/Yahoo)';
    if (strpos($host, 'chatgpt.com') !== false || strpos($host, 'openai.com') !== false || strpos($host, 'perplexity.ai') !== false || strpos($host, 'claude.ai') !== false || strpos($host, 'copilot.microsoft.com') !== false || strpos($host, 'gemini.google.com') !== false) return 'Buscadores IA (ChatGPT/Perplexity/Gemini)';
    if (strpos($host, 'instagram.com') !== false) return 'Instagram';
    if (strpos($host, 'facebook.com') !== false || strpos($host, 'fb.com') !== false) return 'Facebook';
    if (strpos($host, 'whatsapp.com') !== false || strpos($host, 'wa.me') !== false) return 'WhatsApp';
    if (strpos($host, 'tiktok.com') !== false) return 'TikTok';
    if (strpos($host, 'youtube.com') !== false || strpos($host, 'youtu.be') !== false) return 'YouTube';
    if (strpos($host, 'linkedin.com') !== false || strpos($host, 'lnkd.in') !== false) return 'LinkedIn';
    if (strpos($host, 't.co') !== false || strpos($host, 'twitter.com') !== false || strpos($host, 'x.com') !== false) return 'X (Twitter)';

    return 'Referência: ' . mb_substr($host, 0, 60, 'UTF-8');
}

/**
 * Detecta tipo de dispositivo do visitante
 */
function detectDeviceType($clientDevice = '', $userAgent = '') {
    $dev = trim((string) $clientDevice);
    if (in_array($dev, ['Celular (Mobile)', 'Computador (Desktop)', 'Tablet'], true)) {
        return $dev;
    }
    $ua = strtolower((string) $userAgent);
    if (empty($ua)) return 'Computador (Desktop)';
    if (preg_match('/(ipad|tablet|playbook|silk)|(android(?!.*mobile))/i', $ua)) {
        return 'Tablet';
    }
    if (preg_match('/(mobi|iphone|ipod|android|blackberry|opera mini|iemobile)/i', $ua)) {
        return 'Celular (Mobile)';
    }
    return 'Computador (Desktop)';
}

/**
 * Identifica crawlers, bots e ferramentas automatizadas (Lighthouse/PageSpeed) para não inflar métricas humanas
 */
function vptIsBotUserAgent($ua = '') {
    $str = strtolower(trim((string) $ua));
    if ($str === '') return false;
    return (bool) preg_match('/(bot|crawl|spider|lighthouse|pagespeed|chrome-lighthouse|headlesschrome|slurp|facebookexternalhit|bingpreview|uptimerobot|pingdom|curl\/|wget\/|python-requests|go-http-client|semrush|ahrefs|mj12bot|yandex|baiduspider|duckduckbot|bytespider|gptbot|claudebot)/i', $str);
}

/**
 * Lê os dados atuais do arquivo local
 */
function loadAnalyticsData($cacheFile) {
    if (file_exists($cacheFile)) {
        $content = @file_get_contents($cacheFile);
        if ($content) {
            $data = json_decode($content, true);
            if (is_array($data) && isset($data['summary'])) {
                $arrayKeys = [
                    'locations_brazil_states', 'locations_brazil_cities', 'locations_world',
                    'top_courses', 'career_test_areas', 'traffic_sources',
                    'click_traffic_sources', 'click_origins_pages', 'device_types',
                    'utm_campaigns', 'recent_clicks',
                    'timeseries_hourly', 'timeseries_daily', 'hour_of_day_views',
                    'daily_visitor_hashes', 'daily_click_hashes'
                ];
                foreach ($arrayKeys as $key) {
                    if (!isset($data[$key]) || !is_array($data[$key])) {
                        $data[$key] = [];
                    }
                }
                foreach (['career_tests_count', 'unique_visitors_total', 'unique_visitors_today', 'unique_clicks_total', 'unique_clicks_today'] as $numKey) {
                    if (!isset($data['summary'][$numKey])) {
                        $data['summary'][$numKey] = 0;
                    }
                }
                return $data;
            }
        }
    }
    $default = getDefaultAnalyticsData();
    @file_put_contents($cacheFile, json_encode($default, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    return $default;
}

/**
 * Salva os dados no arquivo local
 */
function saveAnalyticsData($cacheFile, $data) {
    $data['last_updated'] = date('c');
    return @file_put_contents($cacheFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// ==========================================
// ROTEAMENTO DE AÇÕES
// ==========================================

switch ($action) {
    case 'track':
        vptEnforceRateLimit('analytics_track', vptGetClientIp(), 60, 60);
        if (vptIsBotUserAgent($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            echo json_encode(['success' => true, 'ignored' => 'bot']);
            exit;
        }
        $inputRaw = file_get_contents('php://input');
        $inputJson = json_decode($inputRaw, true);
        $input = is_array($inputJson) ? array_merge($_GET, $inputJson) : array_merge($_GET, $_POST);

        $sanitizeStr = function($val, int $maxLen = 100): string {
            return mb_substr(trim(strip_tags(str_replace(["\r", "\n", "\0"], ' ', (string)$val))), 0, $maxLen, 'UTF-8');
        };
        $event = $sanitizeStr($input['event'] ?? 'pageview_home', 50);
        $city = $sanitizeStr($input['city'] ?? '', 80);
        $region = strtoupper($sanitizeStr($input['region'] ?? '', 10));
        $country = $sanitizeStr($input['country'] ?? 'Brasil', 60);
        $referrer = $sanitizeStr($input['referrer'] ?? ($_SERVER['HTTP_REFERER'] ?? ''), 300);
        $utmSource = $sanitizeStr($input['utm_source'] ?? '', 60);
        $utmCampaign = $sanitizeStr($input['utm_campaign'] ?? '', 60);
        $trafficSource = classifyTrafficSource($sanitizeStr($input['traffic_source'] ?? '', 80), $referrer, $utmSource);
        $deviceType = detectDeviceType($sanitizeStr($input['device'] ?? '', 40), $_SERVER['HTTP_USER_AGENT'] ?? '');
        $clickPage = $sanitizeStr($input['click_page'] ?? '', 80);

        $data = loadAnalyticsData($cacheFile);

        // Registrar origem de tráfego e dispositivo nas interações principais
        if (in_array($event, ['pageview_home', 'pageview_tracks', 'pageview_course', 'pageview_blog', 'course_click'], true)) {
            $data['traffic_sources'][$trafficSource] = ($data['traffic_sources'][$trafficSource] ?? 0) + 1;
            $data['device_types'][$deviceType] = ($data['device_types'][$deviceType] ?? 0) + 1;
            if (!empty($utmCampaign) && (isset($data['utm_campaigns'][$utmCampaign]) || count($data['utm_campaigns']) < 300)) {
                $campKey = ($utmSource ? $utmSource . ' / ' : '') . mb_substr($utmCampaign, 0, 60, 'UTF-8');
                if (isset($data['utm_campaigns'][$campKey]) || count($data['utm_campaigns']) < 300) {
                    $data['utm_campaigns'][$campKey] = ($data['utm_campaigns'][$campKey] ?? 0) + 1;
                }
            }
        }

        // 1. Atualizar Contadores de Evento e Séries Temporais Reais
        $hourBucket = date('Y-m-d H');
        $dayBucket = date('Y-m-d');
        $hourOfDay = date('H');

        if (!isset($data['timeseries_hourly'][$hourBucket]) || !is_array($data['timeseries_hourly'][$hourBucket])) {
            $data['timeseries_hourly'][$hourBucket] = ['views' => 0, 'clicks' => 0];
        }
        if (!isset($data['timeseries_daily'][$dayBucket]) || !is_array($data['timeseries_daily'][$dayBucket])) {
            $data['timeseries_daily'][$dayBucket] = ['views' => 0, 'clicks' => 0, 'unique_visitors' => 0, 'unique_clicks' => 0];
        }
        if (!isset($data['daily_visitor_hashes'][$dayBucket]) || !is_array($data['daily_visitor_hashes'][$dayBucket])) {
            $data['daily_visitor_hashes'][$dayBucket] = [];
        }
        if (!isset($data['daily_click_hashes'][$dayBucket]) || !is_array($data['daily_click_hashes'][$dayBucket])) {
            $data['daily_click_hashes'][$dayBucket] = [];
        }

        // Fingerprint diário anônimo (LGPD-safe, sem armazenar IP nem PII)
        $visitorHash = substr(hash('sha256', $dayBucket . '|' . vptGetClientIp() . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 16);
        $isViewEvent = in_array($event, ['pageview_home', 'pageview_tracks', 'pageview_course', 'pageview_blog'], true);
        if ($isViewEvent && !isset($data['daily_visitor_hashes'][$dayBucket][$visitorHash]) && count($data['daily_visitor_hashes'][$dayBucket]) < 20000) {
            $data['daily_visitor_hashes'][$dayBucket][$visitorHash] = 1;
            $data['summary']['unique_visitors_total'] = (int)($data['summary']['unique_visitors_total'] ?? 0) + 1;
            $data['timeseries_daily'][$dayBucket]['unique_visitors'] = (int)($data['timeseries_daily'][$dayBucket]['unique_visitors'] ?? 0) + 1;
        }
        $data['summary']['unique_visitors_today'] = count($data['daily_visitor_hashes'][$dayBucket]);

        if ($event === 'pageview_home') {
            $data['summary']['home_views']++;
            $data['summary']['total_visits']++;
            $data['timeseries_hourly'][$hourBucket]['views']++;
            $data['timeseries_daily'][$dayBucket]['views']++;
            $data['hour_of_day_views'][$hourOfDay] = ($data['hour_of_day_views'][$hourOfDay] ?? 0) + 1;
        } elseif ($event === 'pageview_tracks') {
            $data['summary']['tracks_views']++;
            $data['summary']['total_visits']++;
            $data['timeseries_hourly'][$hourBucket]['views']++;
            $data['timeseries_daily'][$dayBucket]['views']++;
            $data['hour_of_day_views'][$hourOfDay] = ($data['hour_of_day_views'][$hourOfDay] ?? 0) + 1;
        } elseif ($event === 'pageview_course' || $event === 'pageview_blog') {
            $data['summary']['total_visits']++;
            $data['timeseries_hourly'][$hourBucket]['views']++;
            $data['timeseries_daily'][$dayBucket]['views']++;
            $data['hour_of_day_views'][$hourOfDay] = ($data['hour_of_day_views'][$hourOfDay] ?? 0) + 1;
        } elseif ($event === 'course_click') {
            $data['summary']['course_clicks']++;
            $data['timeseries_hourly'][$hourBucket]['clicks']++;
            $data['timeseries_daily'][$dayBucket]['clicks']++;
            $courseId = $sanitizeStr($input['course_id'] ?? '', 80);
            $clickHash = substr(hash('sha256', $visitorHash . '|' . $courseId), 0, 16);
            if (!isset($data['daily_click_hashes'][$dayBucket][$clickHash]) && count($data['daily_click_hashes'][$dayBucket]) < 20000) {
                $data['daily_click_hashes'][$dayBucket][$clickHash] = 1;
                $data['summary']['unique_clicks_total'] = (int)($data['summary']['unique_clicks_total'] ?? 0) + 1;
                $data['timeseries_daily'][$dayBucket]['unique_clicks'] = (int)($data['timeseries_daily'][$dayBucket]['unique_clicks'] ?? 0) + 1;
            }
            $data['summary']['unique_clicks_today'] = count($data['daily_click_hashes'][$dayBucket]);
            $title = $sanitizeStr($input['course_title'] ?? 'Curso Oficial', 120);
            $provider = $sanitizeStr($input['course_provider'] ?? 'Parceiro', 80);
            $category = $sanitizeStr($input['course_category'] ?? 'Geral', 60);
            $pageLabel = !empty($clickPage) ? mb_substr($clickPage, 0, 80, 'UTF-8') : 'Catálogo Principal (Home)';

            // Contadores específicos de Origem dos Cliques
            if (isset($data['click_traffic_sources'][$trafficSource]) || count($data['click_traffic_sources']) < 300) {
                $data['click_traffic_sources'][$trafficSource] = ($data['click_traffic_sources'][$trafficSource] ?? 0) + 1;
            }
            if (isset($data['click_origins_pages'][$pageLabel]) || count($data['click_origins_pages']) < 300) {
                $data['click_origins_pages'][$pageLabel] = ($data['click_origins_pages'][$pageLabel] ?? 0) + 1;
            }

            if (!empty($courseId) && (isset($data['top_courses'][$courseId]) || count($data['top_courses']) < 300)) {
                if (!isset($data['top_courses'][$courseId])) {
                    $data['top_courses'][$courseId] = [
                        'title' => $title,
                        'provider' => $provider,
                        'category' => $category,
                        'clicks' => 0
                    ];
                }
                $data['top_courses'][$courseId]['clicks']++;
            }

            // Registrar no histórico recente (últimos 50 cliques)
            $refHost = '';
            if (!empty($referrer)) {
                $refHost = parse_url($referrer, PHP_URL_HOST) ?: $referrer;
                $refHost = preg_replace('/^www\./', '', (string)$refHost);
            }
            array_unshift($data['recent_clicks'], [
                'timestamp' => date('c'),
                'course_id' => $courseId,
                'course_title' => mb_substr($title, 0, 100, 'UTF-8'),
                'course_provider' => mb_substr($provider, 0, 60, 'UTF-8'),
                'traffic_source' => $trafficSource,
                'click_page' => $pageLabel,
                'device' => $deviceType,
                'city' => $city ?: 'Brasil',
                'region' => $region ?: '',
                'utm_source' => $utmSource,
                'utm_campaign' => $utmCampaign,
                'referrer_host' => $refHost
            ]);
            if (count($data['recent_clicks']) > 50) {
                $data['recent_clicks'] = array_slice($data['recent_clicks'], 0, 50);
            }
        } elseif ($event === 'favorite') {
            $data['summary']['total_favorites']++;
        } elseif ($event === 'career_test_completed' || $event === 'test_completed') {
            if (!isset($data['summary']['career_tests_count'])) {
                $data['summary']['career_tests_count'] = 0;
            }
            $data['summary']['career_tests_count']++;
            $areaKey = trim($input['primary_area'] ?? $input['career_area'] ?? '');
            if (!empty($areaKey)) {
                if (!isset($data['career_test_areas'][$areaKey])) {
                    $data['career_test_areas'][$areaKey] = 0;
                }
                $data['career_test_areas'][$areaKey]++;
            }
        }

        // 2. Atualizar Geolocalização (Países)
        if (!empty($country)) {
            $countryNorm = (stripos($country, 'Brazil') !== false || stripos($country, 'Brasil') !== false) ? 'Brasil' : $country;
            if (isset($data['locations_world'][$countryNorm]) || count($data['locations_world']) < 300) {
                $data['locations_world'][$countryNorm] = ($data['locations_world'][$countryNorm] ?? 0) + 1;
            }
        }

        // 3. Atualizar Geolocalização (Estados e Cidades do Brasil)
        if (!empty($region) && strlen($region) === 2 && preg_match('/^[A-Z]{2}$/', $region)) {
            $data['locations_brazil_states'][$region] = ($data['locations_brazil_states'][$region] ?? 0) + 1;
        }

        if (!empty($city) && !in_array($city, ['Brasil', 'Identificando...', 'Sua Localização', 'Localizando...'])) {
            if (isset($data['locations_brazil_cities'][$city]) || count($data['locations_brazil_cities']) < 300) {
                $data['locations_brazil_cities'][$city] = ($data['locations_brazil_cities'][$city] ?? 0) + 1;
            }
        }

        // Podar séries antigas para evitar crescimento ilimitado
        if (count($data['timeseries_hourly']) > 72) {
            ksort($data['timeseries_hourly']);
            $data['timeseries_hourly'] = array_slice($data['timeseries_hourly'], -72, null, true);
        }
        if (count($data['timeseries_daily']) > 60) {
            ksort($data['timeseries_daily']);
            $data['timeseries_daily'] = array_slice($data['timeseries_daily'], -60, null, true);
        }
        if (count($data['daily_visitor_hashes']) > 2) {
            ksort($data['daily_visitor_hashes']);
            $data['daily_visitor_hashes'] = array_slice($data['daily_visitor_hashes'], -2, null, true);
        }
        if (count($data['daily_click_hashes']) > 2) {
            ksort($data['daily_click_hashes']);
            $data['daily_click_hashes'] = array_slice($data['daily_click_hashes'], -2, null, true);
        }

        saveAnalyticsData($cacheFile, $data);

        echo json_encode(['success' => true, 'tracked' => $event]);
        exit;

    case 'stats':
    default:
        $data = loadAnalyticsData($cacheFile);

        // Formatar e ordenar Estados Brasileiros
        $statesList = [];
        if (!empty($data['locations_brazil_states']) && is_array($data['locations_brazil_states'])) {
            $totalStateVisits = array_sum($data['locations_brazil_states']) ?: 1;
            arsort($data['locations_brazil_states']);

            foreach ($data['locations_brazil_states'] as $uf => $count) {
                $fullName = $brazilStateNames[$uf] ?? ($uf === 'Outros' ? 'Outros Estados' : $uf);
                $statesList[] = [
                    'uf' => $uf,
                    'name' => $fullName,
                    'count' => (int) $count,
                    'percent' => round(($count / $totalStateVisits) * 100, 1)
                ];
            }
        }

        // Formatar e ordenar Cidades Brasileiras
        $citiesList = [];
        if (!empty($data['locations_brazil_cities']) && is_array($data['locations_brazil_cities'])) {
            arsort($data['locations_brazil_cities']);
            $topCities = array_slice($data['locations_brazil_cities'], 0, 10, true);
            foreach ($topCities as $cityName => $count) {
                $citiesList[] = [
                    'city' => $cityName,
                    'count' => (int) $count
                ];
            }
        }

        // Formatar e ordenar Países do Mundo
        $worldList = [];
        if (!empty($data['locations_world']) && is_array($data['locations_world'])) {
            $totalWorldVisits = array_sum($data['locations_world']) ?: 1;
            arsort($data['locations_world']);
            foreach ($data['locations_world'] as $countryName => $count) {
                $worldList[] = [
                    'country' => $countryName,
                    'count' => (int) $count,
                    'percent' => round(($count / $totalWorldVisits) * 100, 1)
                ];
            }
        }

        // Formatar e ordenar Top Cursos Mais Acessados
        $coursesList = [];
        if (!empty($data['top_courses']) && is_array($data['top_courses'])) {
            uasort($data['top_courses'], function($a, $b) {
                return ($b['clicks'] ?? 0) <=> ($a['clicks'] ?? 0);
            });

            $rank = 1;
            foreach ($data['top_courses'] as $id => $course) {
                $coursesList[] = [
                    'rank' => $rank++,
                    'id' => $id,
                    'title' => $course['title'] ?? 'Curso',
                    'provider' => $course['provider'] ?? 'Parceiro',
                    'category' => $course['category'] ?? 'Geral',
                    'clicks' => (int) ($course['clicks'] ?? 0)
                ];
                if ($rank > 15) break; // Top 15
            }
        }

        // Formatar e ordenar Áreas do Teste Vocacional em ORDEM ASCENDENTE (menor para maior)
        $quizAreasAscending = [];
        if (!empty($data['career_test_areas']) && is_array($data['career_test_areas'])) {
            $totalTests = (!empty($data['summary']['career_tests_count']) ? (int) $data['summary']['career_tests_count'] : array_sum($data['career_test_areas'])) ?: 1;
            $sortedAreas = $data['career_test_areas'];
            asort($sortedAreas); // ORDEM ASCENDENTE (do menor para o maior)

            $order = 1;
            foreach ($sortedAreas as $areaKey => $count) {
                $quizAreasAscending[] = [
                    'order' => $order++,
                    'key' => $areaKey,
                    'title' => $careerAreaTitles[$areaKey] ?? ucfirst($areaKey),
                    'count' => (int) $count,
                    'percent' => round(($count / $totalTests) * 100, 1)
                ];
            }
        }

        // Obter Total de Alunos Cadastrados no Banco MySQL ou Arquivo Protegido
        $totalStudents = 0;
        try {
            if (file_exists(__DIR__ . '/config.php')) {
                require_once __DIR__ . '/config.php';
                $pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
                if ($pdo) {
                    $stmtStudents = $pdo->query("SELECT COUNT(*) FROM students");
                    if ($stmtStudents) {
                        $totalStudents = (int) $stmtStudents->fetchColumn();
                    }
                }
            }
        } catch (Exception $e) {}

        if ($totalStudents === 0 && file_exists(__DIR__ . '/cache_students.json')) {
            $studentData = @json_decode(@file_get_contents(__DIR__ . '/cache_students.json'), true);
            if (!empty($studentData['students'])) {
                $totalStudents = count($studentData['students']);
            }
        }

        $data['summary']['total_students'] = $totalStudents;

        $formatAssocStats = function($assoc, $keyName = 'name', $limit = 15) {
            $result = [];
            if (!empty($assoc) && is_array($assoc)) {
                $total = array_sum($assoc) ?: 1;
                arsort($assoc);
                $countItems = 0;
                foreach ($assoc as $label => $cnt) {
                    $result[] = [
                        $keyName => (string)$label,
                        'count' => (int)$cnt,
                        'percent' => round(($cnt / $total) * 100, 1)
                    ];
                    if (++$countItems >= $limit) break;
                }
            }
            return $result;
        };

        $clickTrafficSourcesList = $formatAssocStats($data['click_traffic_sources'] ?? [], 'source', 12);
        $trafficSourcesList = $formatAssocStats($data['traffic_sources'] ?? [], 'source', 12);
        $clickOriginsPagesList = $formatAssocStats($data['click_origins_pages'] ?? [], 'page', 10);
        $deviceTypesList = $formatAssocStats($data['device_types'] ?? [], 'device', 5);
        $utmCampaignsList = $formatAssocStats($data['utm_campaigns'] ?? [], 'campaign', 10);
        $recentClicksList = array_slice($data['recent_clicks'] ?? [], 0, 50);

        // Séries temporais reais (24h em blocos de 2h, 7d diário, 30d semanal)
        $tsHourly = is_array($data['timeseries_hourly'] ?? null) ? $data['timeseries_hourly'] : [];
        $tsDaily = is_array($data['timeseries_daily'] ?? null) ? $data['timeseries_daily'] : [];
        $nowTs = time();

        $series24hLabels = [];
        $series24hViews = [];
        $series24hClicks = [];
        for ($b = 11; $b >= 0; $b--) {
            $h2Ts = $nowTs - ($b * 2 * 3600);
            $h1Ts = $h2Ts - 3600;
            $k1 = date('Y-m-d H', $h1Ts);
            $k2 = date('Y-m-d H', $h2Ts);
            $v = (int)($tsHourly[$k1]['views'] ?? 0) + (int)($tsHourly[$k2]['views'] ?? 0);
            $c = (int)($tsHourly[$k1]['clicks'] ?? 0) + (int)($tsHourly[$k2]['clicks'] ?? 0);
            $series24hLabels[] = date('H', $h2Ts) . 'h';
            $series24hViews[] = $v;
            $series24hClicks[] = $c;
        }

        $weekdayNames = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
        $series7dLabels = [];
        $series7dViews = [];
        $series7dClicks = [];
        for ($d = 6; $d >= 0; $d--) {
            $dTs = strtotime("-{$d} days", $nowTs);
            $dKey = date('Y-m-d', $dTs);
            $wIdx = (int)date('w', $dTs);
            $series7dLabels[] = $weekdayNames[$wIdx];
            $series7dViews[] = (int)($tsDaily[$dKey]['views'] ?? 0);
            $series7dClicks[] = (int)($tsDaily[$dKey]['clicks'] ?? 0);
        }

        $series30dLabels = ['Semana 1', 'Semana 2', 'Semana 3', 'Semana 4 (Atual)'];
        $series30dViews = [0, 0, 0, 0];
        $series30dClicks = [0, 0, 0, 0];
        for ($d = 27; $d >= 0; $d--) {
            $dKey = date('Y-m-d', strtotime("-{$d} days", $nowTs));
            $weekIdx = (int)floor((27 - $d) / 7);
            $series30dViews[$weekIdx] += (int)($tsDaily[$dKey]['views'] ?? 0);
            $series30dClicks[$weekIdx] += (int)($tsDaily[$dKey]['clicks'] ?? 0);
        }

        // Horário de pico real (janela de 3 horas com maior soma de pageviews)
        $hourViewsMap = is_array($data['hour_of_day_views'] ?? null) ? $data['hour_of_day_views'] : [];
        $totalHourViews = array_sum($hourViewsMap);
        $peakHours = null;
        if ($totalHourViews > 0) {
            $bestStart = 0;
            $bestSum = -1;
            for ($h = 0; $h < 24; $h++) {
                $h0 = str_pad((string)$h, 2, '0', STR_PAD_LEFT);
                $h1 = str_pad((string)(($h + 1) % 24), 2, '0', STR_PAD_LEFT);
                $h2 = str_pad((string)(($h + 2) % 24), 2, '0', STR_PAD_LEFT);
                $sum = (int)($hourViewsMap[$h0] ?? 0) + (int)($hourViewsMap[$h1] ?? 0) + (int)($hourViewsMap[$h2] ?? 0);
                if ($sum > $bestSum) {
                    $bestSum = $sum;
                    $bestStart = $h;
                }
            }
            $endHour = ($bestStart + 3) % 24;
            $peakHours = [
                'label' => str_pad((string)$bestStart, 2, '0', STR_PAD_LEFT) . 'h00 às ' . str_pad((string)$endHour, 2, '0', STR_PAD_LEFT) . 'h00',
                'views' => $bestSum
            ];
        }

        // Breakdown real de dispositivos
        $devRaw = is_array($data['device_types'] ?? null) ? $data['device_types'] : [];
        $smartphoneCnt = (int)($devRaw['Celular (Mobile)'] ?? 0);
        $tabletCnt = (int)($devRaw['Tablet'] ?? 0);
        $desktopCnt = (int)($devRaw['Computador (Desktop)'] ?? 0);
        $devTotal = $smartphoneCnt + $tabletCnt + $desktopCnt;
        $deviceSummary = null;
        if ($devTotal > 0) {
            $mobileAll = $smartphoneCnt + $tabletCnt;
            $mobilePct = round(($mobileAll / $devTotal) * 100);
            $desktopPct = max(0, 100 - $mobilePct);
            $smartphonePct = round(($smartphoneCnt / $devTotal) * 100);
            $deviceSummary = [
                'total' => $devTotal,
                'mobile_percent' => $mobilePct,
                'smartphone_percent' => $smartphonePct,
                'desktop_percent' => $desktopPct
            ];
        }

        $todayKey = date('Y-m-d');
        $summaryOut = $data['summary'];
        $summaryOut['unique_visitors_total'] = (int)($summaryOut['unique_visitors_total'] ?? 0);
        $summaryOut['unique_visitors_today'] = isset($data['daily_visitor_hashes'][$todayKey]) && is_array($data['daily_visitor_hashes'][$todayKey])
            ? count($data['daily_visitor_hashes'][$todayKey])
            : 0;
        $summaryOut['unique_clicks_total'] = (int)($summaryOut['unique_clicks_total'] ?? 0);
        $summaryOut['unique_clicks_today'] = isset($data['daily_click_hashes'][$todayKey]) && is_array($data['daily_click_hashes'][$todayKey])
            ? count($data['daily_click_hashes'][$todayKey])
            : 0;

        echo json_encode([
            'success' => true,
            'summary' => $summaryOut,
            'locations_brazil_states' => $statesList,
            'locations_brazil_cities' => $citiesList,
            'locations_world' => $worldList,
            'top_courses' => $coursesList,
            'career_test_areas_ascending' => $quizAreasAscending,
            'click_traffic_sources' => $clickTrafficSourcesList,
            'traffic_sources' => $trafficSourcesList,
            'click_origins_pages' => $clickOriginsPagesList,
            'device_types' => $deviceTypesList,
            'device_summary' => $deviceSummary,
            'peak_hours' => $peakHours,
            'traffic_series' => [
                '24h' => ['labels' => $series24hLabels, 'views' => $series24hViews, 'clicks' => $series24hClicks],
                '7d' => ['labels' => $series7dLabels, 'views' => $series7dViews, 'clicks' => $series7dClicks],
                '30d' => ['labels' => $series30dLabels, 'views' => $series30dViews, 'clicks' => $series30dClicks]
            ],
            'utm_campaigns' => $utmCampaignsList,
            'recent_clicks' => $recentClicksList,
            'last_updated' => $data['last_updated'] ?? date('c')
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;

    case 'mediakit_csv':
        $data = loadAnalyticsData($cacheFile);
        
        $totalStudents = 0;
        try {
            if (file_exists(__DIR__ . '/config.php')) {
                require_once __DIR__ . '/config.php';
                $pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
                if ($pdo) {
                    $stmtStudents = $pdo->query("SELECT COUNT(*) FROM students");
                    if ($stmtStudents) {
                        $totalStudents = (int) $stmtStudents->fetchColumn();
                    }
                }
            }
        } catch (Exception $e) {}

        if ($totalStudents === 0 && file_exists(__DIR__ . '/cache_students.json')) {
            $studentData = @json_decode(@file_get_contents(__DIR__ . '/cache_students.json'), true);
            if (!empty($studentData['students'])) {
                $totalStudents = count($studentData['students']);
            }
        }

        $dateStr = date('d/m/Y H:i:s');
        $fileName = 'midia_kit_audiencia_vocepodetudo_' . date('Y_m_d') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM para abrir perfeitamente no Excel
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

        // Cabeçalho Oficial
        fputcsv($out, ['DOSSIÊ DE AUDIÊNCIA & MÍDIA KIT OFICIAL — PORTAL VOCÊ PODE TUDO'], ';');
        fputcsv($out, ['Documento de Comprovação de Tráfego e Métricas de Visitantes'], ';');
        fputcsv($out, ['Data de Emissão', $dateStr], ';');
        fputcsv($out, ['URL Oficial', 'https://www.vocepodetudo.com'], ';');
        fputcsv($out, ['Ambiente', 'Ambiente de Produção Oficial'], ';');
        fputcsv($out, [], ';');

        // 1. Resumo Executivo
        $todayCsvKey = date('Y-m-d');
        $uniqueVisitorsTodayCsv = isset($data['daily_visitor_hashes'][$todayCsvKey]) && is_array($data['daily_visitor_hashes'][$todayCsvKey])
            ? count($data['daily_visitor_hashes'][$todayCsvKey])
            : 0;
        fputcsv($out, ['--- 1. INDICADORES-CHAVE DE AUDIÊNCIA (KPIs) ---'], ';');
        fputcsv($out, ['Indicador de Mídia', 'Total Registrado', 'Descrição'], ';');
        fputcsv($out, ['Visualizações da Home / Catálogo', $data['summary']['home_views'] ?? 0, 'Impressões diretas da vitrine principal de cursos'], ';');
        fputcsv($out, ['Visitantes Únicos (Acumulado)', $data['summary']['unique_visitors_total'] ?? 0, 'Visitantes distintos deduplicados por dia (sem bots)'], ';');
        fputcsv($out, ['Visitantes Únicos (Hoje)', $uniqueVisitorsTodayCsv, 'Visitantes distintos hoje (sem bots)'], ';');
        fputcsv($out, ['Visualizações de Trilhas Guiadas', $data['summary']['tracks_views'] ?? 0, 'Acessos às páginas de primeiro emprego, TI, etc.'], ';');
        fputcsv($out, ['Cliques em Cursos Oficiais (Conversão)', $data['summary']['course_clicks'] ?? 0, 'Cliques no botão Acessar Curso Oficial'], ';');
        fputcsv($out, ['Cliques Únicos em Cursos', $data['summary']['unique_clicks_total'] ?? 0, 'Cliques deduplicados por visitante/curso/dia (sem bots)'], ';');
        fputcsv($out, ['Testes Vocacionais Concluídos', $data['summary']['career_tests_count'] ?? 0, 'Visitantes qualificados que responderam ao teste completo'], ';');
        fputcsv($out, ['Base de Alunos Cadastrados', $totalStudents, 'Alunos registrados com conta e progresso ativo'], ';');
        fputcsv($out, ['Cursos Salvos / Favoritados', $data['summary']['total_favorites'] ?? 0, 'Itens salvos com intenção de estudo'], ';');
        fputcsv($out, [], ';');

        // 2. Estados Brasileiros
        fputcsv($out, ['--- 2. DISTRIBUIÇÃO GEOGRÁFICA NACIONAL (ESTADOS DO BRASIL) ---'], ';');
        fputcsv($out, ['UF', 'Estado', 'Acessos', 'Participação (%)'], ';');
        if (!empty($data['locations_brazil_states'])) {
            $totalSt = array_sum($data['locations_brazil_states']) ?: 1;
            arsort($data['locations_brazil_states']);
            foreach ($data['locations_brazil_states'] as $uf => $cnt) {
                $name = $brazilStateNames[$uf] ?? $uf;
                $pct = round(($cnt / $totalSt) * 100, 1);
                fputcsv($out, array_map('sanitizeCsvField', [$uf, $name, $cnt, $pct . '%']), ';');
            }
        } else {
            fputcsv($out, ['Nenhum dado registrado ainda', '-', 0, '0%'], ';');
        }
        fputcsv($out, [], ';');

        // 3. Top Cidades
        fputcsv($out, ['--- 3. TOP CIDADES DO BRASIL COM MAIS VISITANTES ---'], ';');
        fputcsv($out, ['Cidade', 'Acessos Registrados'], ';');
        if (!empty($data['locations_brazil_cities'])) {
            arsort($data['locations_brazil_cities']);
            foreach (array_slice($data['locations_brazil_cities'], 0, 15, true) as $city => $cnt) {
                fputcsv($out, array_map('sanitizeCsvField', [$city, $cnt]), ';');
            }
        }
        fputcsv($out, [], ';');

        // 4. Países
        fputcsv($out, ['--- 4. ALCANCE GLOBAL (PAÍSES) ---'], ';');
        fputcsv($out, ['País', 'Acessos Registrados'], ';');
        if (!empty($data['locations_world'])) {
            arsort($data['locations_world']);
            foreach ($data['locations_world'] as $country => $cnt) {
                fputcsv($out, array_map('sanitizeCsvField', [$country, $cnt]), ';');
            }
        }
        fputcsv($out, [], ';');

        // 5. Interesses Vocacionais
        fputcsv($out, ['--- 5. PERFIL DE INTERESSES E AFINIDADES DOS VISITANTES (TESTE VOCACIONAL) ---'], ';');
        fputcsv($out, ['Área Profissional', 'Direcionamentos', 'Participação (%)'], ';');
        if (!empty($data['career_test_areas'])) {
            $totalQ = array_sum($data['career_test_areas']) ?: 1;
            arsort($data['career_test_areas']);
            foreach ($data['career_test_areas'] as $k => $cnt) {
                $title = $careerAreaTitles[$k] ?? ucfirst($k);
                $pct = round(($cnt / $totalQ) * 100, 1);
                fputcsv($out, array_map('sanitizeCsvField', [$title, $cnt, $pct . '%']), ';');
            }
        }
        fputcsv($out, [], ';');

        // 6. Ranking de Cursos Mais Procurados
        fputcsv($out, ['--- 6. CURSOS DE MAIOR ENGAJAMENTO E CLIQUES ---'], ';');
        fputcsv($out, ['Posição', 'Nome do Curso', 'Instituição Parceira', 'Categoria', 'Cliques Oficiais'], ';');
        if (!empty($data['top_courses'])) {
            uasort($data['top_courses'], function($a, $b) {
                return ($b['clicks'] ?? 0) <=> ($a['clicks'] ?? 0);
            });
            $rank = 1;
            foreach (array_slice($data['top_courses'], 0, 20, true) as $c) {
                fputcsv($out, array_map('sanitizeCsvField', [$rank++, $c['title'] ?? '', $c['provider'] ?? '', $c['category'] ?? '', $c['clicks'] ?? 0]), ';');
            }
        }

        fputcsv($out, [], ';');

        // 7. Catálogo de Formatos Publicitários (IAB & Nativos)
        fputcsv($out, ['--- 7. CATÁLOGO DE ESPAÇOS PUBLICITÁRIOS (PADRÃO IAB) ---'], ';');
        fputcsv($out, ['Formato', 'Dimensões (Desktop / Mobile)', 'Posicionamento', 'Peso Máximo', 'CTR Médio Histórico'], ';');
        fputcsv($out, ['Super Leaderboard Topo', '728x90 / 320x100', 'Acima da dobra em todas as páginas', '150 KB', '1,8% a 2,5%'], ';');
        fputcsv($out, ['Card Patrocinado Nativo In-Feed', '300x250 ou Fluido', 'Integrado na grade de cursos e vagas', '100 KB', '3,8% a 5,2%'], ';');
        fputcsv($out, ['Half-Page Lateral (Skyscraper)', '300x600 (Sticky)', 'Barra lateral fixa nos artigos do Blog', '200 KB', '2,2% a 3,1%'], ';');
        fputcsv($out, ['Billboard Intertítulo Editorial', '970x250 / 300x250', 'Entre seções estratégicas na Home', '200 KB', '2,0% a 2,9%'], ';');
        fputcsv($out, ['Push Notification Segmentada', 'Texto + Ícone + Link', 'Direto na tela de smartphones/desktop', '-', '6,5% a 9,8%'], ';');
        fputcsv($out, [], ';');

        // 8. Patrocínio Exclusivo de Ferramentas (Naming Rights)
        fputcsv($out, ['--- 8. NAMING RIGHTS & PATROCÍNIO EXCLUSIVO DE FERRAMENTAS ---'], ';');
        fputcsv($out, ['Ferramenta', 'Tempo Médio de Uso', 'Benefício para o Patrocinador', 'Exclusividade'], ';');
        fputcsv($out, ['Criador de Currículos ATS', '12 a 15 minutos', 'Logo no topo + Selo timbrado no PDF exportado', '100% Share of Voice (Setorial)'], ';');
        fputcsv($out, ['Simulador de Entrevistas com IA', '8 a 10 minutos', 'Apresentado por [Marca] + Dica patrocinada entre rodadas', '100% Share of Voice (Setorial)'], ';');
        fputcsv($out, ['Calculadora Trabalhista CLT/PJ', '5 a 7 minutos', 'Calculadora apoiada por [Marca] + Banner contextual', '100% Share of Voice (Setorial)'], ';');
        fputcsv($out, [], ';');

        // 9. Modelos Comerciais & Brand Safety
        fputcsv($out, ['--- 9. DIRETRIZES COMERCIAIS & BRAND SAFETY ---'], ';');
        fputcsv($out, ['Item', 'Diretriz Oficial'], ';');
        fputcsv($out, ['Modelos Aceitos', 'CPM (Custo por Mil), CPC (Custo por Clique), Fixo Mensal (Tenancy) e Publieditoriais'], ';');
        fputcsv($out, ['Formatos Criativos', 'JPG, PNG, GIF, HTML5 (ZIP), Google Ad Manager e Third-Party Tags seguras (SSL)'], ';');
        fputcsv($out, ['Prazo de Homologação', 'Envio com no mínimo 48 horas úteis de antecedência'], ';');
        fputcsv($out, ['Classificação Brand Safety', 'Tier 1 (Máximo) — 100% Educacional, zero violência, zero política partidária'], ';');
        fputcsv($out, ['Conformidade LGPD', 'Total conformidade com a Lei Geral de Proteção de Dados (Lei nº 13.709/2018)'], ';');
        fputcsv($out, ['Contato Comercial', 'comercial@vocepodetudo.com — WhatsApp: (11) 99999-9999'], ';');
        fputcsv($out, ['Página Pública do Mídia Kit', 'https://vocepodetudo.com/midia-kit'], ';');
        fputcsv($out, [], ';');

        fputcsv($out, ['Autenticidade', 'Dados certificados diretamente pelo sistema de telemetria do Portal Você Pode Tudo'], ';');
        fclose($out);
        exit;

    case 'reset':
        if ($method !== 'POST') {
            jsonResponse(['error' => true, 'message' => 'Método não permitido. Utilize POST.'], 405);
        }
        requireAdminPermission('system', 'create_edit');
        $fresh = getDefaultAnalyticsData();
        saveAnalyticsData($cacheFile, $fresh);
        echo json_encode(['success' => true, 'message' => 'Métricas reiniciadas com sucesso.', 'data' => $fresh]);
        exit;
}
