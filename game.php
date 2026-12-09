<?php
$gameId = $_GET['id'] ?? '';
if (!is_string($gameId) || !preg_match('/^[A-Za-z0-9][A-Za-z0-9-]{0,119}$/', $gameId)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$seed = json_decode(file_get_contents(__DIR__ . '/data/db.json'), true);
$game = null;
foreach (($seed['games'] ?? []) as $candidate) {
    if (is_array($candidate) && (string)($candidate['id'] ?? '') === $gameId) {
        $game = $candidate;
        break;
    }
}

function gamePageEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function gamePageMediaUrl($value) {
    $value = trim((string)$value);
    if (preg_match('#^assets/[A-Za-z0-9._/-]+$#', $value) && strpos($value, '..') === false) {
        return '/' . $value;
    }
    if (filter_var($value, FILTER_VALIDATE_URL) !== false && strpos($value, 'https://') === 0) {
        return $value;
    }
    return '';
}

$title = trim((string)($game['title'] ?? 'Loading game details'));
$description = trim((string)($game['description'] ?? 'Explore this title in Jerry’s gaming collection.'));
$image = gamePageMediaUrl($game['image'] ?? '');
$genres = $game['genres'] ?? [];
if (!is_array($genres)) {
    $genres = [];
}
if (!$genres && !empty($game['genre'])) {
    $genres = [$game['genre']];
}
$genreText = implode(' · ', array_filter(array_map('strval', $genres)));
$initialFields = [
    'genre' => $genreText,
    'status' => trim((string)($game['status'] ?? '')),
    'developer' => trim((string)($game['developer'] ?? '')),
    'publisher' => trim((string)($game['publisher'] ?? '')),
    'year' => trim((string)($game['year'] ?? '')),
    'age' => trim((string)($game['age'] ?? '')),
    'eaAccountId' => trim((string)($game['eaAccountId'] ?? ''))
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#080808">
  <meta name="description" content="<?= gamePageEscape($description) ?>">
  <meta property="og:title" content="<?= gamePageEscape($title) ?> — JERRY">
  <meta property="og:description" content="<?= gamePageEscape($description) ?>">
  <meta property="og:image" content="<?= gamePageEscape($image) ?>">
  <title><?= gamePageEscape($title) ?> — JERRY</title>
  <link rel="canonical" href="/games/<?= gamePageEscape($gameId) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/styles.css?v=21">
</head>
<body class="game-detail-page">
  <a class="skip-link" href="#main">Skip to content</a>
  <header class="site-header">
    <a class="brand header-brand" href="/" aria-label="Welcome Jerry home"><span>Welcome</span><b>Jerry</b></a>
    <nav class="game-page-nav" aria-label="Game page navigation">
      <a href="/#games">BACK TO COLLECTION <span aria-hidden="true">↗</span></a>
      <a class="admin-link" href="/admin/login">ADMIN</a>
    </nav>
  </header>
  <main id="main">
    <div id="game-detail" data-game-id="<?= gamePageEscape($gameId) ?>">
      <section class="game-detail-hero" aria-labelledby="game-title">
        <div class="game-detail-backdrop" id="game-detail-backdrop" aria-hidden="true">
          <?php if ($image): ?><img id="game-detail-backdrop-image" src="<?= gamePageEscape($image) ?>" alt=""><?php endif; ?>
        </div>
        <div class="game-detail-hero-inner">
          <div class="game-detail-copy">
            <p class="eyebrow"><span class="eyebrow-line"></span> THE COLLECTION <span class="eyebrow-slash">/</span> GAME FILE</p>
            <h1 id="game-title"><?= gamePageEscape($title) ?></h1>
            <p class="game-detail-genres" id="game-genres"><?= gamePageEscape($genreText) ?></p>
            <p class="game-detail-description" id="game-description"><?= gamePageEscape($description) ?></p>
            <div class="game-detail-status">
              <span>PLAY STATUS</span>
              <strong id="game-status"><?= gamePageEscape($initialFields['status'] ?: 'Status not set') ?></strong>
            </div>
          </div>
          <figure class="game-detail-art" id="game-detail-art">
            <?php if ($image): ?>
              <img id="game-art-image" src="<?= gamePageEscape($image) ?>" alt="<?= gamePageEscape($title) ?> artwork">
            <?php else: ?>
              <div class="art-placeholder" id="game-art-placeholder" aria-hidden="true"></div>
            <?php endif; ?>
            <figcaption>JERRY <span>/</span> GAME ARCHIVE</figcaption>
          </figure>
        </div>
      </section>
      <section class="game-facts-section" aria-labelledby="game-facts-title">
        <div class="game-facts-heading">
          <p class="eyebrow"><span class="eyebrow-line"></span> GAME FILE / DETAILS</p>
          <h2 id="game-facts-title">The details.</h2>
        </div>
        <dl class="game-facts">
          <div class="game-fact" data-game-field="genre"<?= $initialFields['genre'] === '' ? ' hidden' : '' ?>><dt>Genre</dt><dd id="fact-genre"><?= gamePageEscape($initialFields['genre']) ?></dd></div>
          <div class="game-fact" data-game-field="status"><dt>Play status</dt><dd id="fact-status"><?= gamePageEscape($initialFields['status'] ?: 'Status not set') ?></dd></div>
          <div class="game-fact" data-game-field="developer"<?= $initialFields['developer'] === '' ? ' hidden' : '' ?>><dt>Developer</dt><dd id="fact-developer"><?= gamePageEscape($initialFields['developer']) ?></dd></div>
          <div class="game-fact" data-game-field="publisher"<?= $initialFields['publisher'] === '' ? ' hidden' : '' ?>><dt>Publisher</dt><dd id="fact-publisher"><?= gamePageEscape($initialFields['publisher']) ?></dd></div>
          <div class="game-fact" data-game-field="year"<?= $initialFields['year'] === '' ? ' hidden' : '' ?>><dt>Release year</dt><dd id="fact-year"><?= gamePageEscape($initialFields['year']) ?></dd></div>
          <div class="game-fact" data-game-field="age"<?= $initialFields['age'] === '' ? ' hidden' : '' ?>><dt>Age rating</dt><dd id="fact-age"><?= gamePageEscape($initialFields['age']) ?></dd></div>
          <div class="game-fact" data-game-field="eaAccountId"<?= $initialFields['eaAccountId'] === '' ? ' hidden' : '' ?>><dt>EA Account ID</dt><dd id="fact-eaAccountId"><?= gamePageEscape($initialFields['eaAccountId']) ?></dd></div>
        </dl>
        <section class="game-personal-details" aria-label="Personal game details">
          <article class="game-personal-card">
            <h2>Gaming experience</h2>
            <p id="game-experience">Personal gaming notes have not been added yet.</p>
          </article>
          <article class="game-personal-card">
            <h2>Achievements</h2>
            <ul id="game-achievements"><li>No personal achievements have been added yet.</li></ul>
          </article>
        </section>
        <section class="game-videos-section" aria-labelledby="game-videos-title">
          <div class="game-facts-heading">
            <p class="eyebrow"><span class="eyebrow-line"></span> GAME FILE / GAMEPLAY</p>
            <h2 id="game-videos-title">Videos for this game.</h2>
          </div>
          <div class="game-detail-video-grid" id="game-detail-videos" aria-live="polite"></div>
          <p class="video-channel-cta" id="game-video-channel-prompt" hidden>Want to watch more videos? <a class="text-link" id="game-youtube-channel-cta" href="#" target="_blank" rel="noopener noreferrer">Visit my YouTube channel <span aria-hidden="true">↗</span></a></p>
        </section>
        <p class="game-detail-error" id="game-detail-error" role="status" hidden></p>
        <a class="game-detail-back-link" href="/#games">← BACK TO THE COLLECTION</a>
      </section>
    </div>
  </main>
  <footer class="site-footer"><a class="brand" href="/">JERRY<i>.</i></a><span>BEYOND THE GAME <i>—</i> © <span id="current-year"></span></span><a href="/admin/login">PRIVATE STUDIO <span aria-hidden="true">↗</span></a></footer>
  <script src="/game-details.js?v=3" defer></script>
</body>
</html>
