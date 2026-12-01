<?php

declare(strict_types=1);

const SONG_ID_RE = '/^[A-Za-z0-9 _-]{1,20}$/';
const TYPE_RE = '/^[a-z0-9&+_-]{1,40}$/i';
// Sheet-music formats: vector SVG and raster AVIF (users see them as #1 and #2).
const FORMATS = ['svg', 'avif'];
// Keeps 200 dpi notes crisp (about 48–50 dB PSNR against a lossless render)
// at roughly a quarter of the JPG size. scripts/notes-avif/ uses the same.
const NOTE_AVIF_QUALITY = 60;
// Sheet pages are about 2 megapixels (1181×1811). Refuse anything far larger
// before GD allocates it: a decoded true-colour image takes 4+ bytes a pixel.
const NOTE_IMAGE_MAX_PIXELS = 8_000_000;
const NOTE_IMAGE_MAX_SIDE = 6000;
const TRACK_ICON_EXTENSIONS = ['svg', 'png', 'webp', 'jpg', 'jpeg'];
const SESSION_HOURS = 12;

// ─── Konfigūracija ir DB ─────────────────────────────────────────────

function config(): array
{
    static $config = null;
    if ($config === null) {
        $file = dirname(__DIR__) . '/config.php';
        if (!is_file($file)) {
            fail(500, 'Trūksta api/config.php (nukopijuokite iš config.example.php ir užpildykite)');
        }
        $config = require $file;
    }
    return $config;
}

function pdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config();
        $dsn = "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            ensure_schema($pdo);
        } catch (PDOException $e) {
            error_log('[edeno-aidai] DB: ' . $e->getMessage());
            fail(500, 'Nepavyko prisijungti prie duomenų bazės (patikrinkite config.php)');
        }
    }
    return $pdo;
}

function ensure_schema(PDO $db): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $table = $db->query("SHOW TABLES LIKE 'songs'")->fetchColumn();
    if ($table !== false) {
        $column = $db->query("SHOW COLUMNS FROM songs LIKE 'slides_json'")->fetchColumn();
        if ($column === false) {
            $db->exec('ALTER TABLE songs ADD COLUMN slides_json MEDIUMTEXT NULL AFTER body');
        }
        // Key the sheet music is written in ("D", "Bb", "Em"), searchable in the app
        $column = $db->query("SHOW COLUMNS FROM songs LIKE 'music_key'")->fetchColumn();
        if ($column === false) {
            $db->exec('ALTER TABLE songs ADD COLUMN music_key VARCHAR(20) NULL AFTER copyright');
        }
        fill_music_keys($db);
    }
    $ready = true;
}

// Keys never set (NULL; admin and the API store '' for "none") get the key read
// from the printed sheet music when the piano recordings were transcribed
// (2026-11, music-keys.json). Songs the file does not know get '', so this is
// one cheap COUNT once done. A missing or broken file, or a failed update,
// leaves the NULLs for the next request to retry.
function fill_music_keys(PDO $db): void
{
    $missing = (int) $db->query('SELECT COUNT(*) FROM songs WHERE music_key IS NULL')->fetchColumn();
    if ($missing === 0) {
        return;
    }
    $keys = json_decode((string) @file_get_contents(__DIR__ . '/music-keys.json'), true);
    if (!is_array($keys) || !$keys) {
        return;
    }
    $db->beginTransaction();
    try {
        $fill = $db->prepare('UPDATE songs SET music_key = ? WHERE song_id = ? AND music_key IS NULL');
        foreach ($keys as $songId => $key) {
            if (is_string($key) && preg_match('/^[A-H][b#]?m?$/', $key)) {
                $fill->execute([$key, (string) $songId]);
            }
        }
        $db->exec("UPDATE songs SET music_key = '' WHERE music_key IS NULL");
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        error_log('music_key fill failed: ' . $e->getMessage());
    }
}

function files_dir(): string
{
    return rtrim(config()['files_dir'], '/');
}

function storage_dir(): string
{
    return rtrim(config()['storage_dir'], '/');
}

function audio_dir(): string
{
    return files_dir() . '/audio';
}

// What "current version" the admin panel shows, preferring the most
// accurate source available:
//
// 1. storage/last-update.json, written by github_update() right after a
//    successful self-update. This names the exact ref that was just
//    applied, with no lag — the self-updater always knows precisely what
//    it deployed.
// 2. version.json, written by frontend/scripts/build.mjs at build time and
//    shipped inside server/. This is only a fallback for a manually
//    deployed build (e.g. an emergency fix uploaded by hand): because the
//    build necessarily runs *before* the commit that will contain its own
//    output exists, this can only ever name that commit's parent, never
//    itself — callers should treat it as approximate, not exact.
function deployed_version(): ?array
{
    return applied_version_record() ?? build_time_version();
}

function applied_version_record(): ?array
{
    $path = storage_dir() . '/last-update.json';
    if (!is_file($path)) {
        return null;
    }
    $data = json_decode((string) file_get_contents($path), true);
    if (!is_array($data) || !isset($data['ref'])) {
        return null;
    }
    return [
        'source' => 'self-update',
        'updateSource' => $data['source'] ?? null,
        'ref' => (string) $data['ref'],
        'sha' => $data['sha'] ?? null,
        'appliedAt' => $data['appliedAt'] ?? null,
    ];
}

function record_applied_version(string $source, string $ref, string $sha): void
{
    $storage = storage_dir();
    if (!is_dir($storage) && !mkdir($storage, 0775, true) && !is_dir($storage)) {
        return; // Best-effort: a bad write here shouldn't fail the update itself.
    }
    file_put_contents(
        $storage . '/last-update.json',
        json_encode(
            ['source' => $source, 'ref' => $ref, 'sha' => $sha, 'appliedAt' => gmdate(DATE_ATOM)],
            JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT,
        ),
    );
}

function build_time_version(): ?array
{
    $path = dirname(__DIR__, 2) . '/version.json';
    if (!is_file($path)) {
        return null;
    }
    $data = json_decode((string) file_get_contents($path), true);
    return is_array($data) ? $data : null;
}

// ─── HTTP pagalbininkai ──────────────────────────────────────────────

function json_out(mixed $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('CDN-Cache-Control: no-store');
    header('Cloudflare-CDN-Cache-Control: no-store');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_download(mixed $data, string $filename): never
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false) {
        fail(500, 'Nepavyko sugeneruoti JSON failo');
    }

    $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'edeno-aidai-database.json';
    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
    header('Content-Length: ' . strlen($json));
    header('Cache-Control: no-store');
    echo $json;
    exit;
}

function fail(int $code, string $message): never
{
    json_out(['error' => $message], $code);
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        fail(400, 'Netinkamas JSON');
    }
    return $data;
}

// ─── Validacija ──────────────────────────────────────────────────────

function assert_song_id(string $value): string
{
    if (!preg_match(SONG_ID_RE, $value)) {
        fail(400, 'Netinkamas giesmės numeris');
    }
    return $value;
}

function assert_type(string $value): string
{
    if (!preg_match(TYPE_RE, $value)) {
        fail(400, 'Netinkamas įrašo tipo vardas');
    }
    return $value;
}

function assert_format(string $value): string
{
    if (!in_array($value, FORMATS, true)) {
        fail(400, 'Formatas turi būti svg arba avif');
    }
    return $value;
}

function assert_page(mixed $value): int
{
    $page = filter_var($value ?? 0, FILTER_VALIDATE_INT);
    if ($page === false || $page < 0 || $page > 8) {
        fail(400, 'Puslapis turi būti 0–8');
    }
    return $page;
}

/**
 * Uploaded SVGs are served from this site's own /files/ URL. The app only
 * shows them through <img>, where scripts never run, but anyone who opens
 * the file directly would run its scripts with this origin's privileges,
 * including the administrator's session. Sheet music and icons never need
 * active content, so refuse any SVG that has it. This is a denylist, so it
 * backs up the nginx CSP sandbox on /files/ rather than replacing it.
 */
function svg_is_safe(string $svg): bool
{
    // The patterns only see UTF-8, so refuse UTF-16 and other encodings that
    // a browser would decode differently.
    if (str_starts_with($svg, "\xEF\xBB\xBF")) {
        $svg = substr($svg, 3);
    }
    if (!mb_check_encoding($svg, 'UTF-8') || str_contains($svg, "\0")) {
        return false;
    }
    $variants = [$svg, html_entity_decode($svg, ENT_QUOTES | ENT_HTML5 | ENT_XML1, 'UTF-8')];
    foreach ($variants as $text) {
        // Any namespace prefix, and on*= anywhere: a quoted ">" earlier in a
        // tag would end a "<[^>]*" match before the handler.
        if (preg_match(
            '/<\s*(?:[^\s<>\/:]+:)?(?:script|foreignobject|iframe|embed|object|handler|listener)\b'
            . '|<!ENTITY'
            . '|\son[a-z]+\s*='
            . '|j\s*a\s*v\s*a\s*s\s*c\s*r\s*i\s*p\s*t\s*:'
            . '|data\s*:\s*(?:text\/html|application\/(?:xhtml\+xml|javascript)|image\/svg)/i',
            $text,
        )) {
            return false;
        }
    }
    return true;
}

function assert_safe_svg_file(string $path): void
{
    $contents = file_get_contents($path);
    if ($contents === false || !svg_is_safe($contents)) {
        fail(400, 'SVG faile yra skriptų ar kito aktyvaus turinio, todėl jis atmestas');
    }
}

/** True when the file starts with an ISO-BMFF "ftyp" box naming an AVIF brand. */
function is_avif_data(string $head): bool
{
    if (strlen($head) < 16 || substr($head, 4, 4) !== 'ftyp') {
        return false;
    }
    $boxSize = unpack('N', substr($head, 0, 4))[1];
    $brands = substr($head, 8, max(0, min($boxSize, strlen($head)) - 8));
    // Major brand, minor version, then compatible brands, 4 bytes each.
    foreach (str_split($brands, 4) as $offset => $brand) {
        if ($offset !== 1 && ($brand === 'avif' || $brand === 'avis')) {
            return true;
        }
    }
    return false;
}

function is_avif_file(string $path): bool
{
    $handle = @fopen($path, 'rb');
    if ($handle === false) {
        return false;
    }
    $head = (string) fread($handle, 64);
    fclose($handle);
    return is_avif_data($head);
}

/**
 * True when the file's top-level ISO-BMFF boxes cover it exactly, so nothing
 * (an HTML page, a ZIP archive) is hidden after the image data.
 */
function avif_boxes_cover_file(string $path): bool
{
    $size = @filesize($path);
    $handle = @fopen($path, 'rb');
    if ($size === false || $handle === false) {
        return false;
    }
    $offset = 0;
    $boxes = 0;
    try {
        while ($offset < $size) {
            if (++$boxes > 64 || fseek($handle, $offset) !== 0) {
                return false;
            }
            $header = (string) fread($handle, 16);
            if (strlen($header) < 8 || !preg_match('/^[\x20-\x7E]{4}$/', substr($header, 4, 4))) {
                return false;
            }
            $boxSize = unpack('N', substr($header, 0, 4))[1];
            if ($boxSize === 0) {
                return true; // The last box runs to the end of the file.
            }
            if ($boxSize === 1) {
                $boxSize = strlen($header) === 16 ? unpack('J', substr($header, 8, 8))[1] : 0;
                if ($boxSize < 16) {
                    return false;
                }
            } elseif ($boxSize < 8) {
                return false;
            }
            $offset += $boxSize;
        }
        return $offset === $size;
    } finally {
        fclose($handle);
    }
}

function ini_size_bytes(string $value): int
{
    $value = trim($value);
    $number = (int) $value;
    return match (strtolower(substr($value, -1))) {
        'g' => $number * 1024 ** 3,
        'm' => $number * 1024 ** 2,
        'k' => $number * 1024,
        default => $number,
    };
}

/** Whether PHP's memory_limit leaves room for $copies decoded copies of an image. */
function image_memory_available(int $pixels, int $copies): bool
{
    $limit = ini_size_bytes((string) ini_get('memory_limit'));
    if ($limit <= 0) {
        return true; // -1: no limit
    }
    // GD true colour is 4 bytes a pixel, plus decoder buffers and headroom.
    $needed = $pixels * 5 * $copies + 16 * 1024 * 1024;
    return memory_get_usage(true) + $needed <= $limit;
}

/**
 * @throws InvalidArgumentException when the page is not a sensible size
 * @throws RuntimeException when PHP's memory limit is too low to process it
 */
function assert_note_image_size(int $width, int $height, int $copies): void
{
    if ($width < 1 || $height < 1 || $width > NOTE_IMAGE_MAX_SIDE || $height > NOTE_IMAGE_MAX_SIDE
        || $width * $height > NOTE_IMAGE_MAX_PIXELS) {
        throw new InvalidArgumentException(
            'Paveikslėlio matmenys netinkami arba per dideli (daugiausia 8 megapikseliai)',
        );
    }
    if (!image_memory_available($width * $height, $copies)) {
        throw new RuntimeException('Serveriui neužtenka atminties šiam paveikslėliui apdoroti');
    }
}

/**
 * Check an AVIF page before storing it: AVIF signature, nothing outside its
 * boxes, a sensible size, and GD can actually decode it.
 *
 * @throws InvalidArgumentException when the file is not a usable AVIF page
 * @throws RuntimeException when this PHP cannot decode AVIF
 */
function assert_avif_page(string $path): void
{
    if (!is_avif_file($path) || !avif_boxes_cover_file($path)) {
        throw new InvalidArgumentException('Failas nėra tvarkingas AVIF paveikslėlis');
    }
    $info = @getimagesize($path);
    if (!is_array($info) || $info[2] !== IMAGETYPE_AVIF) {
        throw new InvalidArgumentException('Failas nėra tvarkingas AVIF paveikslėlis');
    }
    [$width, $height] = $info;
    assert_note_image_size((int) $width, (int) $height, 1);
    if (!function_exists('imagecreatefromavif')) {
        throw new RuntimeException('Serverio PHP GD plėtinys nepalaiko AVIF formato');
    }
    $image = @imagecreatefromavif($path);
    if ($image === false) {
        throw new InvalidArgumentException('AVIF paveikslėlio nepavyko perskaityti');
    }
    $matches = imagesx($image) === (int) $width && imagesy($image) === (int) $height;
    imagedestroy($image);
    if (!$matches) {
        throw new InvalidArgumentException('AVIF paveikslėlio nepavyko perskaityti');
    }
}

/**
 * Convert an uploaded JPEG, PNG or WebP page to AVIF with GD, for pages that
 * have no SVG to render from (the bulk pages are rendered from SVG on a
 * desktop by scripts/notes-avif/). Transparency is flattened onto white.
 * Writes through a temporary file in the target folder.
 *
 * @throws InvalidArgumentException when the source is not a supported image
 * @throws RuntimeException when GD cannot write AVIF or the file cannot be saved
 */
function convert_image_to_avif(string $source, string $target): void
{
    if (!function_exists('imageavif')) {
        throw new RuntimeException('Serverio PHP GD plėtinys nepalaiko AVIF formato');
    }
    $info = @getimagesize($source);
    $loaders = [
        IMAGETYPE_JPEG => 'imagecreatefromjpeg',
        IMAGETYPE_PNG => 'imagecreatefrompng',
        IMAGETYPE_WEBP => 'imagecreatefromwebp',
    ];
    if (!is_array($info) || !isset($loaders[$info[2]])) {
        throw new InvalidArgumentException('Paveikslėlis turi būti AVIF, JPG, PNG arba WEBP failas');
    }
    [$width, $height] = $info;
    // The decoded source, the white canvas, and the encoder's own buffers.
    assert_note_image_size((int) $width, (int) $height, 3);
    $image = @$loaders[$info[2]]($source);
    if ($image === false || imagesx($image) !== $width || imagesy($image) !== $height) {
        throw new InvalidArgumentException('Nepavyko perskaityti paveikslėlio');
    }
    // A fresh true-colour canvas also turns palette PNGs into true colour,
    // which GD's AVIF encoder requires.
    $canvas = imagecreatetruecolor($width, $height);
    imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
    imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);
    imagedestroy($image);

    $dir = dirname($target);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        imagedestroy($canvas);
        throw new RuntimeException('Nepavyko sukurti natų aplanko');
    }
    $temporary = tempnam($dir, '.avif-');
    if ($temporary === false) {
        imagedestroy($canvas);
        throw new RuntimeException('Nepavyko sukurti laikino failo');
    }
    $written = imageavif($canvas, $temporary, NOTE_AVIF_QUALITY);
    imagedestroy($canvas);
    if (!$written || filesize($temporary) === 0) {
        @unlink($temporary);
        throw new RuntimeException('Nepavyko užkoduoti AVIF failo');
    }
    @chmod($temporary, 0644);
    if (!rename($temporary, $target)) {
        @unlink($temporary);
        throw new RuntimeException('Nepavyko išsaugoti AVIF failo');
    }
}

function notes_file_name(string $songId, int $page, string $format): string
{
    return $page === 0 ? "$songId.$format" : "{$songId}_{$page}.$format";
}

// db.json asks for every song's note pages, so list each format folder once
// per request instead of checking 9 file names per song. Maps file name to
// modification time; $refresh re-reads a folder changed during the request.
function note_file_index(string $format, bool $refresh = false): array
{
    static $index = [];
    if ($refresh || !isset($index[$format])) {
        $folder = files_dir() . "/notes/$format";
        $index[$format] = [];
        foreach (scandir($folder) ?: [] as $entry) {
            if (is_file("$folder/$entry")) {
                $index[$format][$entry] = (int) filemtime("$folder/$entry");
            }
        }
    }
    return $index[$format];
}

function note_pages_for_format(string $songId, string $format): array
{
    $files = note_file_index($format);
    $pages = [];
    for ($page = 0; $page <= 8; $page++) {
        if (isset($files[notes_file_name($songId, $page, $format)])) {
            $pages[] = $page;
        }
    }
    return $pages;
}

function note_pages_for_song(string $songId): array
{
    $result = [];
    foreach (FORMATS as $format) {
        $result[$format] = note_pages_for_format($songId, $format);
    }
    return $result;
}

// Clients add the time to the file URL, so a page replaced under the same
// name is downloaded again instead of served from their offline cache.
function note_versions_for_song(string $songId, array $notePages): array
{
    $versions = [];
    foreach ($notePages as $format => $pages) {
        $files = note_file_index($format);
        $times = [];
        foreach ($pages as $page) {
            $times[$page] = $files[notes_file_name($songId, $page, $format)] ?? 0;
        }
        // Page numbers start at 0, which json_encode would turn into a list
        $versions[$format] = (object) $times;
    }
    return $versions;
}

function detected_note_page_count(array $notePages): int
{
    $highest = -1;
    foreach ($notePages as $pages) {
        if ($pages) {
            $highest = max($highest, max($pages));
        }
    }
    return $highest + 1;
}

function admin_note_file_entries(string $songId, string $format): array
{
    $existingPages = note_pages_for_format($songId, $format);
    $entries = [];

    // The admin lists real files only. A new empty upload slot is added
    // explicitly in the UI when the administrator asks for another page.
    foreach ($existingPages as $page) {
        $entries[] = [
            'page' => $page,
            'file' => notes_file_name($songId, $page, $format),
            'exists' => true,
        ];
    }
    return $entries;
}

// ─── Sesija / prisijungimas ──────────────────────────────────────────

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('EA_ADMIN');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function is_logged_in(): bool
{
    start_session();
    if (empty($_SESSION['admin'])) {
        return false;
    }
    if (time() - (int) ($_SESSION['login_time'] ?? 0) > SESSION_HOURS * 3600) {
        do_logout();
        return false;
    }
    return true;
}

function require_auth(): void
{
    if (!is_logged_in()) {
        fail(401, 'Reikia prisijungti');
    }
}

function do_login(): void
{
    start_session();
    session_regenerate_id(true);
    $_SESSION['admin'] = true;
    $_SESSION['login_time'] = time();
}

function do_logout(): void
{
    start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/**
 * Reject state-changing requests sent by another site (CSRF). SameSite=Lax on
 * the session cookie stops other *sites*, but every *.adventistai.lt host
 * counts as the same site, so a compromised neighbour could still post here
 * with the administrator's cookie. Browsers send Sec-Fetch-Site (and Origin
 * on non-GET requests) and pages cannot forge either. A request carrying
 * neither header did not come from a modern browser, so no session cookie
 * can be abused through it.
 */
function require_same_origin(): void
{
    $fetchSite = strtolower(trim((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')));
    if ($fetchSite === 'same-origin' || $fetchSite === 'none') {
        return;
    }

    $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($origin === '') {
        if ($fetchSite === '') {
            return;
        }
        fail(403, 'Užklausa iš kitos svetainės atmesta');
    }

    $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
    $originPort = parse_url($origin, PHP_URL_PORT);
    $originAuthority = $originHost . ($originPort ? ':' . $originPort : '');
    $host = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
    if ($originHost !== '' && $originAuthority === $host) {
        return;
    }

    $allowed = array_map(
        fn ($value) => rtrim(strtolower(trim((string) $value)), '/'),
        (array) (config()['allowed_origins'] ?? []),
    );
    if (in_array(rtrim(strtolower($origin), '/'), $allowed, true)) {
        return;
    }
    fail(403, 'Užklausa iš kitos svetainės atmesta');
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}

function check_login_rate(string $ip): void
{
    $db = pdo();
    $db->prepare('DELETE FROM login_attempts WHERE window_start < (NOW() - INTERVAL 15 MINUTE)')->execute();
    $statement = $db->prepare('SELECT attempts FROM login_attempts WHERE ip = ?');
    $statement->execute([$ip]);
    $attempts = $statement->fetchColumn();
    if ($attempts !== false && (int) $attempts >= 20) {
        fail(429, 'Per daug bandymų. Pabandykite po 15 minučių.');
    }
}

function record_login_failure(string $ip): void
{
    pdo()->prepare(
        'INSERT INTO login_attempts (ip, attempts, window_start) VALUES (?, 1, NOW())
         ON DUPLICATE KEY UPDATE attempts = attempts + 1',
    )->execute([$ip]);
}

function clear_login_failures(string $ip): void
{
    pdo()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
}

// ─── Giesmių forma (DB eilutė <-> API) ───────────────────────────────

// Same rules as lyricsToPlainText() in frontend/src/lib/lyrics.js. Only
// complete tags are removed: strip_tags() treats "<3" or "a<b" as the start
// of a tag and drops the rest of the line.
function slide_html_to_text(string $text): string
{
    $text = preg_replace('/<br\s*\/?>/i', "\n", $text) ?? '';
    $text = preg_replace(
        '/<\/(?:article|div|h[1-6]|li|p|section)>/i',
        "\n",
        $text,
    ) ?? '';
    do {
        $previous = $text;
        $text = preg_replace('/<[^>]*>/', '', $text) ?? '';
    } while ($text !== $previous);
    return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Slide text is stored as plain text. $fromHtml converts incoming text that
 * may still carry markup (admin saves, imports). Stored rows are read back
 * with $fromHtml = false: converting them again would decode a literal
 * "&lt;" a second time and drop text after a lone "<".
 */
function normalize_song_slides(mixed $value, bool $fromHtml = true): array
{
    if (!is_array($value) || !array_is_list($value)) {
        return [];
    }

    $slides = [];
    foreach (array_slice($value, 0, 100) as $entry) {
        if (!is_array($entry) || !is_string($entry['text'] ?? null)) {
            continue;
        }
        $text = str_replace(["\r\n", "\r"], "\n", $entry['text']);
        if ($fromHtml) {
            $text = slide_html_to_text($text);
        }
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? '';
        $text = trim($text);
        if ($text === '') {
            continue;
        }
        $isChorus = (bool) ($entry['isChorus'] ?? false);
        $chorusPart = $isChorus && (bool) ($entry['chorusPart'] ?? false);
        $slides[] = [
            'text' => mb_substr($text, 0, 20000),
            'isChorus' => $isChorus,
            'chorusPart' => $chorusPart,
            'chorusAfter' => !$isChorus && ($entry['chorusAfter'] ?? true) !== false,
        ];
    }
    return $slides;
}

function decode_song_slides(mixed $value): array
{
    if (!is_string($value) || trim($value) === '') {
        return [];
    }
    $decoded = json_decode($value, true);
    return normalize_song_slides($decoded, false);
}

function song_to_api(array $row, ?array $lists = null): array
{
    $notePages = note_pages_for_song((string) $row['song_id']);
    $song = [
        'songId' => $row['song_id'],
        'title' => $row['title'],
        'verse' => $row['verse'] ?? '',
        'body' => $row['body'] ?? '',
        'slides' => decode_song_slides($row['slides_json'] ?? null),
        // Also sanitized on output: rows written before the sanitizer existed
        // would otherwise reach Single.vue's v-html unchanged.
        'copyright' => sanitize_copyright_html((string) ($row['copyright'] ?? '')),
        'musicKey' => (string) ($row['music_key'] ?? ''),
        'notePages' => $notePages,
    ];
    $pageCount = detected_note_page_count($notePages);
    if ($pageCount > 0) {
        // Compatibility for older installed clients; new clients use notePages.
        $song['pages'] = $pageCount;
    }
    if ($lists !== null) {
        $song['lists'] = $lists;
    }
    return $song;
}

// song.copyright is rendered with v-html to every visitor (Single.vue), so
// unlike verse/body — which only ever reach the page through {{ }}
// interpolation, auto-escaped by Vue — it is a genuine script-injection
// sink: whatever is stored here executes verbatim in every reader's
// browser. Keeps only inline text decorations already used across the
// existing data (<br>, plus a few unused-but-harmless ones) and strips
// every attribute from what survives, since none of them need one and
// that is where onclick=/style=/href="javascript:" etc. would hide.
const COPYRIGHT_ALLOWED_TAGS = '<br><b><i><em><strong><sup><sub>';

function sanitize_copyright_html(string $html): string
{
    $html = strip_tags($html, COPYRIGHT_ALLOWED_TAGS);
    // strip_tags() only removes disallowed tags — it leaves attributes on
    // the ones it keeps untouched, so this second pass drops everything
    // inside a surviving tag except its name.
    $html = preg_replace('/<(\/?)(\w+)[^>]*>/u', '<$1$2>', $html) ?? $html;
    return trim($html);
}

function sanitize_song(array $input): array
{
    $song = [];
    if (isset($input['songId']) && is_string($input['songId'])) {
        $song['song_id'] = trim($input['songId']);
    }
    if (isset($input['title'])) {
        $title = $input['title'];
        if (is_array($title)) {
            $title = implode(' / ', array_map('strval', $title));
        }
        if (is_string($title)) {
            $song['title'] = $title;
        }
    }
    foreach (['verse', 'body'] as $field) {
        if (isset($input[$field]) && is_string($input[$field])) {
            $song[$field] = $input[$field];
        }
    }
    if (isset($input['copyright']) && is_string($input['copyright'])) {
        $song['copyright'] = sanitize_copyright_html($input['copyright']);
    }
    if (isset($input['musicKey']) && is_string($input['musicKey'])) {
        $song['music_key'] = mb_substr(trim(strip_tags($input['musicKey'])), 0, 20);
    }
    if (array_key_exists('slides', $input)) {
        $song['slides_json'] = json_encode(
            normalize_song_slides($input['slides']),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }
    return $song;
}

function fetch_song(PDO $db, string $songId): ?array
{
    $statement = $db->prepare('SELECT * FROM songs WHERE song_id = ?');
    $statement->execute([$songId]);
    $row = $statement->fetch();
    return $row === false ? null : $row;
}

function fetch_lists_map(PDO $db): array
{
    $map = [];
    $rows = $db->query(
        'SELECT st.song_id, st.type_name
         FROM song_tracks st
         JOIN track_types t ON t.name = st.type_name
         ORDER BY t.sort_order, t.name',
    )->fetchAll();
    foreach ($rows as $row) {
        $map[$row['song_id']][] = $row['type_name'];
    }
    return $map;
}

function fetch_lists_for(PDO $db, string $songId): array
{
    $statement = $db->prepare(
        'SELECT st.type_name
         FROM song_tracks st
         JOIN track_types t ON t.name = st.type_name
         WHERE st.song_id = ?
         ORDER BY t.sort_order, t.name',
    );
    $statement->execute([$songId]);
    return array_column($statement->fetchAll(), 'type_name');
}

function sync_lists(PDO $db, string $songId, array $lists): void
{
    $valid = array_column($db->query('SELECT name FROM track_types')->fetchAll(), 'name');
    $wanted = array_values(array_unique(array_filter(
        $lists,
        fn ($name) => is_string($name) && in_array($name, $valid, true),
    )));

    $db->prepare('DELETE FROM song_tracks WHERE song_id = ?')->execute([$songId]);
    $insert = $db->prepare('INSERT INTO song_tracks (song_id, type_name) VALUES (?, ?)');
    foreach ($wanted as $name) {
        $insert->execute([$songId, $name]);
    }
}

// ─── Audio aplankų indeksavimas ──────────────────────────────────────

function track_label_from_name(string $name): string
{
    $label = str_replace(['&', '+'], [' & ', ' + '], $name);
    $label = preg_replace('/[_-]+/', ' ', $label) ?? $label;
    $label = preg_replace('/\s+/', ' ', trim($label)) ?? trim($label);
    return $label === '' ? $name : mb_convert_case($label, MB_CASE_TITLE, 'UTF-8');
}

function find_track_icon(string $folder, string $name): ?string
{
    $candidates = [];
    foreach (TRACK_ICON_EXTENSIONS as $extension) {
        $candidates[] = "icon.$extension";
    }
    foreach (TRACK_ICON_EXTENSIONS as $extension) {
        $candidates[] = "$name.$extension";
    }

    $entries = scandir($folder) ?: [];
    $caseMap = [];
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $caseMap[strtolower($entry)] = $entry;
    }

    foreach ($candidates as $candidate) {
        $actual = $caseMap[strtolower($candidate)] ?? null;
        if ($actual !== null && is_file($folder . '/' . $actual)) {
            return $actual;
        }
    }

    // Jei nėra icon.* failo, paimama pirmoji kategorijos aplanko šaknyje
    // esanti palaikomo formato paveikslėlio byla.
    $images = [];
    foreach ($entries as $entry) {
        $path = $folder . '/' . $entry;
        if (!is_file($path)) {
            continue;
        }
        $extension = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
        if (in_array($extension, TRACK_ICON_EXTENSIONS, true)) {
            $images[] = $entry;
        }
    }
    natcasesort($images);
    return $images ? array_values($images)[0] : null;
}

function audio_category_directories(): array
{
    $root = audio_dir();
    if (!is_dir($root) && !mkdir($root, 0775, true) && !is_dir($root)) {
        throw new RuntimeException('Nepavyko sukurti audio aplanko');
    }

    $directories = [];
    foreach (scandir($root) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..' || str_starts_with($entry, '.')) {
            continue;
        }
        if (!preg_match(TYPE_RE, $entry)) {
            error_log("[edeno-aidai] Praleistas netinkamas audio aplanko vardas: $entry");
            continue;
        }
        $path = $root . '/' . $entry;
        if (is_dir($path)) {
            $directories[$entry] = $path;
        }
    }
    uksort($directories, 'strnatcasecmp');
    return $directories;
}

/**
 * Aplankas yra tiesos šaltinis:
 *   files/audio/<kategorija>/<songId>.mp3
 *   files/audio/<kategorija>/icon.svg (taip pat png/webp/jpg)
 *
 * Kategorijos, ikonos ir MP3 priskyrimai perrašomi MySQL lentelėse.
 * Esamas administratoriaus pakeistas kategorijos label išsaugomas.
 */
// Every request to a public, unauthenticated route re-runs this on every
// hit (see the call sites in index.php) so that admin folder changes show
// up without a separate "reindex" step. But that means an unauthenticated
// caller can force a locked, full directory scan plus a DB transaction on
// every single request — cheap amplification against the DB, and needless
// write load on what should be a plain read path. Every admin action that
// actually changes the audio folders already passes force=true, so gating
// only the non-forced path on a short cooldown costs those callers nothing
// while capping how often anonymous traffic can trigger the expensive path.
const AUDIO_LIBRARY_SYNC_COOLDOWN_SECONDS = 60;

function sync_audio_library(PDO $db, bool $force = false): array
{
    static $result = null;
    if ($result !== null && !$force) {
        return $result;
    }

    $storage = storage_dir();
    if (!is_dir($storage) && !mkdir($storage, 0775, true) && !is_dir($storage)) {
        throw new RuntimeException('Nepavyko sukurti storage aplanko');
    }

    $syncedMarker = $storage . '/audio-index.synced';
    if (!$force) {
        $lastSynced = is_file($syncedMarker) ? (int) filemtime($syncedMarker) : 0;
        if (time() - $lastSynced < AUDIO_LIBRARY_SYNC_COOLDOWN_SECONDS) {
            $result = [
                'categories' => (int) $db->query('SELECT COUNT(*) FROM track_types')->fetchColumn(),
                'audioFiles' => (int) $db->query('SELECT COUNT(*) FROM song_tracks')->fetchColumn(),
            ];
            return $result;
        }
    }

    $lockHandle = fopen($storage . '/audio-index.lock', 'c');
    if ($lockHandle === false || !flock($lockHandle, LOCK_EX)) {
        throw new RuntimeException('Nepavyko užrakinti audio indekso');
    }

    try {
        $directories = audio_category_directories();
        $existingTypes = [];
    foreach ($db->query('SELECT * FROM track_types')->fetchAll() as $row) {
        $existingTypes[$row['name']] = $row;
    }
    $knownSongs = array_flip(array_column(
        $db->query('SELECT song_id FROM songs')->fetchAll(),
        'song_id',
    ));

    $db->beginTransaction();
    try {
        $upsertType = $db->prepare(
            'INSERT INTO track_types (name, label, icon, sort_order)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE icon = VALUES(icon), sort_order = VALUES(sort_order)',
        );
        $deleteAssignments = $db->prepare('DELETE FROM song_tracks WHERE type_name = ?');
        $insertAssignment = $db->prepare(
            'INSERT IGNORE INTO song_tracks (song_id, type_name) VALUES (?, ?)',
        );

        $names = [];
        $audioCount = 0;
        $sortOrder = 1;

        foreach ($directories as $name => $folder) {
            $names[] = $name;
            $label = isset($existingTypes[$name]) && trim((string) $existingTypes[$name]['label']) !== ''
                ? (string) $existingTypes[$name]['label']
                : track_label_from_name($name);
            $iconFile = find_track_icon($folder, $name);
            $icon = $iconFile === null ? null : "audio/$name/$iconFile";

            $upsertType->execute([$name, $label, $icon, $sortOrder++]);
            $deleteAssignments->execute([$name]);

            $files = scandir($folder) ?: [];
            natcasesort($files);
            foreach ($files as $file) {
                $path = $folder . '/' . $file;
                if (!is_file($path) || strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'mp3') {
                    continue;
                }
                $songId = trim(pathinfo($file, PATHINFO_FILENAME));
                if (!preg_match(SONG_ID_RE, $songId)) {
                    error_log("[edeno-aidai] Praleistas netinkamo numerio audio failas: $name/$file");
                    continue;
                }
                if (!isset($knownSongs[$songId])) {
                    error_log("[edeno-aidai] Audio failui nėra giesmės DB: $name/$file");
                    continue;
                }
                $insertAssignment->execute([$songId, $name]);
                $audioCount++;
            }
        }

        if ($names) {
            $placeholders = implode(',', array_fill(0, count($names), '?'));
            $db->prepare("DELETE FROM track_types WHERE name NOT IN ($placeholders)")
                ->execute($names);
        } else {
            $db->exec('DELETE FROM track_types');
        }

        $db->commit();
        touch($syncedMarker);
        $result = [
            'categories' => count($names),
            'audioFiles' => $audioCount,
        ];
        return $result;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    } finally {
        flock($lockHandle, LOCK_UN);
        fclose($lockHandle);
    }
}

// ─── Įrašų tipai ─────────────────────────────────────────────────────

function fetch_track_types(PDO $db): array
{
    return $db->query('SELECT * FROM track_types ORDER BY sort_order, name')->fetchAll();
}

function track_to_api(PDO $db, array $row): array
{
    $statement = $db->prepare(
        'SELECT song_id FROM song_tracks WHERE type_name = ?
         ORDER BY CAST(song_id AS UNSIGNED), song_id',
    );
    $statement->execute([$row['name']]);
    return [
        'name' => $row['name'],
        'label' => $row['label'],
        'icon' => $row['icon'],
        'tracks' => array_column($statement->fetchAll(), 'song_id'),
    ];
}

// MP3 modification times of one recording type, keyed by song number, from
// a single listing of its folder.
function audio_file_versions(string $type): array
{
    $folder = audio_dir() . "/$type";
    $versions = [];
    // A folder removed since the last audio sync is simply empty
    foreach ((is_dir($folder) ? scandir($folder) : false) ?: [] as $file) {
        $path = "$folder/$file";
        if (!is_file($path) || strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'mp3') {
            continue;
        }
        $versions[trim(pathinfo($file, PATHINFO_FILENAME))] = (int) filemtime($path);
    }
    return $versions;
}

// { <songId>: <mtime> } of the lyric timings next to the recordings
// (<song>.sync.json). The app puts this version in the timing file's URL, so a
// changed file gets a new URL past Cloudflare and browser caches (the file is
// replaced without its MP3 when only the timings are corrected).
function sync_file_versions(string $type): array
{
    $folder = audio_dir() . "/$type";
    $versions = [];
    foreach ((is_dir($folder) ? scandir($folder) : false) ?: [] as $file) {
        if (!str_ends_with(strtolower($file), '.sync.json') || !is_file("$folder/$file")) {
            continue;
        }
        $versions[trim(substr($file, 0, -strlen('.sync.json')))] = (int) filemtime("$folder/$file");
    }
    return $versions;
}

// ─── Vieši JSON (db.json / tracks.json pavidalas kaip anksčiau) ──────
// Only fields are added here; installed older clients read the rest as is.
// noteVersions and versions are kept out of the admin backup.

function build_public_db(PDO $db): array
{
    $rows = $db->query('SELECT * FROM songs ORDER BY CAST(song_id AS UNSIGNED), song_id')->fetchAll();
    return array_map(function ($row) {
        $song = song_to_api($row);
        $song['noteVersions'] = note_versions_for_song((string) $row['song_id'], $song['notePages']);
        return $song;
    }, $rows);
}

function build_public_tracks(PDO $db): array
{
    return array_map(function ($row) use ($db) {
        $track = track_to_api($db, $row);
        $track['versions'] = (object) array_intersect_key(
            audio_file_versions($track['name']),
            array_flip($track['tracks']),
        );
        $track['syncVersions'] = (object) array_intersect_key(
            sync_file_versions($track['name']),
            array_flip($track['tracks']),
        );
        return $track;
    }, fetch_track_types($db));
}

// Changes whenever db.json or tracks.json would, including when a media file
// is replaced, so clients can poll this instead of downloading both.
function public_data_version(array $songs, array $tracks): string
{
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    return sha1(json_encode($songs, $flags) . "\n" . json_encode($tracks, $flags));
}

/**
 * Complete content backup. It contains the data needed to rebuild the
 * application database, but deliberately excludes credentials, sessions, and
 * binary media files such as MP3 and sheet-music files.
 */
function build_database_export(PDO $db): array
{
    $lists = fetch_lists_map($db);
    $rows = $db->query(
        'SELECT * FROM songs ORDER BY CAST(song_id AS UNSIGNED), song_id',
    )->fetchAll();
    $songs = array_map(
        fn ($row) => song_to_api($row, $lists[$row['song_id']] ?? []),
        $rows,
    );

    $trackTypes = [];
    foreach (fetch_track_types($db) as $row) {
        $track = track_to_api($db, $row);
        $track['sortOrder'] = (int) $row['sort_order'];
        $trackTypes[] = $track;
    }

    return [
        'format' => 'edeno-aidai-database',
        'version' => 1,
        'exportedAt' => gmdate(DATE_ATOM),
        'songs' => $songs,
        'trackTypes' => $trackTypes,
    ];
}

