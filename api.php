<?php
declare(strict_types=1);

/* Saved interval timers. JSON body in, JSON out. */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

const MAX_TIMERS = 40;
const MAX_NAME = 60;
const MAX_DESC = 240;
const MAX_BODY = 200000;
const RATE_WINDOW = 600;
const RATE_MAX = 40;

function respond(int $code, array $payload): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return is_string($ip) ? $ip : '0.0.0.0';
}

function data_dir(): string
{
    $dir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        respond(500, ['ok' => false, 'error' => 'Could not create data folder.']);
    }
    return $dir;
}

function read_json_file(string $path, array $fallback): array
{
    if (!is_file($path)) {
        return $fallback;
    }
    $raw = file_get_contents($path);
    if ($raw === false || $raw === '') {
        return $fallback;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $fallback;
}

function write_json_file(string $path, array $data): void
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    if ($json === false || file_put_contents($path, $json, LOCK_EX) === false) {
        respond(500, ['ok' => false, 'error' => 'Could not save timers.']);
    }
}

function write_locked($fh, array $data): void
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        respond(500, ['ok' => false, 'error' => 'Could not save timers.']);
    }
    rewind($fh);
    if (!ftruncate($fh, 0) || fwrite($fh, $json) === false) {
        respond(500, ['ok' => false, 'error' => 'Could not save timers.']);
    }
    fflush($fh);
}

function rate_limit(string $bucket): void
{
    $path = data_dir() . DIRECTORY_SEPARATOR . 'rate.json';
    $now = time();
    $all = read_json_file($path, []);
    $key = $bucket . ':' . client_ip();
    $hits = [];
    if (isset($all[$key]) && is_array($all[$key])) {
        foreach ($all[$key] as $stamp) {
            if (is_int($stamp) && $stamp > $now - RATE_WINDOW) {
                $hits[] = $stamp;
            }
        }
    }
    if (count($hits) >= RATE_MAX) {
        respond(429, ['ok' => false, 'error' => 'Too many requests. Try again later.']);
    }
    $hits[] = $now;
    $all[$key] = $hits;
    foreach ($all as $other => $stamps) {
        if (!is_array($stamps)) {
            unset($all[$other]);
            continue;
        }
        $keep = [];
        foreach ($stamps as $stamp) {
            if (is_int($stamp) && $stamp > $now - RATE_WINDOW) {
                $keep[] = $stamp;
            }
        }
        if ($keep === []) {
            unset($all[$other]);
        } else {
            $all[$other] = $keep;
        }
    }
    write_json_file($path, $all);
}

function config(): array
{
    $path = __DIR__ . DIRECTORY_SEPARATOR . 'config.php';
    if (!is_file($path)) {
        return [];
    }
    $cfg = require $path;
    return is_array($cfg) ? $cfg : [];
}

function require_save_key(array $body): void
{
    $hash = config()['save_key_hash'] ?? '';
    if (!is_string($hash) || $hash === '') {
        respond(503, ['ok' => false, 'error' => 'Server save is not configured.']);
    }
    $key = $body['saveKey'] ?? '';
    if (!is_string($key) || $key === '' || !password_verify($key, $hash)) {
        respond(403, ['ok' => false, 'error' => 'Save key is wrong.']);
    }
}

function require_csrf(array $body): void
{
    $sent = $body['csrf'] ?? '';
    $have = $_SESSION['csrf'] ?? '';
    if (!is_string($sent) || !is_string($have) || $have === '' || !hash_equals($have, $sent)) {
        respond(403, ['ok' => false, 'error' => 'Session expired. Reload and try again.']);
    }
}

function clean_text($value, int $max): string
{
    if (!is_string($value)) {
        return '';
    }
    $text = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $max);
    }
    return substr($text, 0, $max);
}

function timers_path(): string
{
    return data_dir() . DIRECTORY_SEPARATOR . 'timers.json';
}

function load_store(): array
{
    $data = read_json_file(timers_path(), ['timers' => []]);
    return normalize_store($data);
}

function normalize_store(array $data): array
{
    if (!isset($data['timers']) || !is_array($data['timers'])) {
        return ['timers' => []];
    }
    return $data;
}

function load_locked($fh): array
{
    rewind($fh);
    $raw = stream_get_contents($fh);
    if ($raw === false || $raw === '') {
        return ['timers' => []];
    }
    $data = json_decode($raw, true);
    return normalize_store(is_array($data) ? $data : []);
}

function public_timer(array $timer): array
{
    return [
        'id' => (string) ($timer['id'] ?? ''),
        'name' => (string) ($timer['name'] ?? ''),
        'description' => (string) ($timer['description'] ?? ''),
        'updated' => (int) ($timer['updated'] ?? 0),
    ];
}

$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$action = $_GET['action'] ?? '';
if (!is_string($action)) {
    $action = '';
}

if ($action === 'csrf' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    respond(200, ['ok' => true, 'csrf' => $_SESSION['csrf']]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['ok' => false, 'error' => 'POST required.']);
}

$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > MAX_BODY) {
    respond(413, ['ok' => false, 'error' => 'Request is too large.']);
}
$body = json_decode($raw === '' ? '{}' : $raw, true);
if (!is_array($body)) {
    respond(400, ['ok' => false, 'error' => 'Invalid JSON.']);
}

if ($action === 'list') {
    rate_limit('list');
    $items = [];
    foreach (load_store()['timers'] as $timer) {
        if (is_array($timer) && isset($timer['id'], $timer['name'])) {
            $items[] = public_timer($timer);
        }
    }
    usort($items, static function (array $a, array $b): int {
        return strcasecmp($a['name'], $b['name']);
    });
    respond(200, ['ok' => true, 'timers' => $items]);
}

if ($action === 'load') {
    rate_limit('load');
    $id = $body['id'] ?? '';
    if (!is_string($id) || !preg_match('/^t_[a-f0-9]{16}$/', $id)) {
        respond(400, ['ok' => false, 'error' => 'Unknown timer.']);
    }
    foreach (load_store()['timers'] as $timer) {
        if (is_array($timer) && ($timer['id'] ?? '') === $id && isset($timer['settings']) && is_array($timer['settings'])) {
            $out = public_timer($timer);
            $out['settings'] = $timer['settings'];
            respond(200, ['ok' => true, 'timer' => $out]);
        }
    }
    respond(404, ['ok' => false, 'error' => 'Timer not found.']);
}

if ($action === 'save') {
    rate_limit('save');
    require_csrf($body);
    require_save_key($body);
    $name = clean_text($body['name'] ?? '', MAX_NAME);
    $description = clean_text($body['description'] ?? '', MAX_DESC);
    $settings = $body['settings'] ?? null;
    if ($name === '') {
        respond(400, ['ok' => false, 'error' => 'Name is required.']);
    }
    if (!is_array($settings)) {
        respond(400, ['ok' => false, 'error' => 'Timer settings are missing.']);
    }
    $id = $body['id'] ?? '';
    if ($id !== '' && (!is_string($id) || !preg_match('/^t_[a-f0-9]{16}$/', $id))) {
        respond(400, ['ok' => false, 'error' => 'Unknown timer.']);
    }

    $path = timers_path();
    $fh = fopen($path, 'c+');
    if ($fh === false || !flock($fh, LOCK_EX)) {
        respond(500, ['ok' => false, 'error' => 'Could not lock timer store.']);
    }
    $store = load_locked($fh);
    $timers = [];
    $found = false;
    $saved = null;
    foreach ($store['timers'] as $timer) {
        if (!is_array($timer) || !isset($timer['id'])) {
            continue;
        }
        if ($id !== '' && $timer['id'] === $id) {
            $timer['name'] = $name;
            $timer['description'] = $description;
            $timer['settings'] = $settings;
            $timer['updated'] = time();
            $found = true;
            $saved = $timer;
        }
        $timers[] = $timer;
    }
    if ($id !== '' && !$found) {
        flock($fh, LOCK_UN);
        fclose($fh);
        respond(404, ['ok' => false, 'error' => 'Timer not found.']);
    }
    if ($id === '') {
        if (count($timers) >= MAX_TIMERS) {
            flock($fh, LOCK_UN);
            fclose($fh);
            respond(400, ['ok' => false, 'error' => 'Timer limit reached.']);
        }
        $saved = [
            'id' => 't_' . bin2hex(random_bytes(8)),
            'name' => $name,
            'description' => $description,
            'updated' => time(),
            'settings' => $settings,
        ];
        $timers[] = $saved;
    }
    write_locked($fh, ['timers' => $timers]);
    flock($fh, LOCK_UN);
    fclose($fh);
    respond(200, ['ok' => true, 'timer' => public_timer($saved)]);
}

if ($action === 'delete') {
    rate_limit('delete');
    require_csrf($body);
    require_save_key($body);
    $id = $body['id'] ?? '';
    if (!is_string($id) || !preg_match('/^t_[a-f0-9]{16}$/', $id)) {
        respond(400, ['ok' => false, 'error' => 'Unknown timer.']);
    }
    $path = timers_path();
    $fh = fopen($path, 'c+');
    if ($fh === false || !flock($fh, LOCK_EX)) {
        respond(500, ['ok' => false, 'error' => 'Could not lock timer store.']);
    }
    $store = load_locked($fh);
    $kept = [];
    $found = false;
    foreach ($store['timers'] as $timer) {
        if (!is_array($timer)) {
            continue;
        }
        if (($timer['id'] ?? '') === $id) {
            $found = true;
            continue;
        }
        $kept[] = $timer;
    }
    if (!$found) {
        flock($fh, LOCK_UN);
        fclose($fh);
        respond(404, ['ok' => false, 'error' => 'Timer not found.']);
    }
    write_locked($fh, ['timers' => $kept]);
    flock($fh, LOCK_UN);
    fclose($fh);
    respond(200, ['ok' => true]);
}

respond(400, ['ok' => false, 'error' => 'Unknown action.']);
