"use client";

import Link from "next/link";
import { useState } from "react";

export default function MobileHeader({
  name,
  avatar
}: {
  name: string;
  avatar: string;
}) {
  const [open, setOpen] = useState(false);

  function closeMenu() {
    setOpen(false);
  }

  return (
    <header className={`site-header ${open ? "menu-open" : ""}`} id="top">
      <Link className="brand header-brand" href="/" aria-label="Welcome Jerry home">
        <span>Welcome</span><b>Jerry</b>
      </Link>
      <button
        className="menu-toggle"
        type="button"
        aria-label={open ? "Close navigation" : "Open navigation"}
        aria-expanded={open}
        onClick={() => setOpen(value => !value)}
      >
        <span /><span />
      </button>
      <nav className={`main-nav ${open ? "is-open" : ""}`} aria-label="Main navigation">
        <a href="#about" onClick={closeMenu}>About</a>
        <a href="#games" onClick={closeMenu}>Games</a>
        <a href="#gameplay-library" onClick={closeMenu}>Gameplay</a>
        <a href="#achievements" onClick={closeMenu}>Achievements</a>
        <a href="#gallery" onClick={closeMenu}>Gallery</a>
        <a href="#contact" onClick={closeMenu}>Contact</a>
      </nav>
      <div className="header-actions">
        <Link className="player-profile-link" href="#about" aria-label={`${name} profile`}>
          <img src={avatar} alt="" width={30} height={30} />
          <span>{name}</span>
        </Link>
        <Link className="admin-link" href="/admin/login">ADMIN <span aria-hidden="true">↗</span></Link>
      </div>
    </header>
  );
}
