<?php
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? '1' : '0');
if (PHP_VERSION_ID >= 70300) {
    ini_set('session.cookie_samesite', 'Strict');
}
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
$authenticated = isset($_SESSION['adminAuthenticated']) && $_SESSION['adminAuthenticated'] === true;
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
if ($authenticated && in_array($requestPath, ['/admin', '/admin/'], true)) {
    header('Location: /?admin=1');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#080808">
  <title>JERRY — Private Studio</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/styles.css?v=15">
</head>
<body class="login-page">
  <header class="login-header">
    <a class="brand header-brand" href="/" aria-label="Welcome Jerry home"><span>Welcome</span><b>Jerry</b></a>
    <a class="login-back" href="/">RETURN TO PORTFOLIO <span aria-hidden="true">↗</span></a>
  </header>
  <main class="login-main">
    <section class="login-copy">
      <p class="eyebrow"><span class="eyebrow-line"></span> JERRY / PRIVATE STUDIO</p>
      <h1>Make room<br>for the <em>next story.</em></h1>
      <p>Update the collection, share a highlight, and keep your player profile your own.</p>
    </section>
    <section class="login-card" aria-labelledby="login-title">
      <p class="login-status"><span aria-hidden="true"></span><?= $authenticated ? 'SESSION ACTIVE' : 'SECURE ENTRY' ?></p>
      <?php if (!$authenticated): ?>
        <h2 id="login-title">Sign in to your studio.</h2>
        <p>Administrator access only.</p>
        <form id="admin-login-form">
          <label for="admin-id">ADMIN ID</label>
          <input id="admin-id" name="adminId" type="text" required maxlength="80" autocomplete="username" value="Jerry">
          <label for="admin-password">ADMINISTRATOR PASSWORD</label>
          <input id="admin-password" type="password" required autocomplete="current-password">
          <button class="button button-gold" type="submit">CONTINUE <span aria-hidden="true">↗</span></button>
          <p id="admin-login-error" class="login-error" role="alert"></p>
        </form>
      <?php else: ?>
        <h2 id="login-title">Welcome back.</h2>
        <p>Your private studio session is active.</p>
        <div class="login-actions">
          <a class="button button-gold login-dashboard" href="/?admin=1">OPEN STUDIO <span aria-hidden="true">↗</span></a>
          <button id="admin-logout" class="login-logout" type="button">SIGN OUT <span aria-hidden="true">↗</span></button>
        </div>
        <p id="admin-session-error" class="login-error" role="alert"></p>
      <?php endif; ?>
    </section>
  </main>
  <footer class="login-footer"><span>JERRY <i>/</i> BEYOND THE GAME</span><span>PRIVATE STUDIO ACCESS</span></footer>
  <script>
    const loginForm = document.getElementById('admin-login-form');
    if (loginForm) loginForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      const adminId = document.getElementById('admin-id').value.trim();
      const password = document.getElementById('admin-password').value;
      const error = document.getElementById('admin-login-error');
      const submit = loginForm.querySelector('button[type="submit"]');
      error.textContent = '';
      submit.disabled = true;
      try {
        const response = await fetch('/api.php?action=admin_login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ adminId, password })
        });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.error || 'Login failed.');
        window.location.href = '/?admin=1';
      } catch (requestError) {
        error.textContent = requestError.message || 'Could not reach the admin service.';
        submit.disabled = false;
      }
    });

    const logoutButton = document.getElementById('admin-logout');
    if (logoutButton) logoutButton.addEventListener('click', async () => {
      const error = document.getElementById('admin-session-error');
      try {
        const response = await fetch('/api.php?action=admin_logout', { method: 'POST' });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.error || 'Logout failed.');
        window.location.href = '/';
      } catch (requestError) {
        error.textContent = requestError.message || 'Could not reach the admin service.';
      }
    });
  </script>
</body>
</html>
