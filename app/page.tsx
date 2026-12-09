import Link from "next/link";
import { getSiteState, mediaUrl } from "@/lib/site";
import MobileHeader from "./components/mobile-header";

function escapeText(value: unknown) {
  return String(value ?? "");
}

function youtubeId(value: unknown) {
  try {
    const url = new URL(String(value || ""));
    if (url.hostname.includes("youtu.be")) return url.pathname.slice(1).split("/")[0];
    if (url.pathname.startsWith("/shorts/")) return url.pathname.split("/")[2];
    if (url.pathname.startsWith("/embed/")) return url.pathname.split("/")[2];
    return url.searchParams.get("v") || "";
  } catch {
    return "";
  }
}

export default async function Home() {
  const state = await getSiteState();
  const profile = state.profiles?.[0] || {};
  const settings = state.websiteSettings || {};
  const games = state.games || [];
  const videos = state.gameplayVideos || [];
  const gallery = state.galleryImages || [];
  const heroImage = mediaUrl(settings.heroBackground) || "/assets/last-of-us-part-i-4k-wide.jpg";
  const shortVideos = videos.filter((video: any) => video.category === "Shorts").slice(0, 3);
  const regularVideos = videos.filter((video: any) => video.category !== "Shorts").slice(0, 2);
  const visibleVideos = [...shortVideos, ...regularVideos];
  const achievementCount = games.reduce((total: number, game: any) =>
    total + (Array.isArray(game.achievements) ? game.achievements.length : 0), 0);

  return (
    <>
      <a className="skip-link" href="#main">Skip to content</a>
      <MobileHeader
        name={escapeText(profile.name || "Jerry")}
        avatar={mediaUrl(profile.avatar) || "/assets/last-of-us-part-i-4k.jpg"}
      />

      <main id="main">
        <section className="hero" aria-labelledby="hero-title" style={{ "--hero-image": `url("${heroImage}")` } as React.CSSProperties}>
          <div className="hero-backdrop" aria-hidden="true" style={{ backgroundImage: `linear-gradient(180deg, rgba(7,7,9,.45), rgba(7,7,9,.15) 40%, rgba(7,7,9,.85) 82%, #070709), linear-gradient(90deg, rgba(7,7,9,.94), rgba(7,7,9,.58) 48%, rgba(7,7,9,.12)), url("${heroImage}")` }} />
          <div className="hero-grain" aria-hidden="true" />
          <div className="hero-inner">
            <p className="eyebrow"><span className="eyebrow-line"></span> PLAYER PROFILE <span className="eyebrow-slash">/</span> {escapeText(profile.name || "Jerry")}</p>
            <h1 id="hero-title">BEYOND<br />THE <span>GAME.</span></h1>
            <p className="hero-welcome">WELCOME TO MY WORLD.</p>
            <p className="hero-description">Gaming is not just a passion.<br />It&apos;s an experience.</p>
            <div className="hero-actions">
              <a className="button button-gold" href="#about">EXPLORE MY WORLD <span aria-hidden="true">↘</span></a>
              <a className="button button-quiet" href="#gameplay-library"><span className="play-icon" aria-hidden="true">▶</span> WATCH GAMEPLAY</a>
            </div>
          </div>
          <div className="hero-caption">JERRY <span>—</span> PERSONAL GAMING PORTFOLIO</div>
        </section>

        <section className="section about-section" id="about">
          <div className="section-heading"><p className="eyebrow"><span className="eyebrow-line"></span> 01 / THE PLAYER</p><h2>More than<br /><em>a player.</em></h2></div>
          <div className="about-content">
            <div className="profile-frame"><img src={mediaUrl(profile.avatar) || "/assets/last-of-us-part-i-4k.jpg"} alt={`${profile.name || "Jerry"} gaming profile`} /><span className="frame-index">J / 01</span></div>
            <div className="about-copy">
              <p className="about-name">Welcome <strong>{escapeText(profile.name || "Sir")}</strong>.</p>
              <p>{escapeText(profile.bio || "Gaming is a journey, and this is where it gets documented.")}</p>
              <div className="profile-meta">
                <div><span>ON THE JOURNEY</span><strong>{escapeText(profile.journey || "One story at a time")}</strong></div>
                <div><span>PLATFORM</span><strong>{escapeText(profile.platform || "Details coming soon")}</strong></div>
                <div><span>FAVORITES</span><strong>{escapeText(profile.favorites || "Discovering the next world")}</strong></div>
              </div>
            </div>
          </div>
        </section>

        <section className="section games-section" id="games">
          <div className="section-heading section-heading-row">
            <div><p className="eyebrow"><span className="eyebrow-line"></span> 02 / THE COLLECTION</p><h2>Worlds worth<br /><em>getting lost in.</em></h2></div>
            <p className="section-note">A selection of games that have made their way into the collection.</p>
          </div>
          <div className="game-grid" role="region" aria-label="Games in the collection">
            {games.map((game: any, index: number) => (
              <article className="game-card" key={game.id}>
                {mediaUrl(game.image) ? <img src={mediaUrl(game.image)} alt="" /> : null}
                <div className="game-card-content">
                  <span className="game-card-kicker">{escapeText(game.status || "Status not set")} / {String(index + 1).padStart(2, "0")}</span>
                  <h3>{escapeText(game.title)}</h3>
                  <p>{escapeText((game.genres || []).join(" · ") || game.genre || "Genre not set")}</p>
                  <Link className="game-card-action" href={`/games/${game.id}`}>VIEW DETAILS ↗</Link>
                </div>
              </article>
            ))}
          </div>
        </section>

        <section className="feature-band" id="gameplay">
          <div className="feature-image" style={{ backgroundImage: `url("${heroImage}")` }} />
          <div className="feature-copy"><p className="eyebrow"><span className="eyebrow-line"></span> 03 / FIELD FOOTAGE</p><h2>Every moment<br />has its <em>story.</em></h2><p>Highlights, close calls and the plays that are worth watching again.</p><a className="text-link" href="#gameplay-library">EXPLORE GAMEPLAY ↘</a></div>
        </section>

        <section className="section gameplay-section" id="gameplay-library">
          <div className="section-heading"><p className="eyebrow"><span className="eyebrow-line"></span> 04 / THE HIGHLIGHTS</p><h2>Play it back.</h2><p className="gameplay-intro">The close calls, clutch plays and moments worth another look.</p></div>
          <div className="video-grid">
            {visibleVideos.map((video: any) => {
              const videoId = youtubeId(video.youtubeUrl);
              return (
              <article className="video-card" key={video.id}>
                {video.youtubeUrl ? (
                  <a className="video-thumb" href={video.youtubeUrl} target="_blank" rel="noopener noreferrer" aria-label={`Play ${video.title}`}>
                    {videoId ? <img src={`https://i.ytimg.com/vi/${videoId}/hqdefault.jpg`} alt="" loading="eager" decoding="async" /> : null}
                    <span className="video-play">▶</span>
                  </a>
                ) : null}
                <div className="video-card-copy"><span>{escapeText(video.category || "Gameplay")}</span><h3>{escapeText(video.title)}</h3><p>{escapeText(video.description)}</p></div>
              </article>
              );
            })}
          </div>
        </section>

        <section className="stats-section" id="achievements">
          <div className="stats-inner">
            <div className="stats-heading"><p className="eyebrow"><span className="eyebrow-line"></span> 05 / MILESTONES</p><h2>Still writing<br /><em>the story.</em></h2></div>
            <div className="stats-grid">
              <article className="stat-card"><strong className="stat-value">{games.length}</strong><span>GAMES PLAYED</span><p>Total games in the collection.</p></article>
              <article className="stat-card"><strong className="stat-value">{videos.length}</strong><span>GAMEPLAY VIDEOS</span><p>Videos and Shorts in the gameplay library.</p></article>
              <article className="stat-card"><strong className="stat-value">{achievementCount}</strong><span>ACHIEVEMENTS</span><p>Personal achievements recorded on game pages.</p></article>
              <article className="stat-card"><strong className="stat-value">3+ Years</strong><span>GAMING EXPERIENCE</span><p>Across competitive FPS, battle royale, and story-driven worlds.</p></article>
            </div>
          </div>
        </section>

        <section className="section gallery-section" id="gallery">
          <div className="section-heading"><p className="eyebrow"><span className="eyebrow-line"></span> 06 / THE ARCHIVE</p><h2>Scenes that stay.</h2></div>
          <div className="gallery-grid">
            {gallery.map((item: any) => <button className="gallery-item" key={item.id} type="button">{mediaUrl(item.image) ? <img src={mediaUrl(item.image)} alt={escapeText(item.title)} /> : null}<span>{escapeText(item.title)}</span></button>)}
          </div>
        </section>

        <section className="contact-section" id="contact">
          <div className="contact-intro"><p className="eyebrow"><span className="eyebrow-line"></span> 07 / MAKE CONTACT</p><h2>Let&apos;s talk<br /><em>games.</em></h2><p>For collaborations, conversations, or a good game recommendation.</p></div>
          <form className="contact-form" action="/api/contact" method="post">
            <label htmlFor="contact-name">YOUR NAME</label><input id="contact-name" name="name" required maxLength={80} />
            <label htmlFor="contact-email">EMAIL ADDRESS</label><input id="contact-email" name="email" type="email" required maxLength={254} />
            <label htmlFor="contact-message">YOUR MESSAGE</label><textarea id="contact-message" name="message" rows={4} required maxLength={3000} />
            <button className="button button-gold" type="submit">SEND MESSAGE ↗</button>
          </form>
        </section>
      </main>
      <footer className="site-footer"><Link className="brand" href="/">JERRY<i>.</i></Link><span>BEYOND THE GAME — © {new Date().getFullYear()}</span><Link href="/admin/login">PRIVATE STUDIO ↗</Link></footer>
    </>
  );
}
