const siteHeader = document.querySelector('.site-header');

// Material Sticky App Bar + Scroll Progress
const updateStickyHeader = () => {
  const y = window.scrollY;
  siteHeader?.classList.toggle('is-scrolled', y > 24);

  const docHeight = document.documentElement.scrollHeight - window.innerHeight;
  const progress = docHeight > 0 ? Math.min(100, Math.max(0, (y / docHeight) * 100)) : 0;
  siteHeader?.style.setProperty('--scroll-progress', `${progress}%`);

  // Toggle Material stuck state on sticky filter bars
  document.querySelectorAll('.gallery-filters').forEach(bar => {
    const rect = bar.getBoundingClientRect();
    bar.classList.toggle('is-stuck', rect.top <= 72 && y > 120);
  });
};

window.addEventListener('scroll', updateStickyHeader, { passive: true });
updateStickyHeader();

// Material Ripple Effect
document.addEventListener('click', event => {
  if (!(event.target instanceof Element)) return;
  const host = event.target.closest('.button, .main-nav a, .game-page-nav a, .header-actions a, .game-card, .game-card-action, .text-link, .gallery-filters button, .gallery-item, .admin-sidebar nav button, .admin-row button, .admin-inline-add, .admin-remove-milestone, .menu-toggle, .detail-back-link, .game-detail-back-link, .video-thumb, .dialog-close');
  if (!host) return;

  const bounds = host.getBoundingClientRect();
  const size = Math.max(bounds.width, bounds.height) * 2;
  const ripple = document.createElement('span');
  const x = event.detail === 0 ? bounds.width / 2 : event.clientX - bounds.left;
  const y = event.detail === 0 ? bounds.height / 2 : event.clientY - bounds.top;
  ripple.className = 'material-ripple';
  ripple.setAttribute('aria-hidden', 'true');
  ripple.style.width = `${size}px`;
  ripple.style.height = `${size}px`;
  ripple.style.left = `${x - size / 2}px`;
  ripple.style.top = `${y - size / 2}px`;
  host.classList.add('material-ripple-host');
  host.append(ripple);
  ripple.addEventListener('animationend', () => ripple.remove(), { once: true });
});
