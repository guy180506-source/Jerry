import { redirect } from "next/navigation";
import { isAdmin } from "@/lib/auth";
import Studio from "./studio";

export default async function AdminPage() {
  if (!(await isAdmin())) redirect("/admin/login");
  return <Studio />;
}
