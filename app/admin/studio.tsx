"use client";

import { useEffect, useState } from "react";

export default function Studio() {
  const [state, setState] = useState<Record<string, any> | null>(null);
  const [text, setText] = useState("");
  const [status, setStatus] = useState("");
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    fetch("/api/admin?action=init").then(async response => {
      const result = await response.json();
      if (result.success) {
        setState(result.data);
        setText(JSON.stringify(result.data, null, 2));
      }
    });
  }, []);

  async function save() {
    setBusy(true);
    setStatus("");
    try {
      const data = JSON.parse(text);
      const response = await fetch("/api/admin?action=save", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ data })
      });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.error || "Save failed.");
      setState(data);
      setStatus("Saved to Supabase.");
    } catch (error: any) {
      setStatus(error.message || "Invalid JSON.");
    } finally {
      setBusy(false);
    }
  }

  async function logout() {
    await fetch("/api/admin?action=logout", { method: "POST" });
    window.location.href = "/";
  }

  async function upload(event: React.ChangeEvent<HTMLInputElement>) {
    const file = event.target.files?.[0];
    if (!file) return;
    setStatus("Uploading...");
    const form = new FormData();
    form.set("file", file);
    const response = await fetch("/api/upload", { method: "POST", body: form });
    const result = await response.json();
    if (response.ok && result.success) {
      setStatus(`Uploaded: ${result.url}`);
    } else {
      setStatus(result.error || "Upload failed.");
    }
  }

  return (
    <main className="login-main">
      <section className="login-copy">
        <p className="eyebrow">JERRY / PRIVATE STUDIO</p>
        <h1>Edit your<br /><em>portfolio.</em></h1>
        <p>Edit the complete site JSON, upload media to Supabase Storage, and publish changes.</p>
        <button className="login-logout" type="button" onClick={logout}>SIGN OUT</button>
      </section>
      <section className="login-card">
        <label htmlFor="studio-upload">UPLOAD IMAGE</label>
        <input id="studio-upload" type="file" accept="image/jpeg,image/png,image/webp,image/gif" onChange={upload} />
        <label htmlFor="studio-json">PORTFOLIO DATA (JSON)</label>
        <textarea id="studio-json" rows={24} value={text} onChange={event => setText(event.target.value)} />
        <button className="button button-gold" type="button" onClick={save} disabled={busy || !state}>{busy ? "SAVING..." : "SAVE CHANGES ↗"}</button>
        <p className="login-status">{status}</p>
      </section>
    </main>
  );
}
