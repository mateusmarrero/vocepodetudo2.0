<?php
/**
 * api/check_course_links.php
 * Verificador Automático de Links Externos dos Cursos (Link Checker)
 * Portal Você Pode Tudo
 */

declare(strict_types=1);

date_default_timezone_set('America/Sao_Paulo');
@set_time_limit(180);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/config.php';
vptApplyCors();

$action = $_GET['action'] ?? $_POST['action'] ?? 'report';
$isCli = (php_sapi_name() === 'cli' || empty($_SERVER['REMOTE_ADDR']));

if ($isCli || ($action === 'run' && vptVerifyCronKey(CRON_SECRET_LINKS))) {
    // Execução autorizada via CLI ou Cron Key
} else {
    requireAdminPermission('courses', $action === 'run' ? 'create_edit' : 'view');
}

$reportFile = __DIR__ . '/cache_links_report.json';

if ($action === 'report') {
    if (file_exists($reportFile)) {
        $data = json_decode((string)@file_get_contents($reportFile), true);
        if (is_array($data)) {
            echo json_encode(['success' => true, 'report' => $data], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    echo json_encode(['success' => true, 'report' => null], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'run') {
    $coursesFile = file_exists(__DIR__ . '/cache_courses.json') ? __DIR__ . '/cache_courses.json' : __DIR__ . '/seed_courses.json';
    $courses = json_decode((string)@file_get_contents($coursesFile), true) ?: [];
    $active = array_values(array_filter($courses, fn($c) => !empty($c['url']) && (!isset($c['isActive']) || $c['isActive'])));

    // Agrupar por URL única para evitar checar a mesma URL dezenas de vezes
    $urlMap = [];
    foreach ($active as $c) {
        $u = trim((string)$c['url']);
        if (!isset($urlMap[$u])) {
            $urlMap[$u] = [];
        }
        $urlMap[$u][] = ['id' => $c['id'], 'title' => $c['title'], 'provider' => $c['provider'] ?? ''];
    }

    $urls = array_keys($urlMap);
    $batchSize = 15;
    $broken = [];
    $okCount = 0;

    for ($offset = 0; $offset < count($urls); $offset += $batchSize) {
        $slice = array_slice($urls, $offset, $batchSize);
        $mh = curl_multi_init();
        $handles = [];
        $blockedUrls = [];
        foreach ($slice as $u) {
            if (!isSafePublicUrl($u)) {
                $blockedUrls[$u] = true;
                continue;
            }
            $ch = curl_init($u);
            curl_setopt($ch, CURLOPT_NOBODY, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 4);
            curl_setopt($ch, CURLOPT_TIMEOUT, 7);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            if (defined('CURLPROTO_HTTP') && defined('CURLPROTO_HTTPS')) {
                curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
                curl_setopt($ch, CURLOPT_REDIR_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
            }
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; VocePodeTudo-LinkChecker/1.0)');
            curl_multi_add_handle($mh, $ch);
            $handles[$u] = $ch;
        }

        foreach (array_keys($blockedUrls) as $bu) {
            foreach ($urlMap[$bu] as $courseRef) {
                $broken[] = [
                    'id' => $courseRef['id'],
                    'title' => $courseRef['title'],
                    'provider' => $courseRef['provider'],
                    'url' => $bu,
                    'http_code' => 0,
                    'error' => 'Bloqueado (Anti-SSRF)'
                ];
            }
        }

        $running = null;
        do {
            curl_multi_exec($mh, $running);
            curl_multi_select($mh, 0.2);
        } while ($running > 0);

        foreach ($handles as $u => $ch) {
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);

            // 200-399 ou 403/405/429 (alguns sites bloqueiam HEAD/bots mas existem) são considerados ativos; se falhar no HEAD, tenta GET leve antes de marcar como quebrado
            if (!($code >= 200 && $code < 400 || in_array($code, [403, 405, 429], true))) {
                $chGet = curl_init($u);
                curl_setopt($chGet, CURLOPT_NOBODY, false);
                curl_setopt($chGet, CURLOPT_RANGE, '0-2047');
                curl_setopt($chGet, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($chGet, CURLOPT_MAXREDIRS, 4);
                curl_setopt($chGet, CURLOPT_TIMEOUT, 12);
                curl_setopt($chGet, CURLOPT_CONNECTTIMEOUT, 6);
                curl_setopt($chGet, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($chGet, CURLOPT_SSL_VERIFYPEER, true);
                curl_setopt($chGet, CURLOPT_SSL_VERIFYHOST, 2);
                if (defined('CURLPROTO_HTTP') && defined('CURLPROTO_HTTPS')) {
                    curl_setopt($chGet, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
                    curl_setopt($chGet, CURLOPT_REDIR_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
                }
                curl_setopt($chGet, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36');
                curl_exec($chGet);
                $codeGet = (int)curl_getinfo($chGet, CURLINFO_HTTP_CODE);
                $errGet = curl_error($chGet);
                curl_close($chGet);
                if ($codeGet > 0) {
                    $code = $codeGet;
                    $err = $errGet;
                }
            }

            if ($code >= 200 && $code < 400 || in_array($code, [403, 405, 429], true)) {
                $okCount += count($urlMap[$u]);
            } else {
                foreach ($urlMap[$u] as $courseRef) {
                    $broken[] = [
                        'id' => $courseRef['id'],
                        'title' => $courseRef['title'],
                        'provider' => $courseRef['provider'],
                        'url' => $u,
                        'http_code' => $code,
                        'error' => $err ?: ($code === 0 ? 'Timeout / DNS' : "HTTP $code")
                    ];
                }
            }
        }
        curl_multi_close($mh);
    }

    $report = [
        'checked_at' => date('c'),
        'total_courses' => count($active),
        'unique_urls' => count($urls),
        'ok_courses' => $okCount,
        'broken_count' => count($broken),
        'broken' => array_slice($broken, 0, 50)
    ];

    @file_put_contents($reportFile, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    if (($_GET['silent'] ?? '') === '1') {
        http_response_code(200);
        exit;
    }

    echo json_encode(['success' => true, 'report' => $report], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Ação inválida.'], JSON_UNESCAPED_UNICODE);
