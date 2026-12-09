import fs from "node:fs";
import path from "node:path";
import { createClient } from "@supabase/supabase-js";

export type SiteState = Record<string, any>;

export function seedState(): SiteState {
  const file = path.join(process.cwd(), "data", "db.json");
  return JSON.parse(fs.readFileSync(file, "utf8"));
}

export function mediaUrl(value: unknown): string {
  const url = String(value || "").trim();
  if (!url) return "";
  if (/^assets\/[A-Za-z0-9._/-]+$/.test(url) && !url.includes("..")) {
    return `/${url}`;
  }
  try {
    const parsed = new URL(url);
    if (parsed.protocol === "https:" && !parsed.username && !parsed.password) return parsed.href;
  } catch {}
  return "";
}

export function supabaseAdmin() {
  const url = process.env.SUPABASE_URL;
  const key = process.env.SUPABASE_SECRET_KEY || process.env.SUPABASE_SERVICE_ROLE_KEY;
  if (!url || !key) return null;
  return createClient(url, key, {
    auth: { persistSession: false, autoRefreshToken: false }
  });
}

export async function getSiteState(): Promise<SiteState> {
  const supabase = supabaseAdmin();
  if (supabase) {
    const { data, error } = await supabase
      .from("jerry_site_state")
      .select("payload")
      .eq("id", "main")
      .maybeSingle();
    if (!error && data?.payload) return data.payload as SiteState;
  }
  return seedState();
}

export async function saveSiteState(payload: SiteState) {
  const supabase = supabaseAdmin();
  if (!supabase) throw new Error("Supabase is not configured.");
  const { error } = await supabase
    .from("jerry_site_state")
    .upsert({ id: "main", payload, updated_at: new Date().toISOString() });
  if (error) throw error;
}
