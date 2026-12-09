import Link from "next/link";
import { notFound } from "next/navigation";
import { getSiteState, mediaUrl } from "@/lib/site";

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

export default async function GamePage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  const state = await getSiteState();
  const game = (state.games || []).find((item: any) => item.id === id);
  if (!game) notFound();
  const image = mediaUrl(game.image);
  const videos = (state.gameplayVideos || []).filter((video: any) =>
    `${video.title} ${video.description}`.toLowerCase().includes(String(game.title).toLowerCase())
  );

  return (
    <>
      <header className="site-header"><Link className="brand header-brand" href="/"><span>Welcome</span><b>Jerry</b></Link><nav className="game-page-nav" aria-label="Game navigation"><Link className="game-page-back" href="/#games">← COLLECTION</Link><Link className="admin-link" href="/admin/login">ADMIN</Link></nav></header>
      <main id="main">
        <section className="game-detail-hero">
          {image ? <div className="game-detail-backdrop"><img src={image} alt="" /></div> : null}
          <div className="game-detail-hero-inner">
            <div className="game-detail-copy"><p className="eyebrow">THE COLLECTION / GAME FILE</p><h1>{game.title}</h1><p className="game-detail-genres">{(game.genres || []).join(" · ")}</p><p className="game-detail-description">{game.description}</p><div className="game-detail-status"><span>PLAY STATUS</span><strong>{game.status || "Status not set"}</strong></div></div>
            {image ? <figure className="game-detail-art"><img src={image} alt={`${game.title} artwork`} /></figure> : null}
          </div>
        </section>
        <section className="game-facts-section">
          <dl className="game-facts">
            {game.genres?.length ? <div className="game-fact"><dt>Genre</dt><dd>{game.genres.join(" · ")}</dd></div> : null}
            <div className="game-fact"><dt>Play status</dt><dd>{game.status || "Status not set"}</dd></div>
            {game.developer ? <div className="game-fact"><dt>Developer</dt><dd>{game.developer}</dd></div> : null}
            {game.publisher ? <div className="game-fact"><dt>Publisher</dt><dd>{game.publisher}</dd></div> : null}
            {game.year ? <div className="game-fact"><dt>Release year</dt><dd>{game.year}</dd></div> : null}
          </dl>
          <div className="game-personal-details">
            <article className="game-personal-card"><h2>Gaming experience</h2><p>{game.experience || "Personal gaming notes have not been added yet."}</p></article>
            <article className="game-personal-card"><h2>Achievements</h2>{game.achievements?.length ? <ul>{game.achievements.map((item: string, index: number) => <li key={index}>{item}</li>)}</ul> : <p>No personal achievements have been added yet.</p>}</article>
          </div>
          {videos.length ? <div className="game-detail-video-grid">{videos.map((video: any) => {
            const videoId = youtubeId(video.youtubeUrl);
            return <a className="game-detail-video" key={video.id} href={video.youtubeUrl} target="_blank" rel="noopener noreferrer" aria-label={`Play ${video.title}`}>
              {videoId ? <div className="video-thumb"><img src={`https://i.ytimg.com/vi/${videoId}/hqdefault.jpg`} alt="" loading="lazy" decoding="async" /><span className="video-play" aria-hidden="true">▶</span></div> : null}
              <div className="game-detail-video-copy"><em>{video.category}</em><strong>{video.title}</strong></div>
            </a>;
          })}</div> : null}
          <Link className="game-detail-back-link" href="/#games">← BACK TO THE COLLECTION</Link>
        </section>
      </main>
    </>
  );
}
