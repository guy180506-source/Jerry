const detailRoot = document.getElementById('game-detail');
const detailError = document.getElementById('game-detail-error');

function detailEscapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, character => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  })[character]);
}

function detailMediaUrl(value) {
  const media = String(value || '').trim();
  if (/^assets\/[a-zA-Z0-9._/-]+$/.test(media) && !media.includes('..')) return `/${media}`;
  try {
    const parsed = new URL(media);
    if (parsed.protocol === 'https:' && !parsed.username && !parsed.password) return parsed.href;
  } catch {}
  return '';
}

function detailYoutubeId(value) {
  try {
    const url = new URL(value);
    if (url.hostname === 'youtu.be') return url.pathname.slice(1).match(/^[\w-]{11}$/)?.[0] || '';
    if (!['youtube.com', 'www.youtube.com', 'm.youtube.com'].includes(url.hostname)) return '';
    if (url.pathname === '/watch') return (url.searchParams.get('v') || '').match(/^[\w-]{11}$/)?.[0] || '';
    return url.pathname.match(/^\/(?:embed|shorts)\/([\w-]{11})$/)?.[1] || '';
  } catch {
    return '';
  }
}

function detailYoutubeChannelUrl(value) {
  try {
    const url = new URL(value);
    if (url.protocol === 'https:'
      && ['youtube.com', 'www.youtube.com', 'm.youtube.com'].includes(url.hostname)
      && url.pathname !== '/') return url.href;
  } catch {}
  return '';
}

function renderGameDetails(game, videos) {
  const title = String(game.title || 'Untitled game');
  const description = String(game.description || '');
  const genres = Array.isArray(game.genres) && game.genres.length
    ? game.genres.join(' · ')
    : String(game.genre || '');
  const status = String(game.status || 'Status not set');

  document.getElementById('game-title').textContent = title;
  document.getElementById('game-genres').textContent = genres;
  document.getElementById('game-description').textContent = description;
  document.getElementById('game-status').textContent = status;
  document.title = `${title} — JERRY`;
  document.querySelector('meta[name="description"]').setAttribute('content', description || `${title} in Jerry's gaming collection.`);
  document.querySelector('meta[property="og:title"]').setAttribute('content', `${title} — JERRY`);
  document.querySelector('meta[property="og:description"]').setAttribute('content', description || `${title} in Jerry's gaming collection.`);

  const fields = {
    genre: genres,
    status,
    developer: String(game.developer || ''),
    publisher: String(game.publisher || ''),
    year: String(game.year || ''),
    age: String(game.age || ''),
    eaAccountId: String(game.eaAccountId || '')
  };
  Object.entries(fields).forEach(([name, value]) => {
    const row = document.querySelector(`[data-game-field="${name}"]`);
    row.hidden = !value && name !== 'status';
    document.getElementById(`fact-${name}`).textContent = value || (name === 'status' ? 'Status not set' : '');
  });
  document.getElementById('game-experience').textContent = String(game.experience || '').trim()
    || 'Personal gaming notes have not been added yet.';
  const achievementList = document.getElementById('game-achievements');
  const achievements = Array.isArray(game.achievements)
    ? game.achievements.map(item => String(item || '').trim()).filter(Boolean)
    : [];
  achievementList.replaceChildren();
  (achievements.length ? achievements : ['No personal achievements have been added yet.']).forEach(achievement => {
    const item = document.createElement('li');
    item.textContent = achievement;
    achievementList.appendChild(item);
  });

  const relatedVideos = videos.filter(video => String(video.gameId || '') === String(game.id));
  const featuredFirst = (first, second) => Number(Boolean(second.featured)) - Number(Boolean(first.featured));
  const visibleVideos = [
    ...relatedVideos
      .filter(video => String(video.category || 'Gameplay').trim().toLowerCase() === 'shorts')
      .sort(featuredFirst)
      .slice(0, 3),
    ...relatedVideos
      .filter(video => String(video.category || 'Gameplay').trim().toLowerCase() !== 'shorts')
      .sort(featuredFirst)
      .slice(0, 2)
  ];
  const videoContainer = document.getElementById('game-detail-videos');
  videoContainer.innerHTML = visibleVideos.map(video => {
    const id = detailYoutubeId(video.youtubeUrl);
    if (!id) return '';
    const thumbnail = detailMediaUrl(video.thumbnail) || `https://i.ytimg.com/vi/${id}/hqdefault.jpg`;
    return `<a class="game-detail-video" href="https://www.youtube.com/watch?v=${encodeURIComponent(id)}" target="_blank" rel="noopener noreferrer">
      <img src="${detailEscapeHtml(thumbnail)}" alt="" loading="lazy">
      <span class="game-detail-video-copy"><span>${detailEscapeHtml(video.category || 'Gameplay')}</span>
      <strong>${detailEscapeHtml(video.title || 'Gameplay video')}</strong>
      ${video.description ? `<small>${detailEscapeHtml(video.description)}</small>` : ''}
      <em>WATCH ON YOUTUBE ↗</em></span>
    </a>`;
  }).filter(Boolean).join('');
  if (!visibleVideos.length || !videoContainer.children.length) {
    videoContainer.innerHTML = '<p class="empty-state">No gameplay videos are linked to this game yet.</p>';
  }

  const figure = document.getElementById('game-detail-art');
  const backdrop = document.getElementById('game-detail-backdrop');
  const imageUrl = detailMediaUrl(game.image);
  let image = document.getElementById('game-art-image');
  let backdropImage = document.getElementById('game-detail-backdrop-image');
  const placeholder = document.getElementById('game-art-placeholder');
  if (imageUrl) {
    if (!image) {
      image = document.createElement('img');
      image.id = 'game-art-image';
      figure.insertBefore(image, figure.querySelector('figcaption'));
    }
    if (placeholder) placeholder.remove();
    image.src = imageUrl;
    image.alt = `${title} artwork`;
    if (!backdropImage) {
      backdropImage = document.createElement('img');
      backdropImage.id = 'game-detail-backdrop-image';
      backdropImage.alt = '';
      backdrop.appendChild(backdropImage);
    }
    backdropImage.src = imageUrl;
    document.querySelector('meta[property="og:image"]').setAttribute('content', imageUrl);
  } else {
    if (image) image.remove();
    if (backdropImage) backdropImage.remove();
    if (!document.getElementById('game-art-placeholder')) {
      const artPlaceholder = document.createElement('div');
      artPlaceholder.id = 'game-art-placeholder';
      artPlaceholder.className = 'art-placeholder';
      artPlaceholder.setAttribute('aria-hidden', 'true');
      figure.insertBefore(artPlaceholder, figure.querySelector('figcaption'));
    }
    document.querySelector('meta[property="og:image"]').setAttribute('content', '');
  }
  try {
    localStorage.setItem('jerry:last-viewed-game-id', String(game.id));
  } catch (error) {
    console.error('Could not save the last viewed game to browser storage.', error);
  }
}

async function loadGameDetails() {
  try {
    const response = await fetch('/api.php?action=init', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: '{}'
    });
    const result = await response.json();
    if (!response.ok || !result.success || !Array.isArray(result.data?.games)) {
      throw new Error(result.error || 'Game details could not be loaded.');
    }
    const channelUrl = detailYoutubeChannelUrl(
      result.data.websiteSettings?.youtubeChannel || result.data.profiles?.[0]?.social?.youtube
    );
    if (channelUrl) {
      const youtubeLink = document.getElementById('game-youtube-channel-cta');
      youtubeLink.href = channelUrl;
      document.getElementById('game-video-channel-prompt').hidden = false;
    }
    const game = result.data.games.find(item => String(item.id) === detailRoot.dataset.gameId);
    if (!game) {
      document.getElementById('game-title').textContent = 'Game not found';
      document.getElementById('game-description').textContent = 'This title is no longer in the collection.';
      document.title = 'Game not found — JERRY';
      detailError.hidden = false;
      detailError.textContent = 'This game is not available in the current collection.';
      return;
    }
    renderGameDetails(game, Array.isArray(result.data.gameplayVideos) ? result.data.gameplayVideos : []);
  } catch (error) {
    detailError.hidden = false;
    detailError.textContent = error.message || 'Game details could not be loaded.';
  }
}

if (detailRoot) {
  document.getElementById('current-year').textContent = String(new Date().getFullYear());
  loadGameDetails();
}
