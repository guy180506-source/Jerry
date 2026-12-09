import { NextRequest, NextResponse } from "next/server";
import { supabaseAdmin } from "@/lib/site";

export async function POST(request: NextRequest) {
  const form = await request.formData();
  const name = String(form.get("name") || "").trim();
  const email = String(form.get("email") || "").trim();
  const message = String(form.get("message") || "").trim();
  if (!name || !email || !message) {
    return NextResponse.redirect(new URL("/?contact=invalid", request.url));
  }
  const supabase = supabaseAdmin();
  if (supabase) {
    const { error } = await supabase.from("contact_messages").insert({ name, email, message });
    if (error) return NextResponse.redirect(new URL("/?contact=error", request.url));
  }
  return NextResponse.redirect(new URL("/?contact=sent", request.url));
}
