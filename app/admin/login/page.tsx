"use client";

import { useState } from "react";
import Link from "next/link";

export default function AdminLogin() {
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    setError("");
    const form = new FormData(event.currentTarget);
    const response = await fetch("/api/admin?action=login", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ adminId: form.get("adminId"), password: form.get("password") })
    });
    const result = await response.json();
    if (!response.ok || !result.success) {
      setError(result.error || "Login failed.");
      setBusy(false);
      return;
    }
    window.location.href = "/admin";
  }

  return (
    <main className="login-main">
      <section className="login-copy"><p className="eyebrow">JERRY / PRIVATE STUDIO</p><h1>Make room for the <em>next story.</em></h1></section>
      <section className="login-card">
        <h2>Sign in to your studio.</h2>
        <form onSubmit={submit}>
          <label htmlFor="admin-id">ADMIN ID</label><input id="admin-id" name="adminId" required defaultValue="Jerry" />
          <label htmlFor="admin-password">ADMINISTRATOR PASSWORD</label><input id="admin-password" name="password" type="password" required />
          <button className="button button-gold" type="submit" disabled={busy}>{busy ? "SIGNING IN..." : "CONTINUE ↗"}</button>
          <p className="login-error">{error}</p>
        </form>
        <Link className="text-link" href="/">← Return to portfolio</Link>
      </section>
    </main>
  );
}
