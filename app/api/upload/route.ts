import { NextResponse } from "next/server";
import { isAdmin } from "@/lib/auth";
import { supabaseAdmin } from "@/lib/site";

export async function POST(request: Request) {
  if (!(await isAdmin())) return NextResponse.json({ success: false, error: "Unauthorized." }, { status: 401 });
  const form = await request.formData();
  const file = form.get("file");
  if (!(file instanceof File)) return NextResponse.json({ success: false, error: "No file provided." }, { status: 400 });
  const supabase = supabaseAdmin();
  if (!supabase) return NextResponse.json({ success: false, error: "Supabase is not configured." }, { status: 500 });
  const extension = file.name.split(".").pop()?.toLowerCase() || "jpg";
  const name = `portfolio/${crypto.randomUUID()}.${extension}`;
  const { error } = await supabase.storage.from("portfolio").upload(name, file, {
    contentType: file.type,
    upsert: false
  });
  if (error) return NextResponse.json({ success: false, error: error.message }, { status: 400 });
  const { data } = supabase.storage.from("portfolio").getPublicUrl(name);
  return NextResponse.json({ success: true, url: data.publicUrl });
}
