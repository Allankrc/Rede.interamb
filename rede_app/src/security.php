<?php
declare(strict_types=1);

header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Permissions-Policy: geolocation=(self), camera=(self)");
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://*.supabase.co https://*.tile.openstreetmap.org https://unpkg.com; script-src 'self' 'unsafe-inline' https://unpkg.com https://challenges.cloudflare.com; style-src 'self' 'unsafe-inline' https://unpkg.com; frame-src https://challenges.cloudflare.com;");

if (($_ENV['APP_ENV'] ?? '') === 'production') {
    $proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ($_SERVER['HTTPS'] ?? '');
    if ($proto !== 'https' && $proto !== 'on') {
        header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301);
        exit;
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path' => '/',
        'secure' => ($_ENV['APP_ENV'] ?? '') === 'production',
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Falha na validação de segurança (CSRF).');
    }
}

function e(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function enforce_rate_limit(string $action, int $maxAttempts = 15, int $windowSeconds = 60): void {
    $ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $key = sys_get_temp_dir() . '/rl_' . md5($action . '_' . $ip);
    $now = time();
    $data = file_exists($key) ? json_decode(file_get_contents($key), true) : ['count' => 0, 'reset' => $now + $windowSeconds];

    if ($now > $data['reset']) {
        $data = ['count' => 1, 'reset' => $now + $windowSeconds];
    } else {
        $data['count']++;
    }
    file_put_contents($key, json_encode($data));

    if ($data['count'] > $maxAttempts) {
        http_response_code(429);
        exit('Muitas tentativas. Aguarde um minuto e tente novamente.');
    }
}

function verify_turnstile(string $token): bool {
    if (empty(TURNSTILE_SECRET_KEY)) return true;
    $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'secret' => TURNSTILE_SECRET_KEY,
            'response' => $token,
            'remoteip' => $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? ''
        ])
    ]);
    $res = json_decode((string)curl_exec($ch), true);
    curl_close($ch);
    return !empty($res['success']);
}
