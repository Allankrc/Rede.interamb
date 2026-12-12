<?php
declare(strict_types=1);
$baseDir = dirname(__DIR__, 2) . '/rede_app';
require_once $baseDir . '/src/config.php';
require_once $baseDir . '/src/security.php';
require_once $baseDir . '/src/SupabaseClient.php';

$filterCity = $_GET['city'] ?? '';
$trees = SupabaseClient::getTrees($filterCity);
$allTrees = $filterCity ? SupabaseClient::getTrees() : $trees;
$user = $_SESSION['user'] ?? null;

$counts = array_fill_keys(ALLOWED_CITIES, 0);
foreach ($allTrees as $t) {
    if (isset($counts[$t['city']])) $counts[$t['city']]++;
}

$flashOk = $_SESSION['flash_ok'] ?? null;
$flashErr = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_ok'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rede Verde RMN — InterAmb</title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
  <style>
    :root { --verde: #15803d; --verde-escuro: #14532d; --bg: #f8fafc; }
    body { font-family: system-ui, -apple-system, sans-serif; background: var(--bg); color: #1e293b; margin: 0; }
    .container { max-width: 1120px; margin: 0 auto; padding: 20px; }
    header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 20px; }
    .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 20px; }
    .card-stat { background: #fff; padding: 16px; border-radius: 10px; border-left: 4px solid var(--verde); box-shadow: 0 1px 3px rgba(0,0,0,.08); }
    .card-stat strong { font-size: 1.6rem; color: var(--verde-escuro); display: block; }
    #map { height: 440px; border-radius: 12px; box-shadow: 0 2px 6px rgba(0,0,0,.1); margin-bottom: 24px; }
    .panel { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,.08); margin-bottom: 24px; }
    .grid-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
    input, select, textarea, button { padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; }
    button { background: var(--verde); color: #fff; border: none; cursor: pointer; font-weight: 600; }
    button:hover { background: var(--verde-escuro); }
    .btn-danger { background: #dc2626; }
    .btn-edit { background: #0284c7; }
    .feed { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 16px; }
    .tree-card { background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
    .tree-card img { width: 100%; height: 190px; object-fit: cover; }
    .tree-body { padding: 14px; }
    .badge { background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 99px; font-size: 0.8rem; font-weight: 600; }
    .alert-ok { background: #dcfce7; color: #166534; padding: 12px; border-radius: 8px; margin-bottom: 16px; }
    .alert-err { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 8px; margin-bottom: 16px; }
    dialog { border: none; border-radius: 12px; padding: 24px; max-width: 450px; width: 90%; box-shadow: 0 10px 25px rgba(0,0,0,.2); }
  </style>
</head>
<body>
<div class="container">
  <header>
    <div>
      <h1 style="margin:0;">🌳 Rede Verde RMN</h1>
      <small>InterAmb • Natal • Parnamirim • Macaíba • Extremoz</small>
    </div>
    <form method="GET" style="display:flex; gap:8px; align-items:center;">
      <select name="city" onchange="this.form.submit()">
        <option value="">Todas as cidades (<?= count($allTrees) ?>)</option>
        <?php foreach (ALLOWED_CITIES as $c): ?>
          <option value="<?= e($c) ?>" <?= $filterCity === $c ? 'selected' : '' ?>><?= e($c) ?> (<?= $counts[$c] ?>)</option>
        <?php endforeach; ?>
      </select>
      <?php if ($user): ?>
        <span>Olá, <strong><?= e($user['email']) ?></strong></span>
        <a href="auth.php?logout=1"><button type="button" class="btn-danger">Sair</button></a>
      <?php endif; ?>
    </form>
  </header>

  <?php if ($flashOk): ?><div class="alert-ok"><?= e($flashOk) ?></div><?php endif; ?>
  <?php if ($flashErr): ?><div class="alert-err"><?= e($flashErr) ?></div><?php endif; ?>

  <div class="cards">
    <?php foreach ($counts as $cityName => $total): ?>
      <div class="card-stat">
        <span><?= e($cityName) ?></span>
        <strong><?= $total ?></strong>
        <small>árvores mapeadas</small>
      </div>
    <?php endforeach; ?>
  </div>

  <div id="map"></div>

  <?php if (!$user): ?>
    <div class="panel" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap:24px;">
      <form method="POST" action="auth.php" style="display:grid; gap:10px;">
        <h3 style="margin:0;">Entrar</h3>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="login">
        <input type="email" name="email" placeholder="Seu e-mail" required>
        <input type="password" name="password" placeholder="Sua senha" required>
        <?php if (TURNSTILE_SITE_KEY): ?>
          <div class="cf-turnstile" data-sitekey="<?= e(TURNSTILE_SITE_KEY) ?>"></div>
        <?php endif; ?>
        <button type="submit">Acessar Painel</button>
      </form>

      <form method="POST" action="auth.php" style="display:grid; gap:10px;">
        <h3 style="margin:0;">Criar Conta</h3>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="register">
        <input type="text" name="username" placeholder="Usuário (ex: joao_natal)" required>
        <input type="email" name="email" placeholder="Seu e-mail" required>
        <input type="password" name="password" placeholder="Senha (mín. 6 caracteres)" required>
        <button type="submit">Cadastrar</button>
      </form>
    </div>
  <?php else: ?>
    <form class="panel" method="POST" action="api.php" enctype="multipart/form-data">
      <h3 style="margin-top:0;">📍 Cadastrar Nova Árvore (clique no mapa acima para marcar o local)</h3>
      <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
      <input type="hidden" name="action" value="create">
      <div class="grid-form">
        <input type="text" name="species_name" placeholder="Espécie / Nome popular (ex: Cajueiro)" required>
        <select name="city" required>
          <?php foreach (ALLOWED_CITIES as $c): ?>
            <option value="<?= e($c) ?>"><?= e($c) ?></option>
          <?php endforeach; ?>
        </select>
        <input type="text" id="lat" name="latitude" placeholder="Latitude (clique no mapa)" readonly required>
        <input type="text" id="lng" name="longitude" placeholder="Longitude (clique no mapa)" readonly required>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
      </div>
      <textarea name="description" placeholder="Rua, bairro ou estado da árvore..." style="width:100%; margin:12px 0; box-sizing:border-box;"></textarea>
      <button type="submit">Publicar Árvore no Mapa</button>
    </form>
  <?php endif; ?>

  <div class="feed">
    <?php foreach ($trees as $t): ?>
      <div class="tree-card">
        <img src="<?= e($t['photo_url']) ?>" alt="<?= e($t['species_name']) ?>" loading="lazy">
        <div class="tree-body">
          <span class="badge"><?= e($t['city']) ?></span>
          <h4 style="margin:8px 0 4px;"><?= e($t['species_name']) ?></h4>
          <p style="font-size:0.9rem; color:#475569;"><?= e($t['description']) ?></p>
          <small style="color:#64748b;">Por @<?= e($t['profiles']['username'] ?? 'morador') ?></small>

          <?php if ($user && $user['id'] === $t['user_id']): ?>
            <div style="margin-top:12px; display:flex; gap:8px;">
              <button type="button" class="btn-edit" onclick='openEditModal(<?= json_encode([
                "id" => $t["id"],
                "species_name" => $t["species_name"],
                "city" => $t["city"],
                "description" => $t["description"],
                "latitude" => $t["latitude"],
                "longitude" => $t["longitude"]
              ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Editar</button>

              <form method="POST" action="api.php" onsubmit="return confirm('Excluir esta árvore?');">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="tree_id" value="<?= e($t['id']) ?>">
                <button type="submit" class="btn-danger">Excluir</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<dialog id="editDialog">
  <form method="POST" action="api.php" style="display:grid; gap:10px;">
    <h3 style="margin:0;">Editar Árvore</h3>
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="tree_id" id="edit_id">
    <input type="text" name="species_name" id="edit_species" required>
    <select name="city" id="edit_city">
      <?php foreach (ALLOWED_CITIES as $c): ?>
        <option value="<?= e($c) ?>"><?= e($c) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="text" name="latitude" id="edit_lat" required>
    <input type="text" name="longitude" id="edit_lng" required>
    <textarea name="description" id="edit_desc"></textarea>
    <div style="display:flex; gap:8px; justify-content:flex-end;">
      <button type="button" style="background:#64748b;" onclick="document.getElementById('editDialog').close()">Cancelar</button>
      <button type="submit">Salvar Alterações</button>
    </div>
  </form>
</dialog>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
  const bounds = [[-6.0500, -35.4800], [-5.6000, -35.1500]];
  const map = L.map('map', { maxBounds: bounds, maxBoundsViscosity: 1.0 }).setView([-5.8127, -35.2551], 11);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
  }).addTo(map);

  const treesData = <?= json_encode($trees, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  treesData.forEach(t => {
    const div = document.createElement('div');
    div.innerHTML = `<img src="${t.photo_url}" style="width:160px;border-radius:6px;"><br><strong></strong><br><span></span>`;
    div.querySelector('strong').textContent = `${t.species_name} (${t.city})`;
    div.querySelector('span').textContent = t.description || '';
    L.marker([t.latitude, t.longitude]).addTo(map).bindPopup(div);
  });

  let pickerMarker = null;
  map.on('click', function(e) {
    const latInput = document.getElementById('lat');
    const lngInput = document.getElementById('lng');
    if (!latInput) return;

    latInput.value = e.latlng.lat.toFixed(6);
    lngInput.value = e.latlng.lng.toFixed(6);
    if (pickerMarker) map.removeLayer(pickerMarker);
    pickerMarker = L.marker(e.latlng).addTo(map).bindPopup('Novo ponto selecionado').openPopup();
  });

  function openEditModal(tree) {
    document.getElementById('edit_id').value = tree.id;
    document.getElementById('edit_species').value = tree.species_name;
    document.getElementById('edit_city').value = tree.city;
    document.getElementById('edit_lat').value = tree.latitude;
    document.getElementById('edit_lng').value = tree.longitude;
    document.getElementById('edit_desc').value = tree.description || '';
    document.getElementById('editDialog').showModal();
  }
</script>
</body>
</html>
