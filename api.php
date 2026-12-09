<?php
/**
 * NEXPLAY - PHP Backend REST API
 * Handles sessions, catalog actions, subscriptions, and Supabase/local storage.
 */

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.gc_maxlifetime', '34560000');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? '1' : '0');
if (PHP_VERSION_ID >= 70300) {
    ini_set('session.cookie_samesite', 'Strict');
}
session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$dbFile = __DIR__ . '/data/db.json';

function loadLocalEnv($path) {
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        if ($name !== '' && getenv($name) === false) {
            putenv($name . '=' . trim($value, "\"'"));
        }
    }
}

loadLocalEnv(__DIR__ . '/.env');

function supabaseConfig() {
    $url = trim((string)getenv('SUPABASE_URL'));
    $key = trim((string)getenv('SUPABASE_SECRET_KEY'));
    if ($key === '') {
        $key = trim((string)getenv('SUPABASE_SERVICE_ROLE_KEY'));
    }
    if ($url === '' && $key === '') {
        return null;
    }
    if ($url === '' || $key === '' || !function_exists('curl_init')) {
        throw new RuntimeException('Supabase configuration is incomplete or PHP cURL is unavailable. Set SUPABASE_URL and SUPABASE_SECRET_KEY.');
    }
    return ['url' => rtrim($url, '/'), 'key' => $key];
}

function supabaseRequest($method, $resource, $payload = null) {
    $config = supabaseConfig();
    if ($config === null) {
        throw new RuntimeException('Supabase is not configured.');
    }

    $curl = curl_init($config['url'] . '/rest/v1/' . $resource);
    $headers = [
        'apikey: ' . $config['key'],
        'Authorization: Bearer ' . $config['key'],
        'Accept: application/json',
        'Content-Type: application/json',
        'Prefer: resolution=merge-duplicates,return=representation'
    ];
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 5
    ];
    if ($payload !== null) {
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new RuntimeException('Could not encode Supabase request data.');
        }
        $options[CURLOPT_POSTFIELDS] = $json;
    }
    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);
    $curlError = curl_error($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($response === false) {
        throw new RuntimeException('Supabase request failed: ' . $curlError);
    }
    if ($status < 200 || $status >= 300) {
        $details = json_decode($response, true);
        $message = is_array($details) ? ($details['message'] ?? $details['error'] ?? 'Unknown Supabase error') : 'Unknown Supabase error';
        throw new RuntimeException('Supabase returned HTTP ' . $status . ': ' . $message);
    }
    if ($response === '') {
        return [];
    }
    $decoded = json_decode($response, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Supabase returned an invalid response.');
    }
    return $decoded;
}

function readDB($file) {
    if (supabaseConfig() !== null) {
        $rows = supabaseRequest('GET', 'jerry_site_state?id=eq.main&select=payload');
        if (count($rows) > 0 && isset($rows[0]['payload']) && is_array($rows[0]['payload'])) {
            return $rows[0]['payload'];
        }
        if (!is_file($file)) {
            throw new RuntimeException('Database file not found for initial Supabase setup.');
        }
        $initialData = json_decode(file_get_contents($file), true);
        if (!is_array($initialData)) {
            throw new RuntimeException('Local database file contains invalid JSON.');
        }
        unset($initialData['subscribers'], $initialData['contactMessages']);
        supabaseRequest('POST', 'jerry_site_state?on_conflict=id', [
            'id' => 'main',
            'payload' => $initialData
        ]);
        return $initialData;
    }

    if (!file_exists($file)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database file not found.']);
        exit;
    }
    $content = file_get_contents($file);
    $data = json_decode($content, true);
    if (!is_array($data)) {
        throw new RuntimeException('Local database file contains invalid JSON.');
    }
    return $data;
}

function writeDB($file, $data) {
    if (supabaseConfig() !== null) {
        return supabaseRequest('POST', 'jerry_site_state?on_conflict=id', [
            'id' => 'main',
            'payload' => $data
        ]) !== false;
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return file_put_contents($file, $json, LOCK_EX) !== false;
}

function persistDB($file, $data) {
    if (!writeDB($file, $data)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Could not save application data.']);
        exit;
    }
}

function saveSubscriber($email) {
    if (supabaseConfig() !== null) {
        $filter = rawurlencode('eq.' . $email);
        $existing = supabaseRequest('GET', 'subscribers?email=' . $filter . '&select=id&limit=1');
        if (count($existing) > 0) {
            return true;
        }
        supabaseRequest('POST', 'subscribers', ['email' => $email]);
        return false;
    }

    global $db;
    $db['subscribers'] = $db['subscribers'] ?? [];
    foreach ($db['subscribers'] as $subscriber) {
        if (strtolower((string)($subscriber['email'] ?? '')) === $email) {
            return true;
        }
    }
    $db['subscribers'][] = [
        'id' => 'subscriber-' . time() . '-' . rand(100, 999),
        'email' => $email,
        'status' => 'active',
        'createdAt' => date(DATE_ATOM)
    ];
    persistDB($GLOBALS['dbFile'], $db);
    return false;
}

function insertContactMessage($name, $email, $message) {
    if (supabaseConfig() !== null) {
        supabaseRequest('POST', 'contact_messages', [
            'name' => $name,
            'email' => $email,
            'message' => $message
        ]);
        return;
    }

    global $db;
    $db['contactMessages'] = $db['contactMessages'] ?? [];
    $db['contactMessages'][] = [
        'id' => 'message-' . time() . '-' . rand(100, 999),
        'name' => $name,
        'email' => $email,
        'message' => $message,
        'read' => false,
        'createdAt' => date(DATE_ATOM)
    ];
    persistDB($GLOBALS['dbFile'], $db);
}

set_exception_handler(function ($error) {
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => $error->getMessage()]);
});

// Parse JSON body for POST requests
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? ($input['action'] ?? 'init');

try {
    $db = readDB($dbFile);
} catch (RuntimeException $error) {
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => $error->getMessage()]);
    exit;
}
$portfolioSchemaVersion = (int)($db['portfolioSchemaVersion'] ?? 0);
$seedContent = json_decode(file_get_contents($dbFile), true);
if (!is_array($seedContent)) {
    throw new RuntimeException('Portfolio seed data contains invalid JSON.');
}
$db = migratePortfolioData($db, $seedContent);
if ($portfolioSchemaVersion < 5) {
    persistDB($dbFile, $db);
}

function isAdmin() {
    return isset($_SESSION['adminAuthenticated']) && $_SESSION['adminAuthenticated'] === true;
}

function requireAdmin() {
    if (!isAdmin()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Administrator authentication required']);
        exit;
    }
}

function failRequest($status, $message) {
    http_response_code($status);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

function recordActivity(&$data, $summary) {
    $activities = $data['activityLogs'] ?? [];
    if (!is_array($activities)) {
        $activities = [];
    }
    array_unshift($activities, [
        'id' => bin2hex(random_bytes(12)),
        'summary' => $summary,
        'createdAt' => date(DATE_ATOM)
    ]);
    $data['activityLogs'] = array_slice($activities, 0, 50);
}

function validMediaReference($value, $allowEmpty = true) {
    $value = trim((string)$value);
    if ($value === '') {
        return $allowEmpty;
    }
    if (preg_match('/^assets\/[a-zA-Z0-9._\/-]+$/', $value) && strpos($value, '..') === false) {
        return true;
    }
    return filter_var($value, FILTER_VALIDATE_URL) !== false && strpos($value, 'https://') === 0;
}

function validExternalUrl($value, $allowEmpty = true) {
    $value = trim((string)$value);
    if ($value === '') {
        return $allowEmpty;
    }
    return filter_var($value, FILTER_VALIDATE_URL) !== false && strpos($value, 'https://') === 0;
}

function validYoutubeUrl($value) {
    $parts = parse_url((string)$value);
    if (!is_array($parts) || !isset($parts['host']) || !in_array(strtolower($parts['host']), ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'], true)) {
        return false;
    }
    return preg_match('/^[a-zA-Z0-9_-]{11}$/', (string)($parts['query'] ?? '')) > 0
        || preg_match('#^/(?:embed/|shorts/)?[a-zA-Z0-9_-]{11}/?$#', (string)($parts['path'] ?? '')) > 0
        || (isset($parts['query']) && preg_match('/(?:^|&)v=[a-zA-Z0-9_-]{11}(?:&|$)/', $parts['query']) > 0);
}

function youtubeVideoIdFromUrl($url) {
    if (!validYoutubeUrl($url)) {
        return '';
    }
    $parts = parse_url((string)$url);
    if (strtolower((string)($parts['host'] ?? '')) === 'youtu.be') {
        $videoId = trim((string)($parts['path'] ?? ''), '/');
    } elseif (isset($parts['query'])) {
        parse_str($parts['query'], $query);
        $videoId = (string)($query['v'] ?? '');
    } else {
        $videoId = preg_replace('#^/(?:embed/|shorts/)?#', '', (string)($parts['path'] ?? ''));
        $videoId = trim($videoId, '/');
    }
    return preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) ? $videoId : '';
}

function truncateUtf8Bytes($value, $maxBytes) {
    $value = trim((string)$value);
    while (strlen($value) > $maxBytes) {
        $value = substr($value, 0, -1);
    }
    while ($value !== '' && preg_match('//u', $value) !== 1) {
        $value = substr($value, 0, -1);
    }
    return trim($value);
}

function fetchYoutubeChannelFeed($channelId) {
    if (!preg_match('/^UC[A-Za-z0-9_-]{22}$/', $channelId) || !function_exists('curl_init') || !function_exists('simplexml_load_string')) {
        throw new RuntimeException('YouTube channel sync requirements are unavailable.');
    }
    $curl = curl_init('https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode($channelId));
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_USERAGENT => 'JerryCollection/1.0'
    ]);
    $response = curl_exec($curl);
    $curlError = curl_error($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($response === false) {
        throw new RuntimeException('YouTube feed request failed: ' . $curlError);
    }
    if ($status < 200 || $status >= 300) {
        throw new RuntimeException('YouTube feed returned HTTP ' . $status . '.');
    }

    $previousLibxmlSetting = libxml_use_internal_errors(true);
    $feed = simplexml_load_string($response, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
    libxml_clear_errors();
    libxml_use_internal_errors($previousLibxmlSetting);
    if (!$feed) {
        throw new RuntimeException('YouTube returned an invalid RSS feed.');
    }
    $youtubeNamespace = 'http://www.youtube.com/xml/schemas/2015';
    $atomNamespace = 'http://www.w3.org/2005/Atom';
    $mediaNamespace = 'http://search.yahoo.com/mrss/';
    $feedChannelId = (string)$feed->children($youtubeNamespace)->channelId;
    if ($feedChannelId !== substr($channelId, 2)) {
        throw new RuntimeException('YouTube RSS feed belongs to a different channel.');
    }

    $entries = [];
    foreach ($feed->children($atomNamespace)->entry as $entry) {
        $videoId = trim((string)$entry->children($youtubeNamespace)->videoId);
        $title = trim((string)$entry->children($atomNamespace)->title);
        if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) || $title === '') {
            continue;
        }
        $alternateUrl = '';
        foreach ($entry->children($atomNamespace)->link as $link) {
            $alternateUrl = $link->asXML();
            break;
        }
        $mediaGroup = $entry->children($mediaNamespace)->group;
        $mediaChildren = $mediaGroup->children($mediaNamespace);
        $thumbnail = 'https://i.ytimg.com/vi/' . $videoId . '/hqdefault.jpg';
        $description = trim((string)$mediaChildren->description);
        $entries[] = [
            'videoId' => $videoId,
            'title' => truncateUtf8Bytes($title, 100),
            'description' => strlen($description) <= 1000 ? $description : '',
            'thumbnail' => $thumbnail,
            'publishedAt' => trim((string)$entry->children($atomNamespace)->published),
            'category' => strpos($alternateUrl, '/shorts/') !== false ? 'Shorts' : 'Gameplay',
            'youtubeUrl' => strpos($alternateUrl, '/shorts/') !== false
                ? 'https://www.youtube.com/shorts/' . $videoId
                : 'https://www.youtube.com/watch?v=' . $videoId
        ];
    }
    return $entries;
}

function youtubeGameSpecForEntry($title, $description) {
    $text = strtolower($title . ' ' . $description);
    $knownGames = [
        [
            'id' => 'bgmi',
            'aliases' => ['bgmi', 'battlegrounds mobile india', 'pubg mobile', 'pubgm'],
            'title' => 'BGMI',
            'genre' => 'Battle royale',
            'genres' => ['Battle royale', 'Multiplayer'],
            'description' => 'A tactical battle royale experience from Jerry_OP gameplay uploads.',
            'developer' => 'KRAFTON',
            'publisher' => 'KRAFTON'
        ],
        [
            'id' => 'blox-fruits',
            'aliases' => ['blox fruits'],
            'title' => 'Blox Fruits (Roblox)',
            'genre' => 'Adventure',
            'genres' => ['Adventure', 'RPG', 'Multiplayer'],
            'description' => 'An adventure RPG played on Roblox, with exploration, quests, and multiplayer battles.',
            'developer' => 'Gamer Robot Inc.',
            'publisher' => 'Roblox'
        ],
        [
            'id' => 'x-men-origins-wolverine',
            'aliases' => ['x-men origins: wolverine', 'x-men origins wolverine'],
            'title' => 'X-Men Origins: Wolverine',
            'genre' => 'Action',
            'genres' => ['Action', 'Hack and slash'],
            'description' => 'An action-packed hack-and-slash adventure starring Wolverine.',
            'developer' => 'Raven Software',
            'publisher' => 'Activision'
        ],
        [
            'id' => 'valorant',
            'aliases' => ['valorant'],
            'title' => 'VALORANT',
            'genre' => 'Tactical shooter',
            'genres' => ['Tactical shooter', 'Multiplayer'],
            'description' => 'A team-based tactical shooter featuring agent abilities.',
            'developer' => 'Riot Games',
            'publisher' => 'Riot Games',
            'year' => '2020'
        ]
    ];
    foreach ($knownGames as $game) {
        foreach ($game['aliases'] as $alias) {
            if (strpos($text, $alias) !== false) {
                return $game;
            }
        }
    }

    if (preg_match('/(?:^|\n)\s*(?:🎮\s*)?game\s*:\s*([^\r\n]+)/iu', $description, $matches)) {
        $title = trim(preg_replace('/\s*[–—|].*$/u', '', $matches[1]));
        if ($title !== '' && strlen($title) <= 80) {
            $id = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
            if ($id !== '') {
                return [
                    'id' => 'youtube-game-' . substr($id, 0, 60),
                    'aliases' => [$title],
                    'title' => $title,
                    'genre' => 'Other',
                    'genres' => ['Other'],
                    'description' => 'A game featured in Jerry_OP YouTube gameplay.',
                    'developer' => '',
                    'publisher' => ''
                ];
            }
        }
    }
    return null;
}

function matchingGameIdForVideo($title, $description, $games) {
    $spec = youtubeGameSpecForEntry($title, $description);
    if ($spec !== null) {
        foreach ($games as $game) {
            if ((string)($game['id'] ?? '') === (string)$spec['id']
                || strcasecmp(trim((string)($game['title'] ?? '')), (string)$spec['title']) === 0) {
                return (string)$game['id'];
            }
        }
    }

    $videoText = preg_replace('/[^a-z0-9]+/', ' ', strtolower($title . ' ' . $description));
    $aliases = [
        'bgmi' => ['bgmi', 'battlegrounds mobile india', 'pubg mobile', 'pubgm'],
        'blox-fruits' => ['blox fruits'],
        'x-men-origins-wolverine' => ['x men origins wolverine', 'wolverine'],
        'valorant' => ['valorant'],
        'gta-vi' => ['grand theft auto v', 'gta v', 'gta 5'],
        'ghost-of-tsushima' => ['ghost of tsushima'],
        'last-of-us-part-i' => ['the last of us part i', 'the last of us part 1', 'tlou part i']
    ];

    foreach ($games as $game) {
        if (!is_array($game)) {
            continue;
        }
        $phrases = array_merge(
            [(string)($game['title'] ?? '')],
            $aliases[(string)($game['id'] ?? '')] ?? []
        );
        foreach ($phrases as $phrase) {
            $normalizedPhrase = trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($phrase)));
            if ($normalizedPhrase !== '' && strpos(' ' . $videoText . ' ', ' ' . $normalizedPhrase . ' ') !== false) {
                return (string)$game['id'];
            }
        }
    }
    return '';
}

function linkGameplayVideosToGames(&$db) {
    $changed = false;
    $games = is_array($db['games'] ?? null) ? $db['games'] : [];
    if (!is_array($db['gameplayVideos'] ?? null)) {
        $db['gameplayVideos'] = [];
    }
    foreach ($db['gameplayVideos'] as &$video) {
        if (!is_array($video) || trim((string)($video['gameId'] ?? '')) !== '') {
            continue;
        }
        $gameId = matchingGameIdForVideo(
            (string)($video['title'] ?? ''),
            (string)($video['description'] ?? ''),
            $games
        );
        if ($gameId !== '') {
            $video['gameId'] = $gameId;
            $changed = true;
        }
    }
    unset($video);
    return $changed;
}

function applyValorantLogo(&$db) {
    if (!is_array($db['games'] ?? null)) {
        return false;
    }
    foreach ($db['games'] as &$game) {
        if ((string)($game['id'] ?? '') !== 'valorant') {
            continue;
        }
        $image = trim((string)($game['image'] ?? ''));
        if ($image === '' || strpos($image, 'https://i.ytimg.com/') === 0) {
            $game['image'] = 'assets/uploads/valorant-logo.png';
            unset($game);
            return true;
        }
        unset($game);
        return false;
    }
    unset($game);
    return false;
}

function applyInitialGameStatusUpdates(&$db) {
    if ((int)($db['gameStatusUpdateVersion'] ?? 0) >= 1 || !is_array($db['games'] ?? null)) {
        return false;
    }

    $statuses = [
        'valorant' => 'Playing daily',
        'blox-fruits' => 'Playing daily',
        'x-men-origins-wolverine' => 'Completed'
    ];
    foreach ($db['games'] as &$game) {
        $id = (string)($game['id'] ?? '');
        if (isset($statuses[$id]) && (string)($game['status'] ?? '') !== $statuses[$id]) {
            $game['status'] = $statuses[$id];
        }
    }
    unset($game);

    $db['gameStatusUpdateVersion'] = 1;
    return true;
}

function applyNeedForSpeedHeatAchievements(&$db) {
    if ((int)($db['needForSpeedHeatAchievementVersion'] ?? 0) >= 1 || !is_array($db['games'] ?? null)) {
        return false;
    }

    $achievements = [
        "Don't Quit Your Day Job — Complete your first Daily Challenge",
        'All For One — Reach max Crew Level with your Crew',
        'Wrap It Up! — Customize a vehicle with a wrap',
        'Humble Beginnings — Reach REP Level 2',
        'Welcome to Palm City — Pick your first ride'
    ];
    foreach ($db['games'] as &$game) {
        if ((string)($game['id'] ?? '') !== 'item-6d8cf74762ae5297b5b014ac'
            && strcasecmp(trim((string)($game['title'] ?? '')), 'Need for Speed™ Heat') !== 0) {
            continue;
        }
        $existing = is_array($game['achievements'] ?? null) ? $game['achievements'] : [];
        $game['achievements'] = array_values(array_unique(array_merge($existing, $achievements)));
        break;
    }
    unset($game);
    $db['needForSpeedHeatAchievementVersion'] = 1;
    return true;
}

function applyWatchDogsAchievements(&$db) {
    if (!is_array($db['games'] ?? null)) {
        return false;
    }

    $achievement = 'Hello World — Take down Maurice';
    $changed = false;
    foreach ($db['games'] as &$game) {
        $normalizedTitle = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string)($game['title'] ?? '')));
        if (strpos($normalizedTitle, 'watchdogs') !== 0) {
            continue;
        }

        $achievements = is_array($game['achievements'] ?? null) ? $game['achievements'] : [];
        if (!in_array($achievement, $achievements, true)) {
            $achievements[] = $achievement;
            $game['achievements'] = $achievements;
            $changed = true;
        }
    }
    unset($game);
    return $changed;
}

function applyXMenGalleryImage(&$db) {
    if (!is_array($db['galleryImages'] ?? null)) {
        $db['galleryImages'] = [];
    }

    foreach ($db['galleryImages'] as $image) {
        if ((string)($image['id'] ?? '') === 'x-men-origins-wolverine-skydiving') {
            return false;
        }
    }

    $db['galleryImages'][] = [
        'id' => 'x-men-origins-wolverine-skydiving',
        'title' => 'X-Men Origins: Wolverine — Skydiving',
        'category' => 'Game worlds',
        'image' => 'assets/uploads/x-men-origins-wolverine-skydiving.png'
    ];
    return true;
}

function syncYoutubeChannelUploads(&$db) {
    $channelId = 'UCX51xv0SHwG4IPtMH0LEvGQ';
    if (trim((string)($db['websiteSettings']['youtubeChannel'] ?? '')) === '') {
        return ['changed' => false, 'added' => 0, 'error' => null];
    }
    $sync = is_array($db['youtubeSync'] ?? null) ? $db['youtubeSync'] : [];
    $now = time();
    $metadataUpgradeNeeded = false;
    foreach ($db['gameplayVideos'] ?? [] as $video) {
        if (($video['source'] ?? '') === 'youtube-channel' && (int)($video['youtubeMetadataVersion'] ?? 0) < 4) {
            $metadataUpgradeNeeded = true;
            break;
        }
    }
    if (!$metadataUpgradeNeeded && (string)($sync['channelId'] ?? '') === $channelId && $now - (int)($sync['lastCheckedAt'] ?? 0) < 300) {
        return ['changed' => false, 'added' => 0, 'error' => null];
    }
    $sync['channelId'] = $channelId;
    $sync['lastCheckedAt'] = $now;
    $sync['deletedVideoIds'] = array_values(array_filter(
        is_array($sync['deletedVideoIds'] ?? null) ? $sync['deletedVideoIds'] : [],
        function ($id) { return preg_match('/^[A-Za-z0-9_-]{11}$/', (string)$id) === 1; }
    ));
    $sync['deletedGameIds'] = array_values(array_filter(
        is_array($sync['deletedGameIds'] ?? null) ? $sync['deletedGameIds'] : [],
        function ($id) { return preg_match('/^[a-zA-Z0-9-]{1,80}$/', (string)$id) === 1; }
    ));
    $db['youtubeSync'] = $sync;
    $added = 0;
    try {
        $entries = fetchYoutubeChannelFeed($channelId);
        $db['gameplayVideos'] = is_array($db['gameplayVideos'] ?? null) ? $db['gameplayVideos'] : [];
        $db['games'] = is_array($db['games'] ?? null) ? $db['games'] : [];
        foreach (array_reverse($entries) as $entry) {
            $videoId = $entry['videoId'];
            if (in_array($videoId, $db['youtubeSync']['deletedVideoIds'], true)) {
                continue;
            }
            $videoIndex = null;
            foreach ($db['gameplayVideos'] as $index => $existingVideo) {
                $existingVideoId = (string)($existingVideo['youtubeVideoId'] ?? youtubeVideoIdFromUrl($existingVideo['youtubeUrl'] ?? ''));
                if ($existingVideoId === $videoId) {
                    $videoIndex = $index;
                    break;
                }
            }

            $gameSpec = youtubeGameSpecForEntry($entry['title'], $entry['description']);
            if ($gameSpec !== null) {
                $gameExists = false;
                foreach ($db['games'] as $existingGame) {
                    if ((string)($existingGame['id'] ?? '') === $gameSpec['id']
                        || strcasecmp(trim((string)($existingGame['title'] ?? '')), $gameSpec['title']) === 0) {
                        $gameExists = true;
                        break;
                    }
                }
                if (!$gameExists && !in_array($gameSpec['id'], $db['youtubeSync']['deletedGameIds'], true)) {
                    unset($gameSpec['aliases']);
                    $gameSpec['status'] = 'In collection';
                    $gameSpec['image'] = $gameSpec['id'] === 'valorant'
                        ? 'assets/uploads/valorant-logo.png'
                        : $entry['thumbnail'];
                    array_unshift($db['games'], $gameSpec);
                    $added++;
                }
            }

            $video = [
                'id' => 'youtube-' . $videoId,
                'title' => $entry['title'],
                'description' => $entry['description'],
                'youtubeUrl' => $entry['youtubeUrl'],
                'thumbnail' => $entry['thumbnail'],
                'category' => $entry['category'],
                'gameId' => matchingGameIdForVideo($entry['title'], $entry['description'], $db['games']),
                'featured' => false,
                'publishedAt' => $entry['publishedAt'],
                'youtubeVideoId' => $videoId,
                'source' => 'youtube-channel',
                'youtubeMetadataVersion' => 4
            ];
            if ($videoIndex === null) {
                if (count($db['gameplayVideos']) < 200) {
                    array_unshift($db['gameplayVideos'], $video);
                    $added++;
                }
            } elseif (($db['gameplayVideos'][$videoIndex]['source'] ?? '') !== 'youtube-channel'
                || (int)($db['gameplayVideos'][$videoIndex]['youtubeMetadataVersion'] ?? 0) < 4) {
                $existingVideo = $db['gameplayVideos'][$videoIndex];
                $video['id'] = (string)($existingVideo['id'] ?? $video['id']);
                $video['featured'] = !empty($existingVideo['featured']);
                $video['gameId'] = (string)($existingVideo['gameId'] ?? $video['gameId']);
                array_splice($db['gameplayVideos'], $videoIndex, 1);
                array_unshift($db['gameplayVideos'], array_merge($existingVideo, $video));
            }
        }
        $db['youtubeSync']['lastSuccessAt'] = $now;
        unset($db['youtubeSync']['lastError']);
        return ['changed' => true, 'added' => $added, 'error' => null];
    } catch (RuntimeException $error) {
        error_log('YouTube channel sync failed: ' . $error->getMessage());
        $db['youtubeSync']['lastError'] = truncateUtf8Bytes($error->getMessage(), 250);
        return ['changed' => true, 'added' => 0, 'error' => 'YouTube sync is temporarily unavailable; showing saved videos.'];
    }
}

function adminItemData($collection, $item, $db = []) {
    if (!is_array($item)) {
        failRequest(400, 'A valid item is required.');
    }
    $title = trim((string)($item['title'] ?? ''));
    if ($title === '' || strlen($title) > 100) {
        failRequest(400, 'A title of 1–100 characters is required.');
    }

    if ($collection === 'games') {
        $description = trim((string)($item['description'] ?? ''));
        $experience = trim((string)($item['experience'] ?? ''));
        $status = trim((string)($item['status'] ?? 'Status not set'));
        $developer = trim((string)($item['developer'] ?? ''));
        $publisher = trim((string)($item['publisher'] ?? ''));
        $eaAccountId = trim((string)($item['eaAccountId'] ?? ''));
        $image = trim((string)($item['image'] ?? ''));
        $genres = $item['genres'] ?? [];
        if (!is_array($genres)) {
            $genres = [];
        }
        $genres = array_values(array_filter(array_map(function ($genre) {
            return substr(trim((string)$genre), 0, 40);
        }, $genres), function ($genre) { return $genre !== ''; }));
        $achievements = $item['achievements'] ?? [];
        if (!is_array($achievements) || count($achievements) > 20) {
            failRequest(400, 'Game achievements must be a list of up to 20 items.');
        }
        $achievements = array_values(array_filter(array_map(function ($achievement) {
            return trim((string)$achievement);
        }, $achievements), function ($achievement) { return $achievement !== ''; }));
        foreach ($achievements as $achievement) {
            if (strlen($achievement) > 160) {
                failRequest(400, 'Each game achievement must be 160 characters or fewer.');
            }
        }
        if (strlen($description) > 1000 || strlen($experience) > 2000 || strlen($status) > 60 || strlen($developer) > 100 || strlen($publisher) > 100 || strlen($eaAccountId) > 80 || ($eaAccountId !== '' && !preg_match('/^[A-Za-z0-9._-]+$/', $eaAccountId)) || count($genres) > 8 || !validMediaReference($image)) {
            failRequest(400, 'Game details are invalid or exceed the allowed limits.');
        }
        return [
            'title' => $title,
            'genre' => $genres[0] ?? 'Other',
            'genres' => $genres,
            'status' => $status,
            'description' => $description,
            'experience' => $experience,
            'achievements' => $achievements,
            'developer' => $developer,
            'publisher' => $publisher,
            'eaAccountId' => $eaAccountId,
            'image' => $image
        ];
    }

    if ($collection === 'gameplayVideos') {
        $description = trim((string)($item['description'] ?? ''));
        $youtubeUrl = trim((string)($item['youtubeUrl'] ?? ''));
        $thumbnail = trim((string)($item['thumbnail'] ?? ''));
        $category = trim((string)($item['category'] ?? 'Gameplay'));
        $gameId = trim((string)($item['gameId'] ?? ''));
        $gameExists = $gameId === '';
        foreach ($db['games'] ?? [] as $game) {
            if ((string)($game['id'] ?? '') === $gameId) {
                $gameExists = true;
                break;
            }
        }
        if (!validYoutubeUrl($youtubeUrl) || strlen($description) > 1000 || strlen($category) > 50 || !validMediaReference($thumbnail) || !$gameExists) {
            failRequest(400, 'Enter a valid YouTube video and valid video details.');
        }
        return [
            'title' => $title,
            'description' => $description,
            'youtubeUrl' => $youtubeUrl,
            'thumbnail' => $thumbnail,
            'category' => $category,
            'gameId' => $gameId,
            'featured' => !empty($item['featured'])
        ];
    }

    if ($collection === 'galleryImages') {
        $image = trim((string)($item['image'] ?? ''));
        $category = trim((string)($item['category'] ?? 'Uncategorized'));
        if (!validMediaReference($image, false) || strlen($category) > 50) {
            failRequest(400, 'Enter a valid image reference and category.');
        }
        return ['title' => $title, 'category' => $category, 'image' => $image];
    }

    failRequest(400, 'Unsupported content collection.');
}

function mergeDefaultCollection($current, $defaults) {
    if (!is_array($current)) {
        return $defaults;
    }
    $currentIds = [];
    foreach ($current as $index => $item) {
        if (!is_array($item) || !isset($item['id'])) {
            continue;
        }
        $id = (string)$item['id'];
        $currentIds[$id] = $index;
    }
    foreach ($defaults as $default) {
        $id = (string)($default['id'] ?? '');
        if ($id === '' || !array_key_exists($id, $currentIds)) {
            $current[] = $default;
            continue;
        }
        $index = $currentIds[$id];
        $current[$index] = array_merge($default, $current[$index]);
    }
    return array_values($current);
}

function migratePortfolioData($data, $defaults) {
    $version = (int)($data['portfolioSchemaVersion'] ?? 0);
    if ($version < 1) {
        foreach (['games', 'gameplayVideos', 'achievements', 'galleryImages'] as $collection) {
            $data[$collection] = mergeDefaultCollection($data[$collection] ?? [], $defaults[$collection] ?? []);
        }
        $defaultProfile = $defaults['profiles'][0] ?? [];
        $currentProfiles = $data['profiles'] ?? [];
        if (isset($currentProfiles[0]) && is_array($currentProfiles[0])) {
            $currentProfiles[0] = array_merge($defaultProfile, $currentProfiles[0]);
            $data['profiles'] = $currentProfiles;
        } elseif ($defaultProfile) {
            $data['profiles'] = [$defaultProfile];
        }
        $data['websiteSettings'] = array_merge($defaults['websiteSettings'] ?? [], $data['websiteSettings'] ?? []);
    }
    if ($version < 2) {
        foreach (['games' => ['blox-fruits'], 'gameplayVideos' => ['blox-fruits-gameplay']] as $collection => $removedIds) {
            $data[$collection] = array_values(array_filter($data[$collection] ?? [], function ($item) use ($removedIds) {
                return !in_array((string)($item['id'] ?? ''), $removedIds, true);
            }));
        }
    }
    if ($version < 3) {
        $data['gameplayVideos'] = array_values(array_filter($data['gameplayVideos'] ?? [], function ($video) {
            return strcasecmp(trim((string)($video['title'] ?? '')), 'Roblox Game') !== 0;
        }));
    }
    if ($version < 4) {
        foreach ($data['games'] ?? [] as &$game) {
            if ((string)($game['id'] ?? '') === 'other-games') {
                $game['title'] = 'More Games Will Come Soon';
            }
        }
        unset($game);
    }
    if ($version < 5) {
        $data['games'] = array_values(array_filter($data['games'] ?? [], function ($game) {
            return (string)($game['id'] ?? '') !== 'other-games';
        }));
    }
    $data['activityLogs'] = is_array($data['activityLogs'] ?? null) ? $data['activityLogs'] : [];
    $data['portfolioSchemaVersion'] = 5;
    return $data;
}

// Ignore stale profile IDs from sessions created before the catalog was reset.
$profileIds = array_column($db['profiles'] ?? [], 'id');
if (in_array($_SESSION['activeProfileId'] ?? null, $profileIds, true)) {
    $db['activeProfileId'] = $_SESSION['activeProfileId'];
} elseif (!in_array($db['activeProfileId'] ?? null, $profileIds, true) && count($profileIds) > 0) {
    $db['activeProfileId'] = $profileIds[0];
}

switch ($action) {
    case 'admin_status':
        echo json_encode([
            'success' => true,
            'authenticated' => isAdmin(),
            'adminId' => isAdmin() ? ($_SESSION['adminId'] ?? null) : null
        ]);
        break;

    case 'admin_login':
        $adminId = trim((string)($input['adminId'] ?? ''));
        $password = (string)($input['password'] ?? '');
        $configuredId = getenv('ADMIN_ID');
        if ($configuredId === false || $configuredId === '') {
            $configuredId = 'Jerry';
        }
        $configuredPassword = getenv('ADMIN_PASSWORD');
        if ($configuredPassword === false || $configuredPassword === '') {
            failRequest(503, 'Administrator access is disabled. Configure ADMIN_PASSWORD on the server first.');
        }
        if ($adminId === '' || strlen($adminId) > 80 || !hash_equals($configuredId, $adminId) || !hash_equals($configuredPassword, $password)) {
            failRequest(401, 'Invalid administrator ID or password.');
        }
        session_regenerate_id(true);
        $_SESSION['adminAuthenticated'] = true;
        $_SESSION['adminId'] = $configuredId;
        $cookie = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires' => time() + 34560000,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => 'Strict'
        ]);
        echo json_encode(['success' => true]);
        break;

    case 'admin_logout':
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        echo json_encode(['success' => true]);
        break;

    case 'admin_data':
        requireAdmin();
        if (supabaseConfig() !== null) {
            $rawMessages = supabaseRequest(
                'GET',
                'contact_messages?select=id,name,email,message,is_read,created_at&order=created_at.desc&limit=100'
            );
            $rawSubscribers = supabaseRequest(
                'GET',
                'subscribers?select=id,email,status,created_at&order=created_at.desc&limit=100'
            );
            $messages = array_map(function ($message) {
                return [
                    'id' => (string)($message['id'] ?? ''),
                    'name' => (string)($message['name'] ?? ''),
                    'email' => (string)($message['email'] ?? ''),
                    'message' => (string)($message['message'] ?? ''),
                    'read' => (bool)($message['is_read'] ?? false),
                    'createdAt' => $message['created_at'] ?? null
                ];
            }, $rawMessages);
            $subscribers = array_map(function ($subscriber) {
                return [
                    'id' => (string)($subscriber['id'] ?? ''),
                    'email' => (string)($subscriber['email'] ?? ''),
                    'status' => (string)($subscriber['status'] ?? 'active'),
                    'createdAt' => $subscriber['created_at'] ?? null
                ];
            }, $rawSubscribers);
        } else {
            $rawMessages = array_slice(array_reverse($db['contactMessages'] ?? []), 0, 100);
            $rawSubscribers = array_slice(array_reverse($db['subscribers'] ?? []), 0, 100);
            $messages = array_map(function ($message) {
                return [
                    'id' => (string)($message['id'] ?? ''),
                    'name' => (string)($message['name'] ?? ''),
                    'email' => (string)($message['email'] ?? ''),
                    'message' => (string)($message['message'] ?? ''),
                    'read' => (bool)($message['read'] ?? false),
                    'createdAt' => $message['createdAt'] ?? null
                ];
            }, $rawMessages);
            $subscribers = array_map(function ($subscriber) {
                return [
                    'id' => (string)($subscriber['id'] ?? ''),
                    'email' => (string)($subscriber['email'] ?? ''),
                    'status' => (string)($subscriber['status'] ?? 'active'),
                    'createdAt' => $subscriber['createdAt'] ?? null
                ];
            }, $rawSubscribers);
        }

        $adminContent = $db;
        unset($adminContent['subscribers'], $adminContent['contactMessages']);
        echo json_encode([
            'success' => true,
            'data' => array_merge($adminContent, [
                'messages' => $messages,
                'contactMessages' => $messages,
                'subscribers' => $subscribers
            ])
        ]);
        break;

    case 'admin_set_message_read':
        requireAdmin();
        $messageId = trim((string)($input['messageId'] ?? ''));
        $read = filter_var($input['read'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($messageId === '' || $read === null) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'A message ID and read status are required.']);
            exit;
        }

        if (supabaseConfig() !== null) {
            $updated = supabaseRequest(
                'PATCH',
                'contact_messages?id=' . rawurlencode('eq.' . $messageId),
                ['is_read' => $read]
            );
            if (count($updated) === 0) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Message not found.']);
                exit;
            }
        } else {
            $found = false;
            $db['contactMessages'] = $db['contactMessages'] ?? [];
            foreach ($db['contactMessages'] as &$message) {
                if ((string)($message['id'] ?? '') === $messageId) {
                    $message['read'] = $read;
                    $found = true;
                    break;
                }
            }
            unset($message);
            if (!$found) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Message not found.']);
                exit;
            }
        }

        recordActivity($db, $read ? 'Marked a contact message as read' : 'Marked a contact message as unread');
        persistDB($dbFile, $db);
        echo json_encode(['success' => true, 'read' => $read]);
        break;

    case 'admin_update_section':
        requireAdmin();
        $section = (string)($input['section'] ?? '');
        $content = $input['data'] ?? null;
        if (!is_array($content)) {
            failRequest(400, 'Section data must be an object or list.');
        }

        if ($section === 'profile') {
            $profile = $db['profiles'][0] ?? ['id' => 'jerry', 'myList' => []];
            $name = trim((string)($content['name'] ?? ''));
            $bio = trim((string)($content['bio'] ?? ''));
            $journey = trim((string)($content['journey'] ?? ''));
            $platform = trim((string)($content['platform'] ?? ''));
            $favorites = trim((string)($content['favorites'] ?? ''));
            $avatar = trim((string)($content['avatar'] ?? ''));
            $social = $content['social'] ?? [];
            if ($name === '' || strlen($name) > 80 || strlen($bio) > 2000 || strlen($journey) > 160 || strlen($platform) > 120 || strlen($favorites) > 200 || !validMediaReference($avatar) || !is_array($social)) {
                failRequest(400, 'Profile fields are invalid or exceed the allowed limits.');
            }
            foreach (['instagram', 'youtube', 'discord'] as $network) {
                if (!validExternalUrl($social[$network] ?? '')) {
                    failRequest(400, 'Social links must be valid HTTPS URLs.');
                }
            }
            $profile = array_merge($profile, [
                'name' => $name,
                'bio' => $bio,
                'journey' => $journey,
                'platform' => $platform,
                'favorites' => $favorites,
                'avatar' => $avatar,
                'social' => [
                    'instagram' => trim((string)($social['instagram'] ?? '')),
                    'youtube' => trim((string)($social['youtube'] ?? '')),
                    'discord' => trim((string)($social['discord'] ?? ''))
                ]
            ]);
            $db['profiles'] = [$profile];
        } elseif ($section === 'websiteSettings') {
            $settings = [
                'heroBackground' => trim((string)($content['heroBackground'] ?? '')),
                'youtubeChannel' => trim((string)($content['youtubeChannel'] ?? '')),
                'seoTitle' => trim((string)($content['seoTitle'] ?? '')),
                'seoDescription' => trim((string)($content['seoDescription'] ?? ''))
            ];
            if (!validMediaReference($settings['heroBackground']) || !validExternalUrl($settings['youtubeChannel']) || strlen($settings['seoTitle']) > 100 || strlen($settings['seoDescription']) > 300) {
                failRequest(400, 'Website settings are invalid or exceed the allowed limits.');
            }
            $db['websiteSettings'] = $settings;
        } elseif ($section === 'achievements') {
            $isList = $content === [] || array_keys($content) === range(0, count($content) - 1);
            if (!$isList || count($content) > 30) {
                failRequest(400, 'Provide a list of up to 30 milestones.');
            }
            $achievements = [];
            foreach ($content as $achievement) {
                if (!is_array($achievement)) {
                    failRequest(400, 'A milestone is invalid.');
                }
                $id = trim((string)($achievement['id'] ?? ''));
                $title = trim((string)($achievement['title'] ?? ''));
                $value = trim((string)($achievement['value'] ?? ''));
                $detail = trim((string)($achievement['detail'] ?? ''));
                if ($id === '' || $title === '' || strlen($id) > 80 || strlen($title) > 100 || strlen($value) > 40 || strlen($detail) > 250) {
                    failRequest(400, 'Milestone fields are invalid or exceed the allowed limits.');
                }
                $achievements[] = ['id' => $id, 'title' => $title, 'value' => $value, 'detail' => $detail];
            }
            $db['achievements'] = $achievements;
        } else {
            failRequest(400, 'Unsupported profile section.');
        }

        $activitySummary = [
            'profile' => 'Updated the player profile',
            'websiteSettings' => 'Updated website settings',
            'achievements' => 'Updated achievements and milestones'
        ][$section];
        recordActivity($db, $activitySummary);
        persistDB($dbFile, $db);
        echo json_encode(['success' => true]);
        break;

    case 'admin_item_add':
        requireAdmin();
        $collection = (string)($input['collection'] ?? '');
        $validCollections = ['games', 'gameplayVideos', 'galleryImages'];
        if (!in_array($collection, $validCollections, true)) {
            failRequest(400, 'Unsupported content collection.');
        }
        $db[$collection] = $db[$collection] ?? [];
        if (count($db[$collection]) >= 200) {
            failRequest(409, 'This collection has reached its item limit.');
        }
        $item = adminItemData($collection, $input['item'] ?? null, $db);
        $item['id'] = 'item-' . bin2hex(random_bytes(12));
        if ($collection === 'gameplayVideos' && $item['featured']) {
            foreach ($db[$collection] as &$existingVideo) {
                $existingVideo['featured'] = false;
            }
            unset($existingVideo);
        }
        array_unshift($db[$collection], $item);
        recordActivity($db, 'Added a ' . ($collection === 'games' ? 'game' : ($collection === 'gameplayVideos' ? 'gameplay video' : 'gallery image')));
        persistDB($dbFile, $db);
        echo json_encode(['success' => true, 'item' => $item]);
        break;

    case 'admin_item_update':
        requireAdmin();
        $collection = (string)($input['collection'] ?? '');
        $itemId = trim((string)($input['id'] ?? ''));
        if (!in_array($collection, ['games', 'gameplayVideos', 'galleryImages'], true) || $itemId === '') {
            failRequest(400, 'A valid collection and item ID are required.');
        }
        $db[$collection] = $db[$collection] ?? [];
        $updatedItem = adminItemData($collection, $input['item'] ?? null, $db);
        if ($collection === 'gameplayVideos' && $updatedItem['featured']) {
            foreach ($db[$collection] as &$existingVideo) {
                if ((string)($existingVideo['id'] ?? '') !== $itemId) {
                    $existingVideo['featured'] = false;
                }
            }
            unset($existingVideo);
        }
        $found = false;
        foreach ($db[$collection] as &$storedItem) {
            if ((string)($storedItem['id'] ?? '') === $itemId) {
                $storedItem = array_merge($storedItem, $updatedItem, ['id' => $itemId]);
                $found = true;
                break;
            }
        }
        unset($storedItem);
        if (!$found) {
            failRequest(404, 'Item not found.');
        }
        recordActivity($db, 'Updated a ' . ($collection === 'games' ? 'game' : ($collection === 'gameplayVideos' ? 'gameplay video' : 'gallery image')));
        persistDB($dbFile, $db);
        echo json_encode(['success' => true]);
        break;

    case 'admin_item_delete':
        requireAdmin();
        $collection = (string)($input['collection'] ?? '');
        $itemId = trim((string)($input['id'] ?? ''));
        if (!in_array($collection, ['games', 'gameplayVideos', 'galleryImages'], true) || $itemId === '') {
            failRequest(400, 'A valid collection and item ID are required.');
        }
        $items = $db[$collection] ?? [];
        $remaining = array_values(array_filter($items, function ($item) use ($itemId) {
            return (string)($item['id'] ?? '') !== $itemId;
        }));
        if (count($remaining) === count($items)) {
            failRequest(404, 'Item not found.');
        }
        foreach ($items as $item) {
            if ((string)($item['id'] ?? '') !== $itemId) {
                continue;
            }
            if ($collection === 'gameplayVideos') {
                $videoId = (string)($item['youtubeVideoId'] ?? youtubeVideoIdFromUrl($item['youtubeUrl'] ?? ''));
                if ($videoId !== '') {
                    $db['youtubeSync'] = is_array($db['youtubeSync'] ?? null) ? $db['youtubeSync'] : [];
                    $deletedVideoIds = $db['youtubeSync']['deletedVideoIds'] ?? [];
                    $db['youtubeSync']['deletedVideoIds'] = array_values(array_unique(array_merge(
                        is_array($deletedVideoIds) ? $deletedVideoIds : [],
                        [$videoId]
                    )));
                    $db['youtubeSync']['deletedVideoIds'] = array_slice($db['youtubeSync']['deletedVideoIds'], -500);
                }
            } elseif ($collection === 'games') {
                $gameSpec = youtubeGameSpecForEntry((string)($item['title'] ?? ''), '');
                $deletedGameId = $gameSpec['id'] ?? (string)($item['id'] ?? '');
                $db['youtubeSync'] = is_array($db['youtubeSync'] ?? null) ? $db['youtubeSync'] : [];
                $deletedGameIds = $db['youtubeSync']['deletedGameIds'] ?? [];
                $db['youtubeSync']['deletedGameIds'] = array_values(array_unique(array_merge(
                    is_array($deletedGameIds) ? $deletedGameIds : [],
                    [(string)($item['id'] ?? ''), $deletedGameId]
                )));
                $db['youtubeSync']['deletedGameIds'] = array_slice($db['youtubeSync']['deletedGameIds'], -200);
            }
            break;
        }
        if ($collection === 'games' && is_array($db['gameplayVideos'] ?? null)) {
            foreach ($db['gameplayVideos'] as &$video) {
                if ((string)($video['gameId'] ?? '') === $itemId) {
                    $video['gameId'] = '';
                }
            }
            unset($video);
        }
        $db[$collection] = $remaining;
        recordActivity($db, 'Removed a ' . ($collection === 'games' ? 'game' : ($collection === 'gameplayVideos' ? 'gameplay video' : 'gallery image')));
        persistDB($dbFile, $db);
        echo json_encode(['success' => true]);
        break;

    case 'admin_upload_image':
        requireAdmin();
        $upload = $_FILES['image'] ?? null;
        if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            failRequest(400, 'Choose an image file to upload.');
        }
        if (($upload['size'] ?? 0) > 5 * 1024 * 1024 || !is_uploaded_file($upload['tmp_name'] ?? '')) {
            failRequest(400, 'Images must be smaller than 5 MB.');
        }
        if (!class_exists('finfo')) {
            failRequest(503, 'Image validation is unavailable on this server.');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($upload['tmp_name']);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif'
        ];
        if (!isset($extensions[$mime]) || @getimagesize($upload['tmp_name']) === false) {
            failRequest(400, 'Upload a valid JPEG, PNG, WebP or GIF image.');
        }
        $uploadDirectory = __DIR__ . '/assets/uploads';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
            failRequest(500, 'The upload directory could not be created.');
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($upload['tmp_name'], $uploadDirectory . '/' . $filename)) {
            failRequest(500, 'The image could not be saved.');
        }
        echo json_encode(['success' => true, 'path' => 'assets/uploads/' . $filename]);
        break;

    case 'admin_delete_message':
        requireAdmin();
        $messageId = trim((string)($input['messageId'] ?? ''));
        if ($messageId === '') {
            failRequest(400, 'A message ID is required.');
        }
        if (supabaseConfig() !== null) {
            $deleted = supabaseRequest('DELETE', 'contact_messages?id=' . rawurlencode('eq.' . $messageId));
            if (count($deleted) === 0) {
                failRequest(404, 'Message not found.');
            }
        } else {
            $messages = $db['contactMessages'] ?? [];
            $remaining = array_values(array_filter($messages, function ($message) use ($messageId) {
                return (string)($message['id'] ?? '') !== $messageId;
            }));
            if (count($remaining) === count($messages)) {
                failRequest(404, 'Message not found.');
            }
            $db['contactMessages'] = $remaining;
        }
        recordActivity($db, 'Deleted a contact message');
        persistDB($dbFile, $db);
        echo json_encode(['success' => true]);
        break;

    case 'subscribe':
        $email = strtolower(trim((string)($input['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Enter a valid email address']);
            exit;
        }
        $duplicate = saveSubscriber($email);
        echo json_encode(['success' => true, 'duplicate' => $duplicate]);
        break;

    case 'contact':
        $name = trim((string)($input['name'] ?? ''));
        $email = strtolower(trim((string)($input['email'] ?? '')));
        $message = trim((string)($input['message'] ?? ''));
        if ($name === '' || strlen($name) > 80 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 || $message === '' || strlen($message) > 3000) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Enter a name, valid email and message under the allowed length.']);
            exit;
        }
        insertContactMessage($name, $email, $message);
        echo json_encode(['success' => true]);
        break;

    case 'init':
        $youtubeSyncStatus = syncYoutubeChannelUploads($db);
        $gameLinksChanged = linkGameplayVideosToGames($db);
        $valorantLogoChanged = applyValorantLogo($db);
        $gameStatusesChanged = applyInitialGameStatusUpdates($db);
        $nfsHeatAchievementsChanged = applyNeedForSpeedHeatAchievements($db);
        $watchDogsAchievementsChanged = applyWatchDogsAchievements($db);
        $xMenGalleryImageChanged = applyXMenGalleryImage($db);
        if ($youtubeSyncStatus['changed'] || $gameLinksChanged || $valorantLogoChanged || $gameStatusesChanged || $nfsHeatAchievementsChanged || $watchDogsAchievementsChanged || $xMenGalleryImageChanged) {
            persistDB($dbFile, $db);
        }
        $publicData = $db;
        unset($publicData['subscribers'], $publicData['contactMessages'], $publicData['youtubeSync']);
        echo json_encode([
            'success' => true,
            'data' => $publicData,
            'serverInfo' => [
                'phpVersion' => phpversion(),
                'host' => $_SERVER['HTTP_HOST'] ?? 'localhost',
                'sessionActive' => session_id() !== '',
                'storageBackend' => supabaseConfig() !== null ? 'supabase' : 'local-json',
                'youtubeSyncError' => $youtubeSyncStatus['error']
            ]
        ]);
        break;

    case 'add_game':
        requireAdmin();
        $title = trim($input['title'] ?? '');
        $genre = trim($input['genre'] ?? '');
        $developer = trim($input['developer'] ?? '');
        $image = trim($input['image'] ?? '');
        $description = trim($input['description'] ?? '');

        if ($title === '' || $description === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Title and description are required.']);
            exit;
        }

        $newGame = [
            'id' => 'game-' . bin2hex(random_bytes(8)),
            'title' => htmlspecialchars($title, ENT_QUOTES, 'UTF-8'),
            'genre' => htmlspecialchars($genre, ENT_QUOTES, 'UTF-8'),
            'genres' => [$genre],
            'year' => null,
            'age' => null,
            'image' => $image,
            'poster' => $image,
            'description' => htmlspecialchars($description, ENT_QUOTES, 'UTF-8'),
            'developer' => htmlspecialchars($developer, ENT_QUOTES, 'UTF-8'),
            'publisher' => ''
        ];

        array_unshift($db['games'], $newGame);
        persistDB($dbFile, $db);

        echo json_encode(['success' => true, 'game' => $newGame]);
        break;

    case 'delete_game':
        requireAdmin();
        $gameId = $input['gameId'] ?? '';
        if (count($db['games'] ?? []) <= 1) {
            http_response_code(409);
            echo json_encode(['success' => false, 'error' => 'At least one catalog title must remain.']);
            exit;
        }
        $db['games'] = array_values(array_filter($db['games'], function ($g) use ($gameId) {
            return $g['id'] !== $gameId;
        }));

        $db['profiles'] = $db['profiles'] ?? [];
        foreach ($db['profiles'] as &$profile) {
            $profile['myList'] = array_values(array_diff($profile['myList'] ?? [], [$gameId]));
        }
        unset($profile);

        if ($db['featuredGameId'] === $gameId && count($db['games']) > 0) {
            $db['featuredGameId'] = $db['games'][0]['id'];
        }

        persistDB($dbFile, $db);
        echo json_encode(['success' => true, 'featuredGameId' => $db['featuredGameId']]);
        break;

    case 'set_hero':
        requireAdmin();
        $gameId = $input['gameId'] ?? '';
        $exists = false;
        foreach ($db['games'] as $g) {
            if ($g['id'] === $gameId) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Game not found']);
            exit;
        }
        $db['featuredGameId'] = $gameId;
        persistDB($dbFile, $db);
        echo json_encode(['success' => true, 'featuredGameId' => $gameId]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
        break;
}
