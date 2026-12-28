<?php
/**
 * 光·遇造型码解析 API（parse / leaderboard）
 * 支持两种造型码格式：
 *  - 老格式（国服/旧国际服）：{"body":{...},"wingD":...,"height":-0.7,"scale":019448696,...}
 *  - 新格式（新国际服）：{"b":[...],"w":[...],... ,"s":-0.093281604,"v":10,"a":0,"e":55743,"r":0}
 * scale / height 可为负数，原样解析。
 * 身高 = 7.6 − 8.3×scale − 3×height，值越小越高（含负值正常）。
 * 防刷：scale 唯一键；排行榜按身高升序（最小=最高=第 1 名）。
 */
declare(strict_types=1);

date_default_timezone_set('Asia/Shanghai');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

define('NAMES_FILE', __DIR__ . '/data/outfit_names_cn.json');
define('DB_FILE',    __DIR__ . '/data/leaderboard.db');
define('SLOT_ORDER', ['body', 'wing', 'hair', 'mask', 'neck', 'feet', 'horn', 'face', 'prop', 'hat']);
define('SLOT_CN', [
    'body' => '裤子', 'wing' => '斗篷', 'hair' => '发型', 'mask' => '面具',
    'neck' => '颈饰', 'feet' => '鞋子', 'horn' => '犄角', 'face' => '面饰',
    'prop' => '背饰', 'hat' => '帽子',
]);

function fail(string $msg, int $code = 400): void
{
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

function db(): PDO
{
    $db = new PDO('sqlite:' . DB_FILE);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('CREATE TABLE IF NOT EXISTS players (
        scale TEXT PRIMARY KEY, height REAL NOT NULL, height_raw REAL NOT NULL,
        scale_raw REAL NOT NULL, seed INTEGER, outfit_json TEXT NOT NULL,
        created_at TEXT NOT NULL, updated_at TEXT NOT NULL)');
    return $db;
}

/** 造型码二进制流解析：slots / height / scale / seed（均可为负） */
function parseOutfitStream(string $b64): array
{
    $b64 = str_replace(['-', '_'], ['+', '/'], $b64);
    $b64 .= str_repeat('=', (4 - strlen($b64) % 4) % 4);
    $data = base64_decode($b64, true);
    if ($data === false) fail('base64 解码失败', 422);

    // scale：老格式 'scale' 锚点；新格式 '"s"' 锚点
    $scale = null;
    if (preg_match('/scale(.*?)(-?\d*\.?\d+(?:[eE][-+]?\d+)?)/s', $data, $m)) {
        $num = $m[2];
        $scale = (float)$num;
        if (strpos($num, '.') === false && stripos($num, 'e') === false) {
            $scale = ((int)$num) / 1e9; // 老格式整数型 scale：÷1e9
        }
    } elseif (preg_match('/"s"\s*:\s*(-?\d*\.?\d+(?:[eE][-+]?\d+)?)/s', $data, $m)) {
        $scale = (float)$m[1];
    }

    // height：老格式 'eigh' 锚点；新格式为 '"s"' 前的裸数值
    $height = null;
    if (preg_match('/eigh(.*?)(-?\d*\.?\d+)/s', $data, $m)) {
        $height = (float)$m[2];
    } elseif (preg_match('/(-?\d*\.?\d+)\s*,\s*"s"/s', $data, $m)) {
        $height = (float)$m[1];
    }

    // seed：老格式 'seed'；新格式 '"e"'
    $seed = null;
    if (preg_match('/seed(.*?)(\d{3,8})/s', $data, $m)) {
        $seed = (int)$m[2];
    } elseif (preg_match('/"e"\s*:\s*(\d+)/s', $data, $m)) {
        $seed = (int)$m[1];
    }

    // 槽位 ID：cut 在 'scale' 或 '"s"' 锚点前，按出现顺序对齐 SLOT_ORDER
    $cut = strpos($data, 'scale');
    if ($cut === false) $cut = strpos($data, '"s"');
    $slotArea = $cut !== false ? substr($data, 0, $cut) : $data;
    preg_match_all('/\d{6,11}/', $slotArea, $ids);
    $slots = [];
    for ($i = 0; $i < min(count(SLOT_ORDER), count($ids[0])); $i++) {
        $slots[SLOT_ORDER[$i]] = (int)$ids[0][$i];
    }
    if ($height === null || $scale === null) {
        fail('造型码缺少身高/体型参数');
    }
    return ['slots' => $slots, 'height' => $height, 'scale' => $scale, 'seed' => $seed];
}

$action = $_GET['action'] ?? 'parse';

/* ---------------- parse ---------------- */
if ($action === 'parse') {
    // 兼容两种提交方式：表单字段 code= 或裸文本（php://input）
    $raw = '';
    if (!empty($_POST['code'])) {
        $raw = (string)$_POST['code'];
    } elseif (!empty($_GET['code'])) {
        $raw = (string)$_GET['code'];
    } else {
        $raw = (string)file_get_contents('php://input');
        $raw = preg_replace('/^code=/', '', trim($raw)); // 裸 body 带 code= 前缀时去掉
    }
    $raw = trim($raw);
    if ($raw === '') fail('缺少造型码');

    $b64 = $raw;
    $pos = strpos($raw, 'o=');
    if ($pos !== false) $b64 = substr($raw, $pos + 2);
    $start = strpos($b64, 'ImJvZHki');
    if ($start !== false) $b64 = substr($b64, $start);
    // 快速识别无效输入（网易分享链接、普通网址等）
    if (strpos($raw, 'o=') === false
        && !preg_match('#^(?:8[A-Za-z0-9]{2,}|Im[A-Za-z0-9+/_-]{10,})#', $b64)) {
        fail('不是有效的造型码');
    }
    try {
        $p = parseOutfitStream($b64);
    } catch (Throwable $e) {
        fail($e->getMessage() === 'base64 解码失败'
            ? '造型码解码失败' : $e->getMessage(), 422);
    }

    $names = json_decode(file_get_contents(NAMES_FILE), true);
    if (!is_array($names)) fail('服饰映射表缺失');

    $outfit = [];
    foreach (SLOT_ORDER as $slot) {
        $id = $p['slots'][$slot] ?? null;
        if ($id === null) continue;
        // 映射表预计算了四种 FNV 变换：精确 / t10://10 / d1:去首位 / d2:去前两首位
        $entry = $names[(string)$id]
              ?? $names['t10:' . $id]
              ?? $names['d1:' . $id]
              ?? $names['d2:' . $id]
              ?? null;
        $outfit[$slot] = [
            'cn'   => SLOT_CN[$slot],
            'name' => $entry ? preg_replace('/^CharSkyKid_/', '', $entry['name']) : '未知',
            'id'   => $id,
        ];
    }

    // 原样代入公式：值越小越高（可为负）
    $scale = $p['scale'];
    $current = 7.6 - 8.3 * $scale - 3 * $p['height'];

    $db = db();
    $now = date('Y-m-d H:i:s');
    $stmt = $db->prepare(
        'INSERT INTO players (scale, height, height_raw, scale_raw, seed, outfit_json, created_at, updated_at)
         VALUES (:s, :h, :hr, :sr, :sd, :oj, :ca, :ua)
         ON CONFLICT(scale) DO UPDATE SET height=excluded.height, height_raw=excluded.height_raw,
            scale_raw=excluded.scale_raw, seed=excluded.seed, outfit_json=excluded.outfit_json,
            updated_at=excluded.updated_at');
    $stmt->execute([
        ':s' => sprintf('%.9f', $scale), ':h' => round($current, 4), ':hr' => $p['height'],
        ':sr' => $scale, ':sd' => $p['seed'], ':oj' => json_encode($outfit, JSON_UNESCAPED_UNICODE),
        ':ca' => $now, ':ua' => $now,
    ]);

    // 排名：身高值更小 = 更高 → 名次 = 比当前更矮（值更大）的人数 + 1
    $rankStmt = $db->prepare('SELECT COUNT(*)+1 FROM players WHERE height > :h');
    $rankStmt->execute([':h' => round($current, 4)]);
    $rank = (int)$rankStmt->fetchColumn();

    echo json_encode([
        'ok' => true,
        'result' => [
            'outfit' => $outfit,
            'height' => round($current, 2),
            'height_raw' => $p['height'],
            'scale' => sprintf('%.9f', $scale),
            'updated' => $now,
            'rank' => $rank,
        ],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------------- leaderboard ----------------
 * 身高值升序：最小的值 = 最高的人，排第 1 */
$db = db();
$players = $db->query(
    'SELECT scale, height, updated_at FROM players ORDER BY height ASC, updated_at ASC LIMIT 500'
)->fetchAll(PDO::FETCH_ASSOC);
$total = (int)$db->query('SELECT COUNT(*) FROM players')->fetchColumn();
echo json_encode(['ok' => true, 'total' => $total, 'players' => $players], JSON_UNESCAPED_UNICODE);