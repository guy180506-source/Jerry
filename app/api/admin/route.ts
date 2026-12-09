import { NextResponse } from "next/server";
import { cookies } from "next/headers";
import { COOKIE_NAME, createAdminToken, isAdmin, verifyCredentials } from "@/lib/auth";
import { getSiteState, saveSiteState, supabaseAdmin } from "@/lib/site";

export async function POST(request: Request) {
  const body = await request.json().catch(() => ({}));
  const action = new URL(request.url).searchParams.get("action");

  if (action === "login") {
    if (!verifyCredentials(String(body.adminId || "").trim(), String(body.password || ""))) {
      return NextResponse.json({ success: false, error: "Invalid administrator credentials." }, { status: 401 });
    }
    const response = NextResponse.json({ success: true });
    response.cookies.set(COOKIE_NAME, createAdminToken(), {
      httpOnly: true,
      secure: process.env.NODE_ENV === "production",
      sameSite: "strict",
      path: "/",
      maxAge: 400 * 24 * 60 * 60
    });
    return response;
  }

  if (action === "logout") {
    const response = NextResponse.json({ success: true });
    response.cookies.set(COOKIE_NAME, "", { httpOnly: true, path: "/", maxAge: 0 });
    return response;
  }

  if (!(await isAdmin())) {
    return NextResponse.json({ success: false, error: "Unauthorized." }, { status: 401 });
  }

  if (action === "init") {
    return NextResponse.json({ success: true, data: await getSiteState() });
  }

  if (action === "save") {
    if (!body.data || typeof body.data !== "object") {
      return NextResponse.json({ success: false, error: "Invalid state." }, { status: 400 });
    }
    await saveSiteState(body.data);
    return NextResponse.json({ success: true });
  }

  return NextResponse.json({ success: false, error: "Unknown action." }, { status: 400 });
}
