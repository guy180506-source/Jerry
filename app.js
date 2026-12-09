const state = {
  data: window.__INITIAL_DB__ || {},
  galleryFilter: 'All',
  videoFilter: 'All',
  adminData: null,
  adminView: 'overview',
  adminBusy: false
};

let gameCarouselTimer = null;
let gameCarouselPausedUntil = 0;

const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, character => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
})[character]);

async function request(action, payload = {}) {
  const response = await fetch(`api.php?action=${encodeURIComponent(action)}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  let result;
  try {
    result = await response.json();
  } catch {
    throw new Error('The server returned an invalid response.');
  }
  if (!response.ok || !result.success) {
    throw new Error(result.error || `Request failed (${response.status}).`);
  }
  return result;
}

function mediaUrl(value) {
  const url = String(value || '').trim();
  if (/^assets\/[a-zA-Z0-9._/-]+$/.test(url) && !url.includes('..')) return url;
  try {
    const parsed = new URL(url);
    if (parsed.protocol === 'https:' && !parsed.username && !parsed.password) return parsed.href;
  } catch {}
  return '';
}

function linkUrl(value) {
  try {
    const url = new URL(value);
    return ['https:', 'http:'].includes(url.protocol) ? url.href : '';
  } catch {
    return '';
  }
}

function socialMarkup(social = {}, className = 'social-links') {
  const labels = [['instagram', 'Instagram'], ['youtube', 'YouTube'], ['discord', 'Discord']];
  const links = labels.map(([key, label]) => {
    const url = linkUrl(social[key]);
    return url ? `<a href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer">${label} ↗</a>` : '';
  }).filter(Boolean).join('');
  return links ? `<div class="${className}">${links}</div>` : '';
}

function renderProfile() {
  const profile = state.data.profiles?.[0] || {};
  const settings = state.data.websiteSettings || {};
  const seoTitle = settings.seoTitle || 'JERRY — Beyond the Game';
  const seoDescription = settings.seoDescription || "Gaming is not just a passion. It is an experience. Step into Jerry's world.";
  document.title = seoTitle;
  document.querySelector('meta[name="description"]')?.setAttribute('content', seoDescription);
  document.querySelector('meta[property="og:title"]')?.setAttribute('content', seoTitle);
  document.querySelector('meta[property="og:description"]')?.setAttribute('content', seoDescription);
  document.getElementById('hero-name').textContent = profile.name || 'Jerry';
  document.getElementById('header-player-name').textContent = profile.name || 'Jerry';
  document.getElementById('profile-name').innerHTML = 'Welcome <strong>Sir</strong>.';
  document.getElementById('profile-bio').textContent = profile.bio || 'Gaming is a journey, and this is where it gets documented.';
  document.getElementById('profile-journey').textContent = profile.journey || 'One story at a time';
  document.getElementById('profile-platform').textContent = profile.platform || 'Details coming soon';
  document.getElementById('profile-favorites').textContent = profile.favorites || 'Discovering the next world';
  const profileImage = mediaUrl(profile.avatar);
  if (profileImage) {
    document.getElementById('profile-image').src = profileImage;
    document.getElementById('header-profile-image').src = profileImage;
  }
  const heroImage = mediaUrl(settings.heroBackground);
  if (heroImage) {
    document.getElementById('hero-backdrop').style.backgroundImage = `linear-gradient(90deg, rgba(5,5,5,.96) 0%, rgba(5,5,5,.79) 38%, rgba(5,5,5,.15) 74%, rgba(5,5,5,.35) 100%), linear-gradient(0deg, #080808 0%, transparent 42%), url("${heroImage}")`;
    document.getElementById('feature-image').style.backgroundImage = `linear-gradient(90deg, #080808 0%, rgba(8,8,8,.87) 40%, rgba(8,8,8,.3) 100%), linear-gradient(0deg, #080808, transparent 50%), url("${heroImage}")`;
  }
  document.getElementById('profile-socials').innerHTML = socialMarkup(profile.social);
  document.getElementById('contact-socials').innerHTML = socialMarkup(profile.social, 'contact-socials');
  const youtube = linkUrl(settings.youtubeChannel || profile.social?.youtube);
  const youtubeLink = document.getElementById('youtube-channel-cta');
  if (youtube) {
    youtubeLink.href = youtube;
    document.getElementById('video-channel-prompt').hidden = false;
  } else {
    document.getElementById('video-channel-prompt').hidden = true;
  }
}

function renderGames() {
  const games = state.data.games || [];
  const grid = document.getElementById('games-grid');
  const previous = document.getElementById('games-previous');
  const next = document.getElementById('games-next');
  grid.innerHTML = games.length ? games.map((game, index) => {
    const image = mediaUrl(game.image);
    return `<article class="game-card reveal">
      ${image ? `<img src="${escapeHtml(image)}" alt="" loading="lazy">` : '<div class="art-placeholder" aria-hidden="true"></div>'}
      <div class="game-card-content">
        <span class="game-card-kicker">${escapeHtml(game.status || 'Status not set')} <span aria-hidden="true">/</span> ${String(index + 1).padStart(2, '0')}</span>
        <h3>${escapeHtml(game.title)}</h3>
        <p>${escapeHtml((game.genres || []).join(' · ') || game.genre || 'Genre not set')}</p>
        <a class="game-card-action" href="/games/${encodeURIComponent(game.id)}">VIEW DETAILS <span aria-hidden="true">↗</span></a>
      </div>
    </article>`;
  }).join('') : '<p class="empty-state">The collection is ready for its first title.</p>';
  previous.onclick = () => scrollGameCarousel(-1);
  next.onclick = () => scrollGameCarousel(1);
  if (grid.dataset.carouselControls !== 'true') {
    grid.addEventListener('scroll', updateGameCarouselControls, { passive: true });
    grid.addEventListener('pointerdown', pauseGameCarousel, { passive: true });
    grid.addEventListener('wheel', pauseGameCarousel, { passive: true });
    window.addEventListener('resize', updateGameCarouselControls, { passive: true });
    grid.dataset.carouselControls = 'true';
  }
  if (gameCarouselTimer === null) {
    gameCarouselTimer = window.setInterval(advanceGameCarousel, 4500);
  }
  requestAnimationFrame(updateGameCarouselControls);
  observeReveals();
}

function updateGameCarouselControls() {
  const grid = document.getElementById('games-grid');
  const previous = document.getElementById('games-previous');
  const next = document.getElementById('games-next');
  if (!grid || !previous || !next) return;

  const maxScroll = grid.scrollWidth - grid.clientWidth;
  const hasOverflow = maxScroll > 1;
  previous.disabled = grid.scrollLeft <= 1;
  next.disabled = grid.scrollLeft >= maxScroll - 1;
  previous.hidden = !hasOverflow;
  next.hidden = !hasOverflow;
}

function pauseGameCarousel() {
  gameCarouselPausedUntil = Date.now() + 6500;
}

function scrollGameCarousel(direction) {
  const grid = document.getElementById('games-grid');
  if (!grid) return;
  pauseGameCarousel();
  grid.scrollBy({
    left: direction * grid.clientWidth * 0.85,
    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
  });
}

function advanceGameCarousel() {
  const grid = document.getElementById('games-grid');
  const controls = document.querySelector('.game-carousel-controls');
  if (!grid || !controls
    || Date.now() < gameCarouselPausedUntil
    || document.hidden
    || window.matchMedia('(prefers-reduced-motion: reduce)').matches
    || grid.matches(':hover')
    || controls.matches(':hover')
    || grid.contains(document.activeElement)
    || controls.querySelector('button:focus-visible')) return;

  const bounds = grid.getBoundingClientRect();
  if (bounds.bottom <= 0 || bounds.top >= window.innerHeight) return;
  const maxScroll = grid.scrollWidth - grid.clientWidth;
  if (maxScroll <= 1) return;
  if (grid.scrollLeft >= maxScroll - 2) {
    grid.scrollTo({ left: 0, behavior: 'smooth' });
    return;
  }

  const nextCard = [...grid.querySelectorAll('.game-card')]
    .find(card => card.getBoundingClientRect().left > bounds.left + 2);
  if (nextCard) {
    grid.scrollBy({ left: nextCard.getBoundingClientRect().left - bounds.left, behavior: 'smooth' });
  }
}

function renderLastViewedGameBackdrop() {
  let gameId;
  try {
    gameId = localStorage.getItem('jerry:last-viewed-game-id');
  } catch (error) {
    console.error('Could not read the last viewed game from browser storage.', error);
    return;
  }
  const game = (state.data.games || []).find(item => String(item.id) === gameId);
  const image = mediaUrl(game?.image);
  if (!image) return;
  const backdrop = document.getElementById('hero-backdrop');
  backdrop.style.backgroundImage = `linear-gradient(90deg, rgba(5,5,5,.96) 0%, rgba(5,5,5,.79) 38%, rgba(5,5,5,.15) 74%, rgba(5,5,5,.35) 100%), linear-gradient(0deg, #080808 0%, transparent 42%), url("${image}")`;
  backdrop.style.backgroundPosition = 'center, center, center center';
  backdrop.style.backgroundSize = 'cover, cover, cover';
  backdrop.style.backgroundRepeat = 'no-repeat, no-repeat, no-repeat';
}

function youtubeId(value) {
  try {
    const url = new URL(value);
    if (url.hostname === 'youtu.be') return url.pathname.slice(1).match(/^[\w-]{11}$/)?.[0] || '';
    if (url.hostname === 'youtube.com' || url.hostname === 'www.youtube.com' || url.hostname === 'm.youtube.com') {
      if (url.pathname === '/watch') return (url.searchParams.get('v') || '').match(/^[\w-]{11}$/)?.[0] || '';
      const match = url.pathname.match(/^\/(?:embed|shorts)\/([\w-]{11})$/);
      return match ? match[1] : '';
    }
  } catch {}
  return '';
}

function renderVideos() {
  const videos = state.data.gameplayVideos || [];
  const categories = ['All', ...new Set(videos.map(video => video.category || 'Gameplay'))];
  const filters = document.getElementById('video-filters');
  filters.innerHTML = categories.map(category => `<button type="button" class="${state.videoFilter === category ? 'is-active' : ''}" data-video-category="${escapeHtml(category)}">${escapeHtml(category)}</button>`).join('');
  filters.querySelectorAll('button').forEach(button => button.addEventListener('click', () => {
    state.videoFilter = button.dataset.videoCategory;
    renderVideos();
  }));
  const filteredVideos = videos.filter(video => state.videoFilter === 'All' || (video.category || 'Gameplay') === state.videoFilter)
    .slice()
    .sort((first, second) => Number(Boolean(second.featured)) - Number(Boolean(first.featured)));
  const shorts = filteredVideos
    .filter(video => String(video.category || 'Gameplay').trim().toLowerCase() === 'shorts')
    .slice(0, 3);
  const videosOnly = filteredVideos
    .filter(video => String(video.category || 'Gameplay').trim().toLowerCase() !== 'shorts')
    .slice(0, 2);
  const visibleVideos = state.videoFilter === 'All' ? [...shorts, ...videosOnly]
    : state.videoFilter.toLowerCase() === 'shorts' ? shorts
      : videosOnly;
  document.getElementById('video-grid').innerHTML = visibleVideos.length ? visibleVideos.map(video => {
    const id = youtubeId(video.youtubeUrl);
    if (!id) return '';
    const thumbnail = mediaUrl(video.thumbnail) || `https://i.ytimg.com/vi/${id}/hqdefault.jpg`;
    return `<article class="video-card${video.featured ? ' is-featured' : ''} reveal">
      <button class="video-thumb" type="button" data-video-id="${escapeHtml(id)}" aria-label="Play ${escapeHtml(video.title)}">
        <img src="${escapeHtml(thumbnail)}" alt="" loading="lazy"><span class="video-play" aria-hidden="true">▶</span>
      </button>
      <div class="video-card-copy"><span>${video.featured ? 'FEATURED VIDEO / ' : ''}${escapeHtml(video.category || 'Gameplay')}</span><h3>${escapeHtml(video.title)}</h3><p>${escapeHtml(video.description || '')}</p></div>
    </article>`;
  }).filter(Boolean).join('') : '<p class="empty-state">Gameplay highlights will appear here when they are added.</p>';
  document.querySelectorAll('[data-video-id]').forEach(button => button.addEventListener('click', () => {
    const id = button.dataset.videoId;
    openDialog(`<iframe src="https://www.youtube-nocookie.com/embed/${encodeURIComponent(id)}?autoplay=1&rel=0" title="Gameplay video" loading="lazy" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>`);
  }));
  observeReveals();
}

function renderStats() {
  const savedStats = state.data.achievements || [];
  const games = state.data.games || [];
  const videos = state.data.gameplayVideos || [];
  const achievementCount = games.reduce((total, game) => total + (Array.isArray(game.achievements)
    ? game.achievements.filter(item => String(item || '').trim()).length
    : 0), 0);
  const defaults = [
    { id: 'games-played', title: 'Games played', value: String(games.length), detail: 'Total games in the collection.' },
    { id: 'gameplay-videos', title: 'Gameplay videos', value: String(videos.length), detail: 'Videos and Shorts in the gameplay library.' },
    { id: 'achievements', title: 'Achievements', value: achievementCount ? String(achievementCount) : 'Not tracked', detail: achievementCount ? 'Personal achievements recorded on game pages.' : 'No personal achievements have been entered yet.' },
    { id: 'gaming-experience-years', title: 'Gaming experience', value: '3+ Years', detail: 'Across competitive FPS, battle royale, and story-driven worlds.' }
  ];
  const stats = defaults.map(defaultStat => {
    const savedStat = savedStats.find(stat => stat.id === defaultStat.id
      || (defaultStat.id === 'gaming-experience-years' && stat.id === 'experience'));
    return {
      ...defaultStat,
      title: savedStat?.title || defaultStat.title,
      value: defaultStat.id === 'gaming-experience-years'
        ? (savedStat?.value && savedStat.value !== '3+' ? savedStat.value : defaultStat.value)
        : defaultStat.value,
      detail: savedStat?.detail || defaultStat.detail
    };
  });
  document.getElementById('stats-grid').innerHTML = stats.map(stat =>
    `<article class="stat-card reveal"><span class="stat-value">${escapeHtml(stat.value)}</span><span>${escapeHtml(stat.title)}</span><p>${escapeHtml(stat.detail)}</p></article>`
  ).join('');
  observeReveals();
}

function renderGallery() {
  const gallery = state.data.galleryImages || [];
  const categories = ['All', ...new Set(gallery.map(image => image.category || 'Uncategorized'))];
  const filterContainer = document.getElementById('gallery-filters');
  filterContainer.innerHTML = categories.map(category => `<button type="button" class="${state.galleryFilter === category ? 'is-active' : ''}" data-gallery-category="${escapeHtml(category)}">${escapeHtml(category)}</button>`).join('');
  filterContainer.querySelectorAll('button').forEach(button => button.addEventListener('click', () => {
    state.galleryFilter = button.dataset.galleryCategory;
    renderGallery();
  }));
  const visible = gallery.filter(image => state.galleryFilter === 'All' || (image.category || 'Uncategorized') === state.galleryFilter);
  document.getElementById('gallery-grid').innerHTML = visible.length ? visible.map(image => {
    const url = mediaUrl(image.image);
    return url ? `<button class="gallery-item reveal" type="button" data-gallery-image="${escapeHtml(url)}" data-gallery-title="${escapeHtml(image.title)}"><img src="${escapeHtml(url)}" alt="${escapeHtml(image.title)}" loading="lazy"><span>${escapeHtml(image.title)}</span></button>` : '';
  }).join('') : '<p class="empty-state">Images added to the archive will appear here.</p>';
  document.querySelectorAll('[data-gallery-image]').forEach(button => button.addEventListener('click', () => showImageDialog(button.dataset.galleryTitle, '', button.dataset.galleryImage)));
  observeReveals();
}

function observeReveals() {
  const elements = document.querySelectorAll('.reveal:not([data-observed])');
  if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    elements.forEach(element => element.classList.add('is-visible'));
    return;
  }
  const observer = new IntersectionObserver(entries => entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('is-visible');
      observer.unobserve(entry.target);
    }
  }), { threshold: .12 });
  elements.forEach(element => {
    element.dataset.observed = 'true';
    observer.observe(element);
  });
}

function openDialog(content) {
  const dialog = document.getElementById('media-dialog');
  document.getElementById('dialog-content').innerHTML = content;
  dialog.showModal();
}

function showImageDialog(title, description, image) {
  const url = mediaUrl(image);
  const caption = `${escapeHtml(title)}${description ? `<p>${escapeHtml(description)}</p>` : ''}`;
  openDialog(`${url ? `<img src="${escapeHtml(url)}" alt="${escapeHtml(title)}">` : ''}<div class="video-card-copy">${caption}</div>`);
}

function renderPublic() {
  renderProfile();
  renderGames();
  renderLastViewedGameBackdrop();
  renderVideos();
  renderStats();
  renderGallery();
  document.getElementById('current-year').textContent = String(new Date().getFullYear());
}

const adminSections = {
  overview: 'Overview',
  profile: 'Player profile',
  games: 'Games',
  videos: 'Gameplay',
  gallery: 'Gallery',
  achievements: 'Achievements',
  messages: 'Messages',
  settings: 'Website settings'
};

function adminField(label, name, value = '', type = 'text', placeholder = '') {
  return `<div class="admin-field"><label for="field-${name}">${label}</label><input id="field-${name}" name="${name}" type="${type}" value="${escapeHtml(value)}" placeholder="${escapeHtml(placeholder)}" maxlength="${type === 'url' ? 2048 : 3000}"></div>`;
}

function adminTextarea(label, name, value = '', placeholder = '') {
  return `<div class="admin-field"><label for="field-${name}">${label}</label><textarea id="field-${name}" name="${name}" placeholder="${escapeHtml(placeholder)}">${escapeHtml(value)}</textarea></div>`;
}

function adminGameSelect(games) {
  return `<div class="admin-field"><label for="field-gameId">LINK TO GAME</label><select id="field-gameId" name="gameId"><option value="">Not linked to a game</option>${games.map(game => `<option value="${escapeHtml(game.id)}">${escapeHtml(game.title)}</option>`).join('')}</select></div>`;
}

function adminImageUpload(target) {
  return `<div class="admin-field admin-field-full"><label for="image-upload-${target}">UPLOAD IMAGE (JPEG, PNG, WEBP OR GIF — MAX 5 MB)</label><input id="image-upload-${target}" name="imageFile" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-upload-target="${target}"></div>`;
}

function adminForm(id, fields, submit = 'SAVE CHANGES') {
  const contents = Array.isArray(fields) ? fields.join('') : fields;
  return `<form class="admin-form" id="${id}">${contents}<button class="button button-gold" type="submit">${submit} <span aria-hidden="true">↗</span></button><p class="admin-notice" role="status"></p></form>`;
}

function renderAdmin() {
  const container = document.getElementById('admin-content');
  const heading = document.getElementById('admin-heading');
  const view = state.adminView;
  heading.textContent = adminSections[view] || 'Overview';
  document.querySelectorAll('[data-admin-view]').forEach(button => button.classList.toggle('is-active', button.dataset.adminView === view));
  if (!state.adminData) {
    container.innerHTML = '<p class="admin-notice">Loading your studio data…</p>';
    return;
  }
  const data = state.adminData;
  if (view === 'overview') {
    const activityItems = (data.activityLogs || []).slice(0, 6);
    container.innerHTML = `<div class="admin-grid">
      <section class="admin-card"><span class="admin-kpi">${data.games.length}</span><h2>Games</h2><p>Catalog titles currently published.</p></section>
      <section class="admin-card"><span class="admin-kpi">${data.gameplayVideos.length}</span><h2>Gameplay videos</h2><p>Highlights published to the portfolio.</p></section>
      <section class="admin-card"><span class="admin-kpi">${data.galleryImages.length}</span><h2>Gallery images</h2><p>Images in the personal archive.</p></section>
      <section class="admin-card"><span class="admin-kpi">${data.contactMessages.filter(message => !message.read).length}</span><h2>Unread messages</h2><p>Contact inbox. No visitor analytics are configured.</p></section>
    </div><section class="admin-card activity-panel"><h2>Recent activity</h2>${activityItems.length ? `<ul>${activityItems.map(item => `<li><span>${escapeHtml(item.summary)}</span><time>${escapeHtml(item.createdAt)}</time></li>`).join('')}</ul>` : '<p>Studio changes will be recorded here. Visitor analytics are not configured.</p>'}</section>`;
    return;
  }
  if (view === 'profile') {
    const profile = data.profiles[0] || {};
    container.innerHTML = adminForm('profile-form', [
      adminField('Gamer name', 'name', profile.name),
      adminTextarea('Biography', 'bio', profile.bio),
      adminField('Gaming journey', 'journey', profile.journey),
      adminField('Gaming platform', 'platform', profile.platform),
      adminField('Favorite games', 'favorites', profile.favorites),
      adminField('Profile image URL or assets path', 'avatar', profile.avatar),
      adminImageUpload('avatar'),
      adminField('Instagram URL', 'instagram', profile.social?.instagram, 'url'),
      adminField('YouTube URL', 'youtube', profile.social?.youtube, 'url'),
      adminField('Discord invite URL', 'discord', profile.social?.discord, 'url')
    ]);
    return;
  }
  if (view === 'games') {
    container.innerHTML = `${adminForm('game-form', `
      ${adminField('Game title', 'title')}${adminField('Genre(s), comma separated', 'genres')}
      ${adminField('Play status', 'status', 'Status not set')}${adminField('Artwork URL or assets path', 'image')}
      ${adminImageUpload('image')}
      ${adminField('Developer', 'developer')}${adminField('Publisher', 'publisher')}
      ${adminField('EA Account ID (public)', 'eaAccountId')}
      ${adminTextarea('Short description', 'description')}
      ${adminTextarea('Gaming experience notes', 'experience')}
      ${adminTextarea('Personal achievements (one per line)', 'achievements')}
    `, 'ADD GAME')}${renderAdminList(data.games, 'game')}`;
    return;
  }
  if (view === 'videos') {
    container.innerHTML = `${adminForm('video-form', `
      ${adminField('Video title', 'title')}${adminField('YouTube video URL', 'youtubeUrl', '', 'url')}
      ${adminField('Category', 'category', 'Gameplay')}${adminGameSelect(data.games)}
      ${adminField('Thumbnail URL or assets path', 'thumbnail')}
      ${adminImageUpload('thumbnail')}
      ${adminTextarea('Description', 'description')}
      <label class="admin-check"><input name="featured" type="checkbox"> FEATURE THIS VIDEO</label>
    `, 'ADD VIDEO')}${renderAdminList(data.gameplayVideos, 'video')}`;
    return;
  }
  if (view === 'gallery') {
    container.innerHTML = `${adminForm('gallery-form', `
      ${adminField('Image title', 'title')}${adminField('Category', 'category', 'Game worlds')}
      ${adminField('Image URL or assets path', 'image')}
      ${adminImageUpload('image')}
    `, 'ADD IMAGE')}${renderAdminList(data.galleryImages, 'gallery')}`;
    return;
  }
  if (view === 'achievements') {
    const rows = data.achievements.map((item, index) => `<div class="admin-card achievement-edit">
      <input type="hidden" name="id-${index}" value="${escapeHtml(item.id)}">
      ${adminField('Milestone', `title-${index}`, item.title)}
      ${adminField('Value (leave blank until verified)', `value-${index}`, item.value)}
      ${adminField('Additional detail', `detail-${index}`, item.detail)}
      <button class="admin-remove-milestone" type="button" data-remove-achievement="${escapeHtml(item.id)}">REMOVE MILESTONE</button>
    </div>`).join('');
    container.innerHTML = adminForm('achievements-form', `${rows}<button type="button" class="admin-inline-add" id="add-achievement">+ ADD MILESTONE</button>`);
    return;
  }
  if (view === 'settings') {
    const settings = data.websiteSettings || {};
    container.innerHTML = adminForm('settings-form', `
      ${adminField('Hero background image URL or assets path', 'heroBackground', settings.heroBackground)}
      ${adminImageUpload('heroBackground')}
      ${adminField('YouTube channel URL', 'youtubeChannel', settings.youtubeChannel, 'url')}
      ${adminField('SEO title', 'seoTitle', settings.seoTitle)}
      ${adminTextarea('SEO description', 'seoDescription', settings.seoDescription)}
    `);
    return;
  }
  if (view === 'messages') {
    container.innerHTML = data.contactMessages.length ? data.contactMessages.map(message => `<article class="admin-message">
      <div class="admin-row"><strong>${escapeHtml(message.name)} · ${escapeHtml(message.email)}</strong><span>${escapeHtml(message.read ? 'READ' : 'NEW')} · ${escapeHtml(message.createdAt || '')}</span></div>
      <p>${escapeHtml(message.message)}</p>
      <button type="button" data-message-read="${escapeHtml(message.id)}" data-read="${message.read ? 'false' : 'true'}">${message.read ? 'MARK UNREAD' : 'MARK READ'}</button>
      <button class="danger" type="button" data-message-delete="${escapeHtml(message.id)}">DELETE</button>
    </article>`).join('') : '<p class="empty-state">No contact messages yet.</p>';
    bindMessageActions();
  }
}

function renderAdminList(items, type) {
  return `<div class="admin-list">${items.length ? items.map(item => `<div class="admin-row"><div><strong>${escapeHtml(item.title)}</strong><br><span>${escapeHtml(item.category || item.status || item.genre || item.description || '')}</span></div><div class="admin-row-actions"><button type="button" data-edit-type="${type}" data-edit-id="${escapeHtml(item.id)}">EDIT</button><button class="danger" type="button" data-delete-type="${type}" data-delete-id="${escapeHtml(item.id)}">DELETE</button></div></div>`).join('') : '<p class="empty-state">Nothing published yet.</p>'}</div>`;
}

async function loadAdminData() {
  const result = await request('admin_data');
  state.adminData = result.data;
  renderAdmin();
}

function setFormStatus(form, message) {
  const status = form.querySelector('[role="status"]');
  if (status) status.textContent = message;
}

async function uploadAdminImage(form, fields) {
  const input = form.querySelector('input[type="file"][data-upload-target]');
  if (!input || !input.files?.length) {
    delete fields.imageFile;
    return;
  }
  const formData = new FormData();
  formData.append('image', input.files[0]);
  const response = await fetch('api.php?action=admin_upload_image', { method: 'POST', body: formData });
  let result;
  try { result = await response.json(); } catch { throw new Error('The image server returned an invalid response.'); }
  if (!response.ok || !result.success || !result.path) throw new Error(result.error || 'The image upload failed.');
  fields[input.dataset.uploadTarget] = result.path;
  delete fields.imageFile;
}

async function handleAdminSubmit(form) {
  const fields = Object.fromEntries(new FormData(form).entries());
  const button = form.querySelector('button[type="submit"]');
  button.disabled = true;
  setFormStatus(form, 'Saving…');
  try {
    await uploadAdminImage(form, fields);
    if (form.id === 'profile-form') {
      const { name, bio, journey, platform, favorites, avatar, instagram, youtube, discord } = fields;
      await request('admin_update_section', {
        section: 'profile',
        data: { name, bio, journey, platform, favorites, avatar, social: { instagram, youtube, discord } }
      });
    } else if (form.id === 'settings-form') {
      await request('admin_update_section', { section: 'websiteSettings', data: fields });
    } else if (form.id === 'game-form') {
      const item = {
        ...fields,
        genres: fields.genres.split(',').map(value => value.trim()).filter(Boolean),
        achievements: fields.achievements.split(/\r?\n/).map(value => value.trim()).filter(Boolean)
      };
      await request(form.dataset.editId ? 'admin_item_update' : 'admin_item_add', { collection: 'games', id: form.dataset.editId, item });
      delete form.dataset.editId;
      form.reset();
    } else if (form.id === 'video-form') {
      const item = { ...fields, featured: form.elements.featured.checked };
      await request(form.dataset.editId ? 'admin_item_update' : 'admin_item_add', { collection: 'gameplayVideos', id: form.dataset.editId, item });
      delete form.dataset.editId;
      form.reset();
    } else if (form.id === 'gallery-form') {
      await request(form.dataset.editId ? 'admin_item_update' : 'admin_item_add', { collection: 'galleryImages', id: form.dataset.editId, item: fields });
      delete form.dataset.editId;
      form.reset();
    } else if (form.id === 'achievements-form') {
      const achievements = [...form.querySelectorAll('.achievement-edit')].map((row, index) => ({
        id: row.querySelector(`[name="id-${index}"]`).value,
        title: row.querySelector(`[name="title-${index}"]`).value,
        value: row.querySelector(`[name="value-${index}"]`).value,
        detail: row.querySelector(`[name="detail-${index}"]`).value
      }));
      await request('admin_update_section', { section: 'achievements', data: achievements });
    }
    await loadAdminData();
    const newForm = document.querySelector('.admin-form');
    if (newForm) setFormStatus(newForm, 'Saved successfully.');
  } catch (error) {
    setFormStatus(form, error.message);
    button.disabled = false;
  }
}

function bindMessageActions() {
  document.querySelectorAll('[data-message-read]').forEach(button => button.addEventListener('click', async () => {
    try {
      await request('admin_set_message_read', { messageId: button.dataset.messageRead, read: button.dataset.read === 'true' });
      await loadAdminData();
    } catch (error) { alert(error.message); }
  }));
  document.querySelectorAll('[data-message-delete]').forEach(button => button.addEventListener('click', async () => {
    if (!confirm('Delete this message? This cannot be undone.')) return;
    try {
      await request('admin_delete_message', { messageId: button.dataset.messageDelete });
      await loadAdminData();
    } catch (error) { alert(error.message); }
  }));
}

async function initializeAdmin() {
  if (new URLSearchParams(location.search).get('admin') !== '1') return;
  try {
    const status = await request('admin_status');
    if (!status.authenticated) {
      location.replace('/admin/login');
      return;
    }
    document.body.classList.add('admin-mode');
    document.getElementById('admin-identity').textContent = status.adminId || 'Jerry';
    document.getElementById('main').hidden = true;
    document.querySelector('.site-footer').hidden = true;
    document.getElementById('admin-shell').hidden = false;
    await loadAdminData();
  } catch (error) {
    document.body.classList.add('admin-mode');
    document.getElementById('admin-shell').hidden = false;
    document.getElementById('admin-content').innerHTML = `<p class="admin-notice">${escapeHtml(error.message)} <button id="admin-retry" type="button">Retry</button></p>`;
    document.getElementById('admin-retry').addEventListener('click', initializeAdmin);
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  renderPublic();
  const menuToggle = document.getElementById('menu-toggle');
  menuToggle.addEventListener('click', () => {
    const open = menuToggle.getAttribute('aria-expanded') === 'true';
    menuToggle.setAttribute('aria-expanded', String(!open));
    menuToggle.setAttribute('aria-label', open ? 'Open navigation' : 'Close navigation');
    document.getElementById('main-nav').classList.toggle('is-open', !open);
  });
  document.querySelectorAll('#main-nav a').forEach(link => link.addEventListener('click', () => {
    menuToggle.setAttribute('aria-expanded', 'false');
    menuToggle.setAttribute('aria-label', 'Open navigation');
    document.getElementById('main-nav').classList.remove('is-open');
  }));

  document.getElementById('media-dialog').querySelector('.dialog-close').addEventListener('click', () => document.getElementById('media-dialog').close());
  document.getElementById('media-dialog').addEventListener('close', () => { document.getElementById('dialog-content').innerHTML = ''; });
  document.getElementById('media-dialog').addEventListener('click', event => {
    if (event.target === event.currentTarget) event.currentTarget.close();
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') document.getElementById('media-dialog').close();
  });

  document.getElementById('contact-form').addEventListener('submit', async event => {
    event.preventDefault();
    const form = event.currentTarget;
    const status = document.getElementById('contact-status');
    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    status.textContent = 'Sending…';
    try {
      await request('contact', Object.fromEntries(new FormData(form).entries()));
      status.textContent = 'Message received. Thank you for reaching out.';
      form.reset();
    } catch (error) {
      status.textContent = error.message;
    } finally {
      button.disabled = false;
    }
  });

  document.getElementById('admin-nav').addEventListener('click', event => {
    const button = event.target.closest('[data-admin-view]');
    if (!button) return;
    state.adminView = button.dataset.adminView;
    renderAdmin();
  });
  document.getElementById('admin-content').addEventListener('submit', event => {
    if (event.target.matches('.admin-form')) {
      event.preventDefault();
      handleAdminSubmit(event.target);
    }
  });
  document.getElementById('admin-content').addEventListener('click', async event => {
    if (event.target.id === 'add-achievement') {
      const currentForm = document.getElementById('achievements-form');
      const currentValues = currentForm ? Object.fromEntries(new FormData(currentForm).entries()) : {};
      const achievements = state.adminData.achievements;
      achievements.push({ id: `milestone-${Date.now()}`, title: '', value: '', detail: '' });
      renderAdmin();
      const updatedForm = document.getElementById('achievements-form');
      Object.entries(currentValues).forEach(([name, value]) => {
        const field = updatedForm.elements.namedItem(name);
        if (field) field.value = value;
      });
    }
    const removeMilestone = event.target.closest('[data-remove-achievement]');
    if (removeMilestone) {
      state.adminData.achievements = state.adminData.achievements.filter(item => item.id !== removeMilestone.dataset.removeAchievement);
      renderAdmin();
    }
    const button = event.target.closest('[data-delete-type]');
    if (button) {
      if (!confirm('Delete this item? This cannot be undone.')) return;
      try {
        await request('admin_item_delete', { collection: button.dataset.deleteType, id: button.dataset.deleteId });
        await loadAdminData();
      } catch (error) { alert(error.message); }
    }
    const editButton = event.target.closest('[data-edit-type]');
    if (editButton) {
      const collection = { game: 'games', video: 'gameplayVideos', gallery: 'galleryImages' }[editButton.dataset.editType];
      const item = state.adminData[collection]?.find(entry => entry.id === editButton.dataset.editId);
      const form = document.getElementById({ game: 'game-form', video: 'video-form', gallery: 'gallery-form' }[editButton.dataset.editType]);
      if (!item || !form) return;
      form.dataset.editId = item.id;
      Object.entries(item).forEach(([name, value]) => {
        const fieldName = name === 'genres' ? 'genres' : name;
        const field = form.elements.namedItem(fieldName);
        if (!field) return;
        if (name === 'genres') field.value = Array.isArray(value) ? value.join(', ') : value;
        else if (name === 'achievements') field.value = Array.isArray(value) ? value.join('\n') : value;
        else if (name === 'featured') field.checked = Boolean(value);
        else if (typeof value !== 'object') field.value = value;
      });
      const submit = form.querySelector('button[type="submit"]');
      submit.innerHTML = 'SAVE EDIT <span aria-hidden="true">↗</span>';
      form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });
  document.getElementById('admin-logout').addEventListener('click', async () => {
    try {
      await request('admin_logout');
      location.replace('/');
    } catch (error) { alert(error.message); }
  });

  try {
    const result = await request('init');
    if (!result.data || !Array.isArray(result.data.games)) throw new Error('The portfolio data is incomplete.');
    state.data = result.data;
    renderPublic();
  } catch (error) {
    const notice = document.createElement('p');
    notice.className = 'backend-notice';
    notice.setAttribute('role', 'alert');
    notice.textContent = `Portfolio data could not be refreshed from the server. ${error.message}`;
    document.body.appendChild(notice);
  }
  await initializeAdmin();
  observeReveals();
});
