<?php
require_once __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if (!current_user()) { http_response_code(401); echo '[]'; exit; }
echo json_encode(fetch_all('SELECT id, name FROM cities WHERE region_id = ? ORDER BY name', [(int)($_GET['region_id'] ?? 0)]), JSON_UNESCAPED_UNICODE);
