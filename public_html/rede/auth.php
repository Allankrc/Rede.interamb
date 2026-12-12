<?php
declare(strict_types=1);
$baseDir = dirname(__DIR__, 2) . '/rede_app';
require_once $baseDir . '/src/config.php';
require_once $baseDir . '/src/security.php';
require_once $baseDir . '/src/SupabaseClient.php';

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    enforce_rate_limit('auth', 10, 60);

    $turnstile = $_POST['cf-turnstile-response'] ?? '';
    if (!verify_turnstile($turnstile)) {
        $_SESSION['flash_error'] = 'Falha na verificação anti-bot.';
        header('Location: index.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!$email || strlen($password) < 6) {
        $_SESSION['flash_error'] = 'E-mail inválido ou senha menor que 6 caracteres.';
        header('Location: index.php');
        exit;
    }

    if ($action === 'register') {
        $username = preg_replace('/[^a-zA-Z0-9_]/', '', trim($_POST['username'] ?? ''));
        if (strlen($username) < 3) {
            $_SESSION['flash_error'] = 'Nome de usuário precisa ter ao menos 3 letras/números.';
            header('Location: index.php');
            exit;
        }
        $res = SupabaseClient::signUp($email, $password, $username);
        if (!empty($res['data']['access_token'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $res['data']['user']['id'],
                'email' => $email,
                'token' => $res['data']['access_token']
            ];
            $_SESSION['flash_ok'] = 'Conta criada com sucesso!';
        } else {
            $_SESSION['flash_error'] = $res['data']['msg'] ?? 'Erro ao cadastrar (verifique se a confirmação de e-mail está desativada no Supabase).';
        }
    } elseif ($action === 'login') {
        $res = SupabaseClient::signIn($email, $password);
        if (!empty($res['data']['access_token'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $res['data']['user']['id'],
                'email' => $email,
                'token' => $res['data']['access_token']
            ];
        } else {
            $_SESSION['flash_error'] = 'E-mail ou senha incorretos.';
        }
    }
}

header('Location: index.php');
exit;
