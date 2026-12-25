<?php
/**
 * API da Área do Aluno & Acompanhamento de Desenvolvimento
 * Portal Você Pode Tudo
 * 
 * Funcionalidades:
 * - Cadastro e Login seguro de alunos (BCRYPT + JWT)
 * - Histórico completo de Testes Vocacionais com pontuações
 * - Acompanhamento de Cursos (Salvos, Em Andamento, Concluídos)
 * - Registro de Horas Acumuladas e Links de Certificados
 * - Sincronização automática com dados prévios do visitante
 * - Arquitetura Híbrida e Resiliente: Conexão direta MySQL (PDO) com contingência automática em arquivo protegido
 * - Conformidade total com LGPD (exclusão de conta e dados em 1 clique)
 */

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/config.php';
vptApplyCors();

$action = $_GET['action'] ?? 'me';
$method = $_SERVER['REQUEST_METHOD'];

// Obter dados da requisição (JSON ou POST/GET)
$inputRaw = file_get_contents('php://input');
$inputJson = json_decode($inputRaw, true);
$input = is_array($inputJson) ? array_merge($_GET, $inputJson) : array_merge($_GET, $_POST);

$cacheFile = __DIR__ . '/cache_students.json';

// Helper para ler arquivo de contingência
function loadStudentFileData($file) {
    if (file_exists($file)) {
        $content = @file_get_contents($file);
        if ($content) {
            $json = json_decode($content, true);
            if (is_array($json) && isset($json['students'])) {
                return $json;
            }
        }
    }
    return [
        'students' => [],
        'career_tests' => [],
        'student_courses' => []
    ];
}

// Helper para salvar arquivo de contingência
function saveStudentFileData($file, $data) {
    return @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

// Tentar obter conexão ativa com o banco MySQL
$pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;

// Se MySQL estiver conectado, garante as tabelas
if ($pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `students` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(100) NOT NULL,
                `email` VARCHAR(150) NOT NULL UNIQUE,
                `phone` VARCHAR(30) NULL,
                `password_hash` VARCHAR(255) NOT NULL,
                `avatar_color` VARCHAR(20) DEFAULT '#002776',
                `goal` VARCHAR(50) DEFAULT 'primeiro_emprego',
                `device_preference` VARCHAR(20) DEFAULT 'ambos',
                `weekly_hours` VARCHAR(20) DEFAULT '5-10h',
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `last_login_at` TIMESTAMP NULL,
                INDEX `idx_email` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS `student_career_tests` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `student_id` INT NOT NULL,
                `primary_area` VARCHAR(50) NOT NULL,
                `secondary_area` VARCHAR(50) NULL,
                `scores_json` TEXT NOT NULL,
                `recommended_track` VARCHAR(50) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_student_test` (`student_id`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS `student_courses` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `student_id` INT NOT NULL,
                `course_id` VARCHAR(64) NOT NULL,
                `status` ENUM('saved', 'in_progress', 'completed') DEFAULT 'saved',
                `workload_hours` INT DEFAULT 10,
                `started_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `completed_at` TIMESTAMP NULL,
                `certificate_url` VARCHAR(500) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uk_student_course` (`student_id`, `course_id`),
                INDEX `idx_student_status` (`student_id`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Migração suave: garante colunas phone e is_active se a tabela já existir sem elas
        try {
            $colCheck = $pdo->query("SHOW COLUMNS FROM `students` LIKE 'phone'");
            if ($colCheck && $colCheck->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `students` ADD COLUMN `phone` VARCHAR(30) NULL AFTER `email`");
            }
            $actCheck = $pdo->query("SHOW COLUMNS FROM `students` LIKE 'is_active'");
            if ($actCheck && $actCheck->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `students` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `password_hash`");
            }
        } catch (Exception $eCol) {}
    } catch (Exception $e) {
        // Se der erro de criação de tabela, desativa PDO temporariamente
        $pdo = null;
    }
}

try {
    switch ($action) {
        // ==========================================
        // 1. CADASTRO DE ALUNO (REGISTRO)
        // ==========================================
        case 'register':
            if ($method !== 'POST') {
                jsonResponse(['error' => true, 'message' => 'Método inválido. O cadastro de alunos exige requisição POST.'], 405);
            }
            vptEnforceRateLimit('student_register', vptGetClientIp(), 8, 900);

            // Credenciais lidas estritamente do corpo da requisição
            $bodyData = is_array($inputJson) ? $inputJson : $_POST;
            $name = trim($bodyData['name'] ?? $input['name'] ?? '');
            $email = strtolower(trim($bodyData['email'] ?? $input['email'] ?? ''));
            $phone = trim($bodyData['phone'] ?? $input['phone'] ?? '');
            $password = trim($bodyData['password'] ?? '');

            if (empty($name) || strlen($name) < 2) {
                jsonResponse(['error' => true, 'message' => 'Por favor, informe seu nome completo.'], 400);
            }
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                jsonResponse(['error' => true, 'message' => 'Por favor, informe um e-mail válido.'], 400);
            }

            // Validação opcional de Telefone Celular (minimização de dados LGPD)
            $phoneDigits = preg_replace('/\D/', '', $phone);
            $formattedPhone = '';
            if ($phoneDigits !== '') {
                if (strlen($phoneDigits) < 10 || strlen($phoneDigits) > 11) {
                    jsonResponse(['error' => true, 'message' => 'Por favor, informe um número de telefone celular válido com DDD (ex: (11) 98765-4321).'], 400);
                }
                $formattedPhone = strlen($phoneDigits) === 11
                    ? preg_replace('/^(\d{2})(\d{5})(\d{4})$/', '($1) $2-$3', $phoneDigits)
                    : preg_replace('/^(\d{2})(\d{4})(\d{4})$/', '($1) $2-$3', $phoneDigits);
            }

            if (empty($password) || strlen($password) < 6) {
                jsonResponse(['error' => true, 'message' => 'A senha deve ter pelo menos 6 caracteres.'], 400);
            }

            $colors = ['#002776', '#009639', '#6b21a8', '#0369a1', '#b45309', '#be123c'];
            $avatarColor = $colors[array_rand($colors)];
            $hash = function_exists('vptHashPassword') ? vptHashPassword($password) : password_hash($password, PASSWORD_BCRYPT);
            $goal = trim($input['goal'] ?? 'primeiro_emprego');

            if ($pdo) {
                // Modo MySQL
                $stmt = $pdo->prepare("SELECT id FROM students WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    jsonResponse(['error' => true, 'message' => 'Este e-mail já está cadastrado. Faça login ou use outro e-mail.'], 409);
                }

                $insert = $pdo->prepare("
                    INSERT INTO students (name, email, phone, password_hash, avatar_color, goal, last_login_at)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                $insert->execute([$name, $email, $formattedPhone, $hash, $avatarColor, $goal]);
                $studentId = (int) $pdo->lastInsertId();

                // Salvar teste inicial se houver
                $initialTestScores = !empty($input['initial_test']['scores']) ? $input['initial_test']['scores'] : (!empty($input['initial_scores']) ? json_decode($input['initial_scores'], true) : null);
                $initialPrimary = !empty($input['initial_test']['primary_area']) ? $input['initial_test']['primary_area'] : ($input['initial_primary_area'] ?? '');

                if (!empty($initialPrimary)) {
                    $pArea = trim($initialPrimary);
                    $sArea = trim($input['initial_test']['secondary_area'] ?? ($input['initial_secondary_area'] ?? ''));
                    $scoresJson = is_string($initialTestScores) ? $initialTestScores : json_encode($initialTestScores ?? [], JSON_UNESCAPED_UNICODE);
                    $track = trim($input['initial_test']['recommended_track'] ?? ($input['initial_track'] ?? ''));
                    $pdo->prepare("INSERT INTO student_career_tests (student_id, primary_area, secondary_area, scores_json, recommended_track) VALUES (?, ?, ?, ?, ?)")
                        ->execute([$studentId, $pArea, $sArea, $scoresJson, $track]);
                }

                // Salvar cursos favoritados prévios
                $favCourses = !empty($input['initial_courses']) ? $input['initial_courses'] : (!empty($input['initial_courses_csv']) ? explode(',', $input['initial_courses_csv']) : []);
                if (!empty($favCourses) && is_array($favCourses)) {
                    $stmtC = $pdo->prepare("INSERT IGNORE INTO student_courses (student_id, course_id, status, workload_hours) VALUES (?, ?, 'saved', ?)");
                    foreach ($favCourses as $c) {
                        $cId = is_array($c) ? ($c['id'] ?? '') : (string) $c;
                        $wHours = is_array($c) ? (int) ($c['workload_hours'] ?? 10) : 10;
                        if (!empty($cId)) $stmtC->execute([$studentId, $cId, $wHours]);
                    }
                }
            } else {
                // Modo Contingência em Arquivo Protegido
                $fData = loadStudentFileData($cacheFile);
                foreach ($fData['students'] as $st) {
                    if (strtolower($st['email']) === $email) {
                        jsonResponse(['error' => true, 'message' => 'Este e-mail já está cadastrado. Faça login ou use outro e-mail.'], 409);
                    }
                }

                $studentId = count($fData['students']) + 1;
                $newStudent = [
                    'id' => $studentId,
                    'name' => $name,
                    'email' => $email,
                    'phone' => $formattedPhone,
                    'password_hash' => $hash,
                    'avatar_color' => $avatarColor,
                    'goal' => $goal,
                    'created_at' => date('c'),
                    'last_login_at' => date('c')
                ];
                $fData['students'][] = $newStudent;

                $initialTestScores = !empty($input['initial_test']['scores']) ? $input['initial_test']['scores'] : (!empty($input['initial_scores']) ? json_decode($input['initial_scores'], true) : null);
                $initialPrimary = !empty($input['initial_test']['primary_area']) ? $input['initial_test']['primary_area'] : ($input['initial_primary_area'] ?? '');

                if (!empty($initialPrimary)) {
                    $fData['career_tests'][] = [
                        'id' => count($fData['career_tests']) + 1,
                        'student_id' => $studentId,
                        'primary_area' => trim($initialPrimary),
                        'secondary_area' => trim($input['initial_test']['secondary_area'] ?? ($input['initial_secondary_area'] ?? '')),
                        'scores' => is_array($initialTestScores) ? $initialTestScores : (json_decode($initialTestScores ?? '{}', true) ?: []),
                        'recommended_track' => trim($input['initial_test']['recommended_track'] ?? ($input['initial_track'] ?? '')),
                        'created_at' => date('c')
                    ];
                }

                $favCourses = !empty($input['initial_courses']) ? $input['initial_courses'] : (!empty($input['initial_courses_csv']) ? explode(',', $input['initial_courses_csv']) : []);
                if (!empty($favCourses) && is_array($favCourses)) {
                    foreach ($favCourses as $c) {
                        $cId = is_array($c) ? ($c['id'] ?? '') : (string) $c;
                        $wHours = is_array($c) ? (int) ($c['workload_hours'] ?? 10) : 10;
                        if (!empty($cId)) {
                            $fData['student_courses'][] = [
                                'id' => count($fData['student_courses']) + 1,
                                'student_id' => $studentId,
                                'course_id' => $cId,
                                'status' => 'saved',
                                'workload_hours' => $wHours,
                                'certificate_url' => '',
                                'started_at' => date('c'),
                                'completed_at' => null,
                                'created_at' => date('c')
                            ];
                        }
                    }
                }

                saveStudentFileData($cacheFile, $fData);
            }

            $token = generateStudentToken($studentId, $name, $email);
            if (function_exists('vptSetAuthCookies')) {
                vptSetAuthCookies('vpt_student_token', $token, 86400 * 7);
            }

            jsonResponse([
                'success' => true,
                'message' => 'Conta criada com sucesso! Bem-vindo ao Você Pode Tudo.',
                'token' => $token,
                'student' => [
                    'id' => $studentId,
                    'name' => $name,
                    'email' => $email,
                    'phone' => $formattedPhone,
                    'avatar_color' => $avatarColor,
                    'goal' => $goal
                ]
            ]);
            break;

        // ==========================================
        // 2. LOGIN DO ALUNO
        // ==========================================
        case 'login':
            if ($method !== 'POST') {
                jsonResponse(['error' => true, 'message' => 'Método inválido. O login de alunos exige requisição POST.'], 405);
            }

            // Credenciais lidas estritamente do corpo da requisição
            $bodyData = is_array($inputJson) ? $inputJson : $_POST;
            $email = strtolower(trim($bodyData['email'] ?? ''));
            $password = trim($bodyData['password'] ?? '');

            if (empty($email) || empty($password)) {
                jsonResponse(['error' => true, 'message' => 'Informe seu e-mail e senha cadastrados.'], 400);
            }
            vptEnforceRateLimit('student_login', vptGetClientIp() . ':' . $email, 8, 300);

            $student = null;
            if ($pdo) {
                $stmt = $pdo->prepare("SELECT id, name, email, phone, password_hash, is_active, avatar_color, goal FROM students WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $student = $stmt->fetch();
                if ($student) {
                    $pdo->prepare("UPDATE students SET last_login_at = NOW() WHERE id = ?")->execute([$student['id']]);
                }
            } else {
                $fData = loadStudentFileData($cacheFile);
                foreach ($fData['students'] as &$st) {
                    if (strtolower($st['email']) === $email) {
                        $student = $st;
                        $st['last_login_at'] = date('c');
                        saveStudentFileData($cacheFile, $fData);
                        break;
                    }
                }
            }

            $passOk = false;
            $studentNeedsRehash = false;
            if ($student && !empty($student['password_hash'])) {
                $storedStudentHash = (string)$student['password_hash'];
                if (password_verify($password, $storedStudentHash)) {
                    $passOk = true;
                    $studentNeedsRehash = function_exists('vptPasswordNeedsRehash') && vptPasswordNeedsRehash($storedStudentHash);
                } elseif (strlen($storedStudentHash) === 64 && ctype_xdigit($storedStudentHash)) {
                    if (hash_equals(strtolower($storedStudentHash), hash('sha256', $password))) {
                        $passOk = true;
                        $studentNeedsRehash = true;
                    }
                }
            } else {
                password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            }

            if (!$student || !$passOk) {
                usleep(200000); // 200ms anti-bruteforce
                jsonResponse(['error' => true, 'message' => 'E-mail ou senha incorretos.'], 401);
            }

            if ($studentNeedsRehash && function_exists('vptHashPassword')) {
                $newStudentHash = vptHashPassword($password);
                if ($pdo) {
                    try {
                        $pdo->prepare("UPDATE students SET password_hash = ? WHERE id = ?")->execute([$newStudentHash, $student['id']]);
                    } catch (Throwable $e) {}
                } else {
                    $fData = loadStudentFileData($cacheFile);
                    foreach ($fData['students'] as &$stRehash) {
                        if ((int)$stRehash['id'] === (int)$student['id']) {
                            $stRehash['password_hash'] = $newStudentHash;
                            break;
                        }
                    }
                    saveStudentFileData($cacheFile, $fData);
                }
            }

            if (isset($student['is_active']) && (int)$student['is_active'] === 0) {
                jsonResponse(['error' => true, 'message' => 'Sua conta de aluno está temporariamente suspensa.'], 403);
            }

            $token = generateStudentToken($student['id'], $student['name'], $student['email']);
            if (function_exists('vptSetAuthCookies')) {
                vptSetAuthCookies('vpt_student_token', $token, 86400 * 7);
            }

            jsonResponse([
                'success' => true,
                'message' => 'Login realizado com sucesso!',
                'token' => $token,
                'student' => [
                    'id' => (int) $student['id'],
                    'name' => $student['name'],
                    'email' => $student['email'],
                    'phone' => $student['phone'] ?? '',
                    'avatar_color' => $student['avatar_color'] ?? '#002776',
                    'goal' => $student['goal'] ?? 'primeiro_emprego'
                ]
            ]);
            break;

        // ==========================================
        // 2.1 LOGIN COM GOOGLE (SIGN IN WITH GOOGLE)
        // ==========================================
        case 'google_login':
            if ($method !== 'POST') {
                jsonResponse(['error' => true, 'message' => 'Método inválido. Requer requisição POST.'], 405);
            }
            vptEnforceRateLimit('student_google_login', vptGetClientIp(), 15, 300);

            $bodyData = is_array($inputJson) ? $inputJson : $_POST;
            $credential = trim($bodyData['credential'] ?? '');

            if (empty($credential)) {
                jsonResponse(['error' => true, 'message' => 'Token do Google não fornecido.'], 400);
            }

            $googlePayload = null;
            // 1. Tentar validação via API oficial do Google
            $verifyUrl = "https://oauth2.googleapis.com/tokeninfo?id_token=" . urlencode($credential);
            $ctx = stream_context_create([
                'http' => [
                    'timeout' => 6,
                    'ignore_errors' => true
                ]
            ]);
            $verifyRes = @file_get_contents($verifyUrl, false, $ctx);
            if ($verifyRes) {
                $parsed = json_decode($verifyRes, true);
                if (is_array($parsed) && !empty($parsed['email'])) {
                    $googlePayload = $parsed;
                }
            }

            // Segurança P0: Fallback inseguro sem assinatura criptográfica foi removido.

            if (!$googlePayload || empty($googlePayload['email'])) {
                jsonResponse(['error' => true, 'message' => 'Token do Google inválido ou expirado.'], 401);
            }

            $expectedGoogleClientId = vptSecret('GOOGLE_CLIENT_ID');
            if (empty($expectedGoogleClientId) || ($googlePayload['aud'] ?? '') !== $expectedGoogleClientId || ($googlePayload['email_verified'] ?? '') !== 'true') {
                jsonResponse(['error' => true, 'message' => 'Token do Google não pertence a esta aplicação ou e-mail não verificado.'], 401);
            }

            $email = strtolower(trim($googlePayload['email']));
            $name = trim($googlePayload['name'] ?? $googlePayload['given_name'] ?? 'Aluno');
            $avatarColor = '#002776';

            $student = null;
            $isNew = false;

            if ($pdo) {
                $stmt = $pdo->prepare("SELECT id, name, email, phone, is_active, avatar_color, goal FROM students WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $student = $stmt->fetch();

                if ($student) {
                    if (isset($student['is_active']) && (int)$student['is_active'] === 0) {
                        jsonResponse(['error' => true, 'message' => 'Sua conta de aluno está temporariamente suspensa.'], 403);
                    }
                    $pdo->prepare("UPDATE students SET last_login_at = NOW() WHERE id = ?")->execute([$student['id']]);
                } else {
                    $isNew = true;
                    $randomHash = function_exists('vptHashPassword') ? vptHashPassword(bin2hex(random_bytes(16))) : password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);
                    $insertStmt = $pdo->prepare("
                        INSERT INTO students (name, email, phone, password_hash, avatar_color, goal, last_login_at)
                        VALUES (?, ?, ?, ?, ?, 'primeiro_emprego', NOW())
                    ");
                    $insertStmt->execute([$name, $email, '(Google Auth)', $randomHash, $avatarColor]);
                    $newId = (int) $pdo->lastInsertId();

                    $student = [
                        'id' => $newId,
                        'name' => $name,
                        'email' => $email,
                        'phone' => '(Google Auth)',
                        'avatar_color' => $avatarColor,
                        'goal' => 'primeiro_emprego'
                    ];

                    $favCourses = !empty($bodyData['initial_courses']) ? $bodyData['initial_courses'] : [];
                    if (!empty($favCourses) && is_array($favCourses)) {
                        $cStmt = $pdo->prepare("
                            INSERT IGNORE INTO student_courses (student_id, course_id, status, workload_hours, started_at)
                            VALUES (?, ?, 'saved', ?, NOW())
                        ");
                        foreach ($favCourses as $c) {
                            $cId = is_array($c) ? ($c['id'] ?? '') : (string) $c;
                            $wHours = is_array($c) ? (int) ($c['workload_hours'] ?? 10) : 10;
                            if (!empty($cId)) {
                                $cStmt->execute([$newId, $cId, $wHours]);
                            }
                        }
                    }
                }
            } else {
                $fData = loadStudentFileData($cacheFile);
                foreach ($fData['students'] as &$st) {
                    if (strtolower($st['email']) === $email) {
                        $student = $st;
                        $st['last_login_at'] = date('c');
                        saveStudentFileData($cacheFile, $fData);
                        break;
                    }
                }

                if (!$student) {
                    $isNew = true;
                    $studentId = count($fData['students']) + 1;
                    $student = [
                        'id' => $studentId,
                        'name' => $name,
                        'email' => $email,
                        'phone' => '(Google Auth)',
                        'password_hash' => function_exists('vptHashPassword') ? vptHashPassword(bin2hex(random_bytes(16))) : password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
                        'avatar_color' => $avatarColor,
                        'goal' => 'primeiro_emprego',
                        'created_at' => date('c'),
                        'last_login_at' => date('c')
                    ];
                    $fData['students'][] = $student;
                    saveStudentFileData($cacheFile, $fData);
                }
            }

            $token = generateStudentToken($student['id'], $student['name'], $student['email']);
            if (function_exists('vptSetAuthCookies')) {
                vptSetAuthCookies('vpt_student_token', $token, 86400 * 7);
            }

            jsonResponse([
                'success' => true,
                'message' => $isNew ? 'Conta criada com sucesso via Google!' : 'Login realizado com sucesso via Google!',
                'token' => $token,
                'is_new' => $isNew,
                'student' => [
                    'id' => (int) $student['id'],
                    'name' => $student['name'],
                    'email' => $student['email'],
                    'phone' => $student['phone'] ?? '',
                    'avatar_color' => $student['avatar_color'] ?? '#002776',
                    'goal' => $student['goal'] ?? 'primeiro_emprego'
                ]
            ]);
            break;

        // ==========================================
        // 3. MEU PERFIL (VERIFICAÇÃO DE SESSÃO)
        // ==========================================
        case 'me':
            $auth = requireStudentAuth();
            $studentId = (int) $auth['sub'];

            $student = null;
            if ($pdo) {
                $stmt = $pdo->prepare("SELECT id, name, email, phone, is_active, avatar_color, goal, created_at FROM students WHERE id = ? LIMIT 1");
                $stmt->execute([$studentId]);
                $student = $stmt->fetch();
                if ($student && isset($student['is_active']) && (int)$student['is_active'] === 0) {
                    jsonResponse(['error' => true, 'message' => 'Sua conta de aluno está temporariamente suspensa.'], 403);
                }
                if ($student) unset($student['is_active']);
            } else {
                $fData = loadStudentFileData($cacheFile);
                foreach ($fData['students'] as $st) {
                    if ((int)$st['id'] === $studentId) {
                        $student = [
                            'id' => (int) $st['id'],
                            'name' => $st['name'],
                            'email' => $st['email'],
                            'phone' => $st['phone'] ?? '',
                            'avatar_color' => $st['avatar_color'],
                            'goal' => $st['goal'],
                            'created_at' => $st['created_at']
                        ];
                        break;
                    }
                }
            }

            if (!$student) {
                jsonResponse(['error' => true, 'message' => 'Aluno não encontrado.'], 404);
            }

            jsonResponse([
                'success' => true,
                'student' => $student
            ]);
            break;

        // ==========================================
        // 4. DASHBOARD COMPLETO DO ALUNO
        // ==========================================
        case 'dashboard':
            $auth = requireStudentAuth();
            $studentId = (int) $auth['sub'];

            $student = null;
            $tests = [];
            $courses = [];

            if ($pdo) {
                $stmt = $pdo->prepare("SELECT id, name, email, phone, is_active, avatar_color, goal, created_at FROM students WHERE id = ? LIMIT 1");
                $stmt->execute([$studentId]);
                $student = $stmt->fetch();
                if ($student && isset($student['is_active']) && (int)$student['is_active'] === 0) {
                    jsonResponse(['error' => true, 'message' => 'Sua conta de aluno está temporariamente suspensa.'], 403);
                }
                if ($student) unset($student['is_active']);

                $stmtTests = $pdo->prepare("SELECT id, primary_area, secondary_area, scores_json, recommended_track, created_at FROM student_career_tests WHERE student_id = ? ORDER BY created_at DESC");
                $stmtTests->execute([$studentId]);
                $testsRaw = $stmtTests->fetchAll();
                foreach ($testsRaw as $t) {
                    $t['scores'] = json_decode($t['scores_json'], true) ?? [];
                    unset($t['scores_json']);
                    $tests[] = $t;
                }

                $stmtCourses = $pdo->prepare("
                    SELECT 
                        sc.id as student_course_id,
                        sc.course_id,
                        sc.status,
                        sc.workload_hours,
                        sc.started_at,
                        sc.completed_at,
                        sc.certificate_url,
                        COALESCE(c.title, 'Curso Oficial') as title,
                        COALESCE(c.provider, 'Instituição Parceira') as provider,
                        COALESCE(c.category, 'Geral') as category,
                        COALESCE(c.url, '') as url
                    FROM student_courses sc
                    LEFT JOIN courses c ON sc.course_id = c.id
                    WHERE sc.student_id = ?
                    ORDER BY sc.created_at DESC
                ");
                $stmtCourses->execute([$studentId]);
                $courses = $stmtCourses->fetchAll();
            } else {
                $fData = loadStudentFileData($cacheFile);
                foreach ($fData['students'] as $st) {
                    if ((int)$st['id'] === $studentId) {
                        $student = [
                            'id' => (int) $st['id'],
                            'name' => $st['name'],
                            'email' => $st['email'],
                            'phone' => $st['phone'] ?? '',
                            'avatar_color' => $st['avatar_color'] ?? '#002776',
                            'goal' => $st['goal'] ?? 'primeiro_emprego',
                            'created_at' => $st['created_at']
                        ];
                        break;
                    }
                }

                // Cursos catalogados para enriquecer títulos
                $coursesCatalog = [];
                $seedFile = __DIR__ . '/seed_courses.json';
                if (file_exists($seedFile)) {
                    $seedArr = json_decode(file_get_contents($seedFile), true) ?? [];
                    foreach ($seedArr as $sc) {
                        $coursesCatalog[$sc['id']] = $sc;
                    }
                }

                foreach ($fData['career_tests'] as $ct) {
                    if ((int)$ct['student_id'] === $studentId) {
                        $tests[] = $ct;
                    }
                }
                usort($tests, function($a, $b) {
                    return strtotime($b['created_at'] ?? '0') <=> strtotime($a['created_at'] ?? '0');
                });

                foreach ($fData['student_courses'] as $sc) {
                    if ((int)$sc['student_id'] === $studentId) {
                        $catItem = $coursesCatalog[$sc['course_id']] ?? [];
                        $courses[] = [
                            'student_course_id' => $sc['id'],
                            'course_id' => $sc['course_id'],
                            'status' => $sc['status'],
                            'workload_hours' => $sc['workload_hours'] ?? ($catItem['workloadHours'] ?? 10),
                            'started_at' => $sc['started_at'],
                            'completed_at' => $sc['completed_at'],
                            'certificate_url' => $sc['certificate_url'] ?? '',
                            'title' => $catItem['title'] ?? 'Curso Oficial',
                            'provider' => $catItem['provider'] ?? 'Instituição Parceira',
                            'category' => $catItem['category'] ?? 'Geral',
                            'url' => $catItem['url'] ?? ''
                        ];
                    }
                }
            }

            if (!$student) {
                jsonResponse(['error' => true, 'message' => 'Aluno não encontrado.'], 404);
            }

            $summary = [
                'total_saved' => 0,
                'in_progress' => 0,
                'completed' => 0,
                'total_hours_completed' => 0,
                'career_tests_count' => count($tests)
            ];

            foreach ($courses as $c) {
                if ($c['status'] === 'saved') $summary['total_saved']++;
                elseif ($c['status'] === 'in_progress') $summary['in_progress']++;
                elseif ($c['status'] === 'completed') {
                    $summary['completed']++;
                    $summary['total_hours_completed'] += (int) ($c['workload_hours'] ?: 10);
                }
            }

            jsonResponse([
                'success' => true,
                'student' => $student,
                'summary' => $summary,
                'career_tests' => $tests,
                'courses' => $courses
            ]);
            break;

        // ==========================================
        // 5. SALVAR NOVO RESULTADO DE TESTE VOCACIONAL
        // ==========================================
        case 'save_test':
            if ($method !== 'POST') {
                jsonResponse(['error' => true, 'message' => 'Método inválido. Salvar teste exige requisição POST.'], 405);
            }
            $auth = requireStudentAuth();
            $studentId = (int) $auth['sub'];

            $primaryArea = trim($input['primary_area'] ?? 'tecnologia');
            $secondaryArea = trim($input['secondary_area'] ?? '');
            $scores = $input['scores'] ?? [];
            $scoresJson = is_string($scores) ? $scores : json_encode($scores, JSON_UNESCAPED_UNICODE);
            $track = trim($input['recommended_track'] ?? '');

            if ($pdo) {
                $stmt = $pdo->prepare("INSERT INTO student_career_tests (student_id, primary_area, secondary_area, scores_json, recommended_track) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$studentId, $primaryArea, $secondaryArea, $scoresJson, $track]);
            } else {
                $fData = loadStudentFileData($cacheFile);
                $fData['career_tests'][] = [
                    'id' => count($fData['career_tests']) + 1,
                    'student_id' => $studentId,
                    'primary_area' => $primaryArea,
                    'secondary_area' => $secondaryArea,
                    'scores' => is_array($scores) ? $scores : json_decode($scoresJson, true),
                    'recommended_track' => $track,
                    'created_at' => date('c')
                ];
                saveStudentFileData($cacheFile, $fData);
            }

            jsonResponse([
                'success' => true,
                'message' => 'Resultado do teste vocacional salvo com sucesso no seu perfil!'
            ]);
            break;

        // ==========================================
        // 6. ATUALIZAR STATUS DE UM CURSO DO ALUNO
        // ==========================================
        case 'update_course':
            if ($method !== 'POST') {
                jsonResponse(['error' => true, 'message' => 'Método inválido. Atualização de cursos exige requisição POST.'], 405);
            }
            $auth = requireStudentAuth();
            $studentId = (int) $auth['sub'];

            $courseId = trim($input['course_id'] ?? '');
            $status = trim($input['status'] ?? 'saved');
            $certificateUrl = trim($input['certificate_url'] ?? '');
            $workloadHours = (int) ($input['workload_hours'] ?? 10);

            if (empty($courseId)) {
                jsonResponse(['error' => true, 'message' => 'Identificador do curso não informado.'], 400);
            }
            if ($certificateUrl !== '' && (!filter_var($certificateUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $certificateUrl))) {
                jsonResponse(['error' => true, 'message' => 'Informe um link válido iniciando com https:// ou http:// para o certificado.'], 400);
            }
            if (!in_array($status, ['saved', 'in_progress', 'completed'])) {
                $status = 'saved';
            }

            if ($pdo) {
                $stmt = $pdo->prepare("
                    INSERT INTO student_courses (student_id, course_id, status, workload_hours, certificate_url, completed_at)
                    VALUES (?, ?, ?, ?, ?, IF(? = 'completed', NOW(), NULL))
                    ON DUPLICATE KEY UPDATE 
                        status = VALUES(status),
                        certificate_url = COALESCE(NULLIF(VALUES(certificate_url), ''), certificate_url),
                        completed_at = IF(VALUES(status) = 'completed', COALESCE(completed_at, NOW()), NULL)
                ");
                $stmt->execute([$studentId, $courseId, $status, $workloadHours, $certificateUrl, $status]);
            } else {
                $fData = loadStudentFileData($cacheFile);
                $found = false;
                foreach ($fData['student_courses'] as &$sc) {
                    if ((int)$sc['student_id'] === $studentId && $sc['course_id'] === $courseId) {
                        $sc['status'] = $status;
                        if (!empty($certificateUrl)) $sc['certificate_url'] = $certificateUrl;
                        if ($status === 'completed' && empty($sc['completed_at'])) $sc['completed_at'] = date('c');
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $fData['student_courses'][] = [
                        'id' => count($fData['student_courses']) + 1,
                        'student_id' => $studentId,
                        'course_id' => $courseId,
                        'status' => $status,
                        'workload_hours' => $workloadHours,
                        'certificate_url' => $certificateUrl,
                        'started_at' => date('c'),
                        'completed_at' => $status === 'completed' ? date('c') : null,
                        'created_at' => date('c')
                    ];
                }
                saveStudentFileData($cacheFile, $fData);
            }

            jsonResponse([
                'success' => true,
                'message' => 'Status do curso atualizado com sucesso!',
                'course_id' => $courseId,
                'status' => $status
            ]);
            break;

        // ==========================================
        // 7. REMOVER CURSO DA LISTA DO ALUNO
        // ==========================================
        case 'remove_course':
            if ($method !== 'POST') {
                jsonResponse(['error' => true, 'message' => 'Método inválido. Remoção de cursos exige requisição POST.'], 405);
            }
            $auth = requireStudentAuth();
            $studentId = (int) $auth['sub'];
            $courseId = trim($input['course_id'] ?? '');

            if ($pdo) {
                $pdo->prepare("DELETE FROM student_courses WHERE student_id = ? AND course_id = ?")->execute([$studentId, $courseId]);
            } else {
                $fData = loadStudentFileData($cacheFile);
                $fData['student_courses'] = array_values(array_filter($fData['student_courses'], function($sc) use ($studentId, $courseId) {
                    return !((int)$sc['student_id'] === $studentId && $sc['course_id'] === $courseId);
                }));
                saveStudentFileData($cacheFile, $fData);
            }

            jsonResponse([
                'success' => true,
                'message' => 'Curso removido da sua lista.'
            ]);
            break;

        // ==========================================
        // 8. EXCLUIR CONTA & DIREITO AO ESQUECIMENTO (LGPD)
        // ==========================================
        case 'delete_account':
            if ($method !== 'POST') {
                jsonResponse(['error' => true, 'message' => 'Método inválido. A exclusão de conta exige requisição POST para prevenir ataques CSRF.'], 405);
            }
            $auth = requireStudentAuth();
            $studentId = (int) $auth['sub'];
            $studentEmail = trim($auth['email'] ?? '');

            if ($pdo) {
                // Obter e-mail se não estiver presente no payload do token
                if (empty($studentEmail)) {
                    $stmtMail = $pdo->prepare("SELECT email FROM students WHERE id = ?");
                    $stmtMail->execute([$studentId]);
                    $studentEmail = trim((string)$stmtMail->fetchColumn());
                }

                // 1. Excluir cursos e testes do aluno
                $pdo->prepare("DELETE FROM student_career_tests WHERE student_id = ?")->execute([$studentId]);
                $pdo->prepare("DELETE FROM student_courses WHERE student_id = ?")->execute([$studentId]);
                
                // 2. Excluir dados cadastrais do aluno
                $pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$studentId]);

                // 3. Expurgo abrangente em registros auxiliares (Newsletter e Currículos)
                if (!empty($studentEmail)) {
                    try {
                        $pdo->prepare("DELETE FROM newsletter_subscribers WHERE email = ?")->execute([$studentEmail]);
                    } catch (Throwable $eIgnore) {}
                    try {
                        $pdo->prepare("DELETE FROM generated_resumes WHERE student_id = ? OR candidate_email = ?")->execute([$studentId, $studentEmail]);
                    } catch (Throwable $eIgnore) {}
                }
            }

            // Expurgo abrangente também nos arquivos de cache espelho (independente de MySQL ativo)
            if (file_exists($cacheFile)) {
                $fData = loadStudentFileData($cacheFile);
                if (empty($studentEmail)) {
                    foreach ($fData['students'] as $st) {
                        if ((int)$st['id'] === $studentId) {
                            $studentEmail = trim($st['email'] ?? '');
                            break;
                        }
                    }
                }
                $fData['students'] = array_values(array_filter($fData['students'], function($st) use ($studentId) {
                    return (int)$st['id'] !== $studentId;
                }));
                $fData['career_tests'] = array_values(array_filter($fData['career_tests'], function($ct) use ($studentId) {
                    return (int)$ct['student_id'] !== $studentId;
                }));
                $fData['student_courses'] = array_values(array_filter($fData['student_courses'], function($sc) use ($studentId) {
                    return (int)$sc['student_id'] !== $studentId;
                }));
                saveStudentFileData($cacheFile, $fData);
            }

            if (!empty($studentEmail)) {
                $emailLower = strtolower($studentEmail);
                $newsCache = __DIR__ . '/cache_newsletter.json';
                if (file_exists($newsCache)) {
                    $nData = @json_decode(@file_get_contents($newsCache), true);
                    if (is_array($nData)) {
                        $nData = array_values(array_filter($nData, function($item) use ($emailLower) {
                            return strtolower(trim($item['email'] ?? '')) !== $emailLower;
                        }));
                        @file_put_contents($newsCache, json_encode($nData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
                    }
                }
                $resumesCache = __DIR__ . '/cache_generated_resumes.json';
                if (file_exists($resumesCache)) {
                    $rData = @json_decode(@file_get_contents($resumesCache), true);
                    if (is_array($rData)) {
                        $rData = array_values(array_filter($rData, function($item) use ($studentId, $emailLower) {
                            $itemEmail = strtolower(trim($item['candidate_email'] ?? ($item['email'] ?? '')));
                            return (int)($item['student_id'] ?? 0) !== $studentId && $itemEmail !== $emailLower;
                        }));
                        @file_put_contents($resumesCache, json_encode($rData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
                    }
                }
                $contactsCache = __DIR__ . '/cache_contacts.json';
                if (file_exists($contactsCache)) {
                    $cData = @json_decode(@file_get_contents($contactsCache), true);
                    if (is_array($cData)) {
                        $cData = array_values(array_filter($cData, function($item) use ($emailLower) {
                            return strtolower(trim($item['email'] ?? '')) !== $emailLower;
                        }));
                        @file_put_contents($contactsCache, json_encode($cData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
                    }
                }
            }

            // Registro de auditoria anonimizado (Art. 16, I da LGPD - Prestação de contas)
            $auditLogFile = __DIR__ . '/cache_lgpd_audit.json';
            $auditEntry = [
                'event' => 'account_and_data_deletion',
                'hash_identifier' => !empty($studentEmail) ? hash('sha256', strtolower($studentEmail)) : hash('sha256', (string)$studentId),
                'requested_at' => date('Y-m-d H:i:s'),
                'legal_basis' => 'LGPD Art. 18, VI (Revogação e Eliminação de Dados Pessoais)'
            ];
            $currentAudit = file_exists($auditLogFile) ? @json_decode(@file_get_contents($auditLogFile), true) : [];
            if (!is_array($currentAudit)) $currentAudit = [];
            $currentAudit[] = $auditEntry;
            @file_put_contents($auditLogFile, json_encode($currentAudit, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            jsonResponse([
                'success' => true,
                'message' => 'Sua conta e todos os seus dados cadastrais, cursos salvos e inscrições foram permanentemente excluídos.'
            ]);
            break;

        case 'update_profile':
            if ($method !== 'POST') {
                jsonResponse(['error' => true, 'message' => 'Método inválido. Utilize POST.'], 405);
            }
            $auth = requireStudentAuth();
            $studentId = (int)$auth['sub'];
            $body = is_array($inputJson) ? $inputJson : $_POST;
            $newName = mb_substr(trim(strip_tags((string)($body['name'] ?? ''))), 0, 120, 'UTF-8');
            $newPhone = mb_substr(trim(strip_tags((string)($body['phone'] ?? ''))), 0, 30, 'UTF-8');
            $newGoal = mb_substr(trim(strip_tags((string)($body['goal'] ?? ''))), 0, 120, 'UTF-8');

            if ($newName !== '' && mb_strlen($newName, 'UTF-8') < 2) {
                jsonResponse(['error' => true, 'message' => 'O nome deve ter pelo menos 2 caracteres.'], 400);
            }

            if ($pdo) {
                $fields = [];
                $params = [];
                if ($newName !== '') { $fields[] = 'name = ?'; $params[] = $newName; }
                if (array_key_exists('phone', $body)) { $fields[] = 'phone = ?'; $params[] = $newPhone; }
                if ($newGoal !== '') { $fields[] = 'goal = ?'; $params[] = $newGoal; }
                if (!empty($fields)) {
                    $params[] = $studentId;
                    $pdo->prepare("UPDATE students SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);
                }
            } elseif (file_exists($cacheFile)) {
                $fData = loadStudentFileData($cacheFile);
                foreach ($fData['students'] as &$st) {
                    if ((int)$st['id'] === $studentId) {
                        if ($newName !== '') $st['name'] = $newName;
                        if (array_key_exists('phone', $body)) $st['phone'] = $newPhone;
                        if ($newGoal !== '') $st['goal'] = $newGoal;
                        break;
                    }
                }
                unset($st);
                saveStudentFileData($cacheFile, $fData);
            }

            jsonResponse(['success' => true, 'message' => 'Dados cadastrais atualizados com sucesso.']);
            break;

        case 'export_my_data':
            $auth = requireStudentAuth();
            $studentId = (int)$auth['sub'];
            $studentEmail = trim((string)($auth['email'] ?? ''));
            $export = [
                'exported_at' => date('c'),
                'legal_basis' => 'LGPD Art. 18, II e V (Acesso e Portabilidade)',
                'profile' => null,
                'courses' => [],
                'career_tests' => [],
                'resumes' => []
            ];
            if ($pdo) {
                $st = $pdo->prepare("SELECT id, name, email, phone, goal, created_at, last_login_at FROM students WHERE id = ? LIMIT 1");
                $st->execute([$studentId]);
                $export['profile'] = $st->fetch(PDO::FETCH_ASSOC) ?: null;
                if (empty($studentEmail) && !empty($export['profile']['email'])) {
                    $studentEmail = (string)$export['profile']['email'];
                }
                $cStmt = $pdo->prepare("SELECT course_id, course_title, status, workload_hours, enrolled_at, completed_at FROM student_courses WHERE student_id = ?");
                $cStmt->execute([$studentId]);
                $export['courses'] = $cStmt->fetchAll(PDO::FETCH_ASSOC);

                $tStmt = $pdo->prepare("SELECT primary_area, secondary_area, created_at FROM student_career_tests WHERE student_id = ?");
                $tStmt->execute([$studentId]);
                $export['career_tests'] = $tStmt->fetchAll(PDO::FETCH_ASSOC);

                try {
                    $rStmt = $pdo->prepare("SELECT id, target_role, template_id, created_at, updated_at, resume_data FROM generated_resumes WHERE student_id = ? OR (candidate_email = ? AND candidate_email != '')");
                    $rStmt->execute([$studentId, $studentEmail]);
                    $export['resumes'] = $rStmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (Throwable $eIgnore) {}
            } elseif (file_exists($cacheFile)) {
                $fData = loadStudentFileData($cacheFile);
                foreach ($fData['students'] as $st) {
                    if ((int)$st['id'] === $studentId) {
                        unset($st['password_hash']);
                        $export['profile'] = $st;
                        break;
                    }
                }
                $export['courses'] = array_values(array_filter($fData['student_courses'] ?? [], fn($c) => (int)($c['student_id'] ?? 0) === $studentId));
                $export['career_tests'] = array_values(array_filter($fData['career_tests'] ?? [], fn($t) => (int)($t['student_id'] ?? 0) === $studentId));
            }
            jsonResponse(['success' => true, 'data' => $export]);
            break;

        // ==========================================
        // 9. LISTAGEM GERAL DE ALUNOS (RESTRITO AO ADMINISTRADOR)
        // ==========================================
        case 'list_all':
        case 'admin_list':
            requireAdminPermission('students', 'view');
            $studentsList = [];
            if ($pdo) {
                try {
                    $stmt = $pdo->query("
                        SELECT 
                            s.id, s.name, s.email, s.phone, s.avatar_color, s.goal, s.created_at, s.last_login_at,
                            (SELECT COUNT(*) FROM student_courses sc WHERE sc.student_id = s.id) as enrolled_count,
                            (SELECT COUNT(*) FROM student_courses sc WHERE sc.student_id = s.id AND sc.status = 'completed') as completed_count,
                            (SELECT COALESCE(SUM(sc.workload_hours), 0) FROM student_courses sc WHERE sc.student_id = s.id AND sc.status = 'completed') as completed_hours,
                            (SELECT primary_area FROM student_career_tests ct WHERE ct.student_id = s.id ORDER BY ct.id DESC LIMIT 1) as latest_career_profile
                        FROM students s
                        ORDER BY s.id DESC
                        LIMIT 200
                    ");
                    $studentsList = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (Exception $e) {
                    $studentsList = [];
                }
            }

            if (empty($studentsList)) {
                $fData = loadStudentFileData($cacheFile);
                foreach ($fData['students'] as $st) {
                    $stId = (int)$st['id'];
                    $stCourses = array_filter($fData['student_courses'] ?? [], function($c) use ($stId) {
                        return (int)$c['student_id'] === $stId;
                    });
                    $completedCourses = array_filter($stCourses, function($c) {
                        return ($c['status'] ?? '') === 'completed';
                    });
                    $completedHours = 0;
                    foreach ($completedCourses as $cc) {
                        $completedHours += (int)($cc['workload_hours'] ?? 0);
                    }
                    $stTests = array_filter($fData['career_tests'] ?? [], function($t) use ($stId) {
                        return (int)$t['student_id'] === $stId;
                    });
                    $latestTest = !empty($stTests) ? end($stTests) : null;

                    $studentsList[] = [
                        'id' => $stId,
                        'name' => $st['name'],
                        'email' => $st['email'],
                        'phone' => $st['phone'] ?? '',
                        'avatar_color' => $st['avatar_color'] ?? '#002776',
                        'goal' => $st['goal'] ?? 'geral',
                        'created_at' => $st['created_at'] ?? date('Y-m-d H:i:s'),
                        'last_login_at' => $st['last_login_at'] ?? null,
                        'enrolled_count' => count($stCourses),
                        'completed_count' => count($completedCourses),
                        'completed_hours' => $completedHours,
                        'latest_career_profile' => $latestTest ? ($latestTest['primary_profile'] ?? null) : null
                    ];
                }
                usort($studentsList, function($a, $b) {
                    return $b['id'] <=> $a['id'];
                });
            }

            jsonResponse([
                'success' => true,
                'count' => count($studentsList),
                'students' => $studentsList
            ]);
            break;

        case 'logout':
            if (function_exists('vptClearAuthCookies')) {
                vptClearAuthCookies('vpt_student_token');
            }
            jsonResponse(['success' => true, 'message' => 'Sessão do aluno encerrada.']);
            break;

        default:
            jsonResponse(['error' => true, 'message' => 'Ação não reconhecida.'], 404);
            break;
    }

} catch (Exception $e) {
    error_log("[API Student] Erro: " . $e->getMessage());
    jsonResponse([
        'error' => true,
        'message' => 'Ocorreu um erro ao processar sua solicitação. Tente novamente mais tarde.'
    ], 500);
}
