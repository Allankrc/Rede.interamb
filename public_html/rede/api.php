<?php
declare(strict_types=1);
$baseDir = dirname(__DIR__, 2) . '/rede_app';
require_once $baseDir . '/src/config.php';
require_once $baseDir . '/src/security.php';
require_once $baseDir . '/src/SupabaseClient.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['user'])) {
    http_response_code(403);
    exit('Acesso negado.');
}

verify_csrf();
enforce_rate_limit('crud', 20, 60);

$user = $_SESSION['user'];
$action = $_POST['action'] ?? '';

if ($action === 'delete') {
    $treeId = $_POST['tree_id'] ?? '';
    $res = SupabaseClient::deleteTree($user['token'], $treeId);
    $_SESSION['flash_ok'] = ($res['status'] >= 200 && $res['status'] < 300)
        ? 'Registro removido.'
        : 'Não autorizado a remover este registro.';
    header('Location: index.php');
    exit;
}

$species = trim($_POST['species_name'] ?? '');
$description = trim($_POST['description'] ?? '');
$city = $_POST['city'] ?? '';
$lat = filter_var($_POST['latitude'] ?? '', FILTER_VALIDATE_FLOAT);
$lng = filter_var($_POST['longitude'] ?? '', FILTER_VALIDATE_FLOAT);

$inBounds = $lat !== false && $lng !== false
    && $lat >= RMN_BOUNDS['min_lat'] && $lat <= RMN_BOUNDS['max_lat']
    && $lng >= RMN_BOUNDS['min_lng'] && $lng <= RMN_BOUNDS['max_lng'];

if (strlen($species) < 2 || strlen($species) > 100 || !in_array($city, ALLOWED_CITIES, true) || !$inBounds) {
    $_SESSION['flash_error'] = 'Dados inválidos ou ponto fora da área de Natal, Parnamirim, Macaíba e Extremoz.';
    header('Location: index.php');
    exit;
}

if ($action === 'update') {
    $treeId = $_POST['tree_id'] ?? '';
    $res = SupabaseClient::updateTree($user['token'], $treeId, [
        'species_name' => $species,
        'description' => mb_substr($description, 0, 500),
        'city' => $city,
        'latitude' => $lat,
        'longitude' => $lng
    ]);
    $_SESSION['flash_ok'] = ($res['status'] >= 200 && $res['status'] < 300)
        ? 'Árvore atualizada!'
        : 'Sem permissão para editar este registro.';
    header('Location: index.php');
    exit;
}

if ($action === 'create') {
    if (empty($_FILES['photo']['tmp_name']) || $_FILES['photo']['size'] > 2 * 1024 * 1024) {
        $_SESSION['flash_error'] = 'Envie uma foto válida de até 2 MB.';
        header('Location: index.php');
        exit;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $realMime = $finfo->file($_FILES['photo']['tmp_name']);
    if (!in_array($realMime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        $_SESSION['flash_error'] = 'Formato inválido. Apenas JPG, PNG ou WEBP são aceitos.';
        header('Location: index.php');
        exit;
    }

    $photoUrl = SupabaseClient::uploadPhoto($user['token'], $user['id'], $_FILES['photo']['tmp_name'], $realMime);
    if (!$photoUrl) {
        $_SESSION['flash_error'] = 'Falha ao enviar imagem para o Storage.';
        header('Location: index.php');
        exit;
    }

    $res = SupabaseClient::createTree($user['token'], [
        'user_id' => $user['id'],
        'species_name' => $species,
        'description' => mb_substr($description, 0, 500),
        'city' => $city,
        'latitude' => $lat,
        'longitude' => $lng,
        'photo_url' => $photoUrl
    ]);

    $_SESSION['flash_ok'] = ($res['status'] === 201) ? 'Árvore cadastrada no mapa!' : 'Erro ao salvar registro.';
}

header('Location: index.php');
exit;
