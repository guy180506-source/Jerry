<?php
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? '1' : '0');
if (PHP_VERSION_ID >= 70300) {
    ini_set('session.cookie_samesite', 'Strict');
}
session_start();

$dbFile = __DIR__ . '/data/db.json';
$dbData = [];
if (is_file($dbFile)) {
    $decoded = json_decode(file_get_contents($dbFile), true);
    $dbData = is_array($decoded) ? $decoded : [];
}
unset($dbData['subscribers'], $dbData['contactMessages']);
$profile = $dbData['profiles'][0] ?? ['name' => 'Jerry', 'avatar' => ''];
$settings = $dbData['websiteSettings'] ?? [];
$jsonData = json_encode(
    $dbData,
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#080808">
  <meta name="description" content="<?= htmlspecialchars($settings['seoDescription'] ?? 'Gaming is not just a passion. It is an experience. Step into Jerry’s world.', ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:title" content="<?= htmlspecialchars($settings['seoTitle'] ?? 'JERRY — Beyond the Game', ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:description" content="<?= htmlspecialchars($settings['seoDescription'] ?? 'A personal gaming portfolio by Jerry.', ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:type" content="website">
  <title><?= htmlspecialchars($settings['seoTitle'] ?? 'JERRY — Beyond the Game', ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css?v=22">
  <script>window.__INITIAL_DB__ = <?= $jsonData ?: '{}' ?>;</script>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>
  <header class="site-header" id="top">
    <a class="brand header-brand" href="#top" aria-label="Welcome Jerry home"><span>Welcome</span><b>Jerry</b></a>
    <button class="menu-toggle" id="menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false">
      <span></span><span></span>
    </button>
    <nav class="main-nav" id="main-nav" aria-label="Main navigation">
      <a href="#about">About</a><a href="#games">Games</a><a href="#gameplay-library">Gameplay</a>
      <a href="#achievements">Achievements</a><a href="#gallery">Gallery</a><a href="#contact">Contact</a>
    </nav>
    <div class="header-actions">
      <a class="player-profile-link" href="#about">
        <img id="header-profile-image" src="assets/last-of-us-part-i-4k.jpg" alt="" width="30" height="30">
        <span id="header-player-name"><?= htmlspecialchars($profile['name'] ?? 'Jerry', ENT_QUOTES, 'UTF-8') ?></span>
      </a>
      <a class="admin-link" href="/admin/login">ADMIN <span aria-hidden="true">↗</span></a>
    </div>
  </header>

  <main id="main">
    <section class="hero" aria-labelledby="hero-title">
      <div class="hero-backdrop" id="hero-backdrop" aria-hidden="true"></div>
      <div class="hero-grain" aria-hidden="true"></div>
      <div class="hero-inner">
        <p class="eyebrow"><span class="eyebrow-line"></span> PLAYER PROFILE <span class="eyebrow-slash">/</span> <span id="hero-name"><?= htmlspecialchars($profile['name'] ?? 'Jerry', ENT_QUOTES, 'UTF-8') ?></span></p>
        <h1 id="hero-title">BEYOND<br>THE <span>GAME.</span></h1>
        <p class="hero-welcome">WELCOME TO MY WORLD.</p>
        <p class="hero-description">Gaming is not just a passion.<br>It's an experience.</p>
        <div class="hero-actions">
          <a class="button button-gold" href="#about">EXPLORE MY WORLD <span aria-hidden="true">↘</span></a>
          <a class="button button-quiet" href="#gameplay-library"><span class="play-icon" aria-hidden="true">▶</span> WATCH GAMEPLAY</a>
        </div>
      </div>
      <div class="hero-index"><span>01</span><i></i><span>THE PLAYER</span></div>
      <a class="scroll-cue" href="#about"><span>SCROLL TO EXPLORE</span><i aria-hidden="true"></i></a>
      <div class="hero-caption">JERRY <span>—</span> PERSONAL GAMING PORTFOLIO</div>
    </section>

    <section class="section about-section" id="about">
      <div class="section-heading">
        <p class="eyebrow"><span class="eyebrow-line"></span> 01 / THE PLAYER</p>
        <h2>More than<br><em>a player.</em></h2>
      </div>
      <div class="about-content">
        <div class="profile-frame"><img id="profile-image" src="assets/last-of-us-part-i-4k.jpg" alt="Jerry's gaming profile" loading="lazy"><span class="frame-index">J / 01</span></div>
        <div class="about-copy">
          <p class="about-name" id="profile-name">Welcome <strong>Sir</strong>.</p>
          <p id="profile-bio">A player drawn to worlds with a story to tell. This is a living archive of the games, moments and journeys that stay with me.</p>
          <div class="profile-meta">
            <div><span>ON THE JOURNEY</span><strong id="profile-journey">One story at a time</strong></div>
            <div><span>PLATFORM</span><strong id="profile-platform">Details coming soon</strong></div>
            <div><span>FAVORITES</span><strong id="profile-favorites">Discovering the next world</strong></div>
          </div>
          <div class="social-links" id="profile-socials" aria-label="Social profiles"></div>
        </div>
      </div>
    </section>

    <section class="section games-section" id="games">
      <div class="section-heading section-heading-row">
        <div><p class="eyebrow"><span class="eyebrow-line"></span> 02 / THE COLLECTION</p><h2>Worlds worth<br><em>getting lost in.</em></h2></div>
        <div class="game-collection-tools">
          <p class="section-note">A selection of games that have made their way into the collection.</p>
          <div class="game-carousel-controls" aria-label="Game collection controls">
            <button type="button" id="games-previous" aria-label="Show previous games" disabled>←</button>
            <button type="button" id="games-next" aria-label="Show next games" disabled>→</button>
          </div>
        </div>
      </div>
      <div class="game-grid" id="games-grid" role="region" aria-label="Games in the collection" aria-live="polite"></div>
    </section>

    <section class="feature-band reveal" id="gameplay">
      <div class="feature-image" id="feature-image" aria-hidden="true"><span class="feature-image-label">J / GAMEPLAY ARCHIVE</span></div>
      <div class="feature-copy">
        <p class="eyebrow"><span class="eyebrow-line"></span> 03 / FIELD FOOTAGE</p>
        <h2>Every moment<br>has its <em>story.</em></h2>
        <p>Highlights, close calls and the plays that are worth watching again.</p>
        <a class="text-link" href="#gameplay-library">EXPLORE GAMEPLAY <span aria-hidden="true">↘</span></a>
      </div>
      <div class="feature-mark" aria-hidden="true">J</div>
    </section>

    <section class="section gameplay-section" id="gameplay-library">
      <div class="section-heading section-heading-row">
        <div><p class="eyebrow"><span class="eyebrow-line"></span> 04 / THE HIGHLIGHTS</p><h2>Play it back.</h2><p class="gameplay-intro">The close calls, clutch plays and moments worth another look.</p></div>
      </div>
      <div class="gallery-filters video-filters" id="video-filters" aria-label="Filter gameplay videos"></div>
      <div class="video-grid" id="video-grid"></div>
      <p class="video-channel-cta" id="video-channel-prompt" hidden>Want to watch more videos? <a class="text-link" id="youtube-channel-cta" href="#" target="_blank" rel="noopener noreferrer">Visit my YouTube channel <span aria-hidden="true">↗</span></a></p>
    </section>

    <section class="stats-section" id="achievements">
      <div class="stats-inner">
        <div class="stats-heading"><p class="eyebrow"><span class="eyebrow-line"></span> 05 / MILESTONES</p><h2>Still writing<br><em>the story.</em></h2><p>Stats and milestones will appear here as they are added.</p></div>
        <div class="stats-grid" id="stats-grid"></div>
      </div>
    </section>

    <section class="section gallery-section" id="gallery">
      <div class="section-heading section-heading-row">
        <div><p class="eyebrow"><span class="eyebrow-line"></span> 06 / THE ARCHIVE</p><h2>Scenes that stay.</h2></div>
        <div class="gallery-filters" id="gallery-filters" aria-label="Filter gallery"></div>
      </div>
      <div class="gallery-grid" id="gallery-grid"></div>
    </section>

    <section class="contact-section" id="contact">
      <div class="contact-intro">
        <p class="eyebrow"><span class="eyebrow-line"></span> 07 / MAKE CONTACT</p>
        <h2>Let’s talk<br><em>games.</em></h2>
        <p>For collaborations, conversations, or a good game recommendation.</p>
        <div id="contact-socials" class="contact-socials"></div>
      </div>
      <form class="contact-form" id="contact-form">
        <label for="contact-name">YOUR NAME</label><input id="contact-name" name="name" maxlength="80" required autocomplete="name" placeholder="How should I address you?">
        <label for="contact-email">EMAIL ADDRESS</label><input id="contact-email" name="email" type="email" maxlength="254" required autocomplete="email" placeholder="you@example.com">
        <label for="contact-message">YOUR MESSAGE</label><textarea id="contact-message" name="message" rows="4" maxlength="3000" required placeholder="Tell me what's on your mind..."></textarea>
        <button class="button button-gold" type="submit">SEND MESSAGE <span aria-hidden="true">↗</span></button>
        <p class="form-status" id="contact-status" role="status" aria-live="polite"></p>
      </form>
    </section>
  </main>

  <div class="admin-shell" id="admin-shell" hidden>
    <aside class="admin-sidebar">
      <a class="brand header-brand" href="/" aria-label="Welcome Jerry home"><span>Welcome</span><b>Jerry</b></a>
      <p class="admin-label">PRIVATE STUDIO</p>
      <nav id="admin-nav" aria-label="Studio navigation">
        <button class="is-active" data-admin-view="overview" type="button">Overview</button>
        <button data-admin-view="profile" type="button">Player profile</button>
        <button data-admin-view="games" type="button">Games</button>
        <button data-admin-view="videos" type="button">Gameplay</button>
        <button data-admin-view="gallery" type="button">Gallery</button>
        <button data-admin-view="achievements" type="button">Achievements</button>
        <button data-admin-view="messages" type="button">Messages</button>
        <button data-admin-view="settings" type="button">Website settings</button>
      </nav>
      <div class="admin-sidebar-bottom">
        <a href="/">← View website</a>
        <button type="button" id="admin-logout">Sign out</button>
      </div>
    </aside>
    <section class="admin-main">
      <header class="admin-topbar">
        <div><p class="eyebrow">JERRY / STUDIO</p><h1 id="admin-heading">Overview</h1></div>
        <span class="admin-session">SIGNED IN AS <strong id="admin-identity">Jerry</strong></span>
      </header>
      <div class="admin-content" id="admin-content" aria-live="polite"></div>
    </section>
  </div>

  <footer class="site-footer"><a class="brand" href="#top">JERRY<i>.</i></a><span>BEYOND THE GAME <i>—</i> © <span id="current-year"></span></span><a href="/admin/login">PRIVATE STUDIO <span aria-hidden="true">↗</span></a></footer>
  <dialog class="media-dialog" id="media-dialog" aria-label="Media preview"><button class="dialog-close" type="button" aria-label="Close preview">×</button><div id="dialog-content"></div></dialog>
  <script src="app.js?v=6" defer></script>
</body>
</html>
