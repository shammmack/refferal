"use server";
import { headers } from "next/headers";
import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { db, getBrand, slugify } from "@/lib/db";
import { isAdmin, login, logout } from "@/lib/auth";

export type FormState = { ok?: boolean; error?: string } | undefined;

const clean = (v: FormDataEntryValue | null, max: number) => String(v ?? "").trim().slice(0, max);
const isUrl = (s: string) => { try { const u = new URL(s); return u.protocol === "https:" || u.protocol === "http:"; } catch { return false; } };

export async function submitCode(_: FormState, form: FormData): Promise<FormState> {
  if (clean(form.get("website_hp"), 100)) return { ok: true }; // honeypot: bots fill hidden field
  const brand = getBrand(clean(form.get("slug"), 100));
  if (!brand) return { error: "Unknown brand." };

  const code = clean(form.get("code"), 64);
  const link = clean(form.get("link"), 500);
  const note = clean(form.get("note"), 200);
  if (!code && !link) return { error: "Enter a referral code or a referral link." };
  if (code && !/^[\w\-.]{3,64}$/.test(code)) return { error: "Codes can only contain letters, numbers, - _ and ." };
  if (link && !isUrl(link)) return { error: "The link must start with http:// or https://" };

  const h = await headers();
  const ip = (h.get("x-forwarded-for") || "").split(",")[0].trim() || "unknown";
  const recent = db.prepare("SELECT COUNT(*) n FROM codes WHERE ip=? AND created_at > datetime('now','-1 day')").get(ip) as { n: number };
  if (recent.n >= 5) return { error: "You've submitted a lot today. Try again tomorrow." };
  const dupe = db.prepare("SELECT 1 FROM codes WHERE brand_id=? AND ((?<>'' AND lower(code)=lower(?)) OR (?<>'' AND link=?))").get(brand.id, code, code, link, link);
  if (dupe) return { error: "That code is already listed." };

  db.prepare("INSERT INTO codes (brand_id, code, link, note, is_owner, ip) VALUES (?,?,?,?,0,?)").run(brand.id, code, link, note, ip);
  revalidatePath(`/${brand.slug}`);
  revalidatePath("/");
  return { ok: true };
}

// ---------- Admin ----------
async function requireAdmin() {
  if (!(await isAdmin())) throw new Error("Not authorized");
}

export async function adminLogin(_: FormState, form: FormData): Promise<FormState> {
  if (!process.env.ADMIN_PASSWORD) return { error: "Set ADMIN_PASSWORD in .env.local first." };
  if (!(await login(String(form.get("password") ?? "")))) return { error: "Wrong password." };
  redirect("/admin");
}

export async function adminLogout() {
  await logout();
  redirect("/admin");
}

export async function saveBrand(_: FormState, form: FormData): Promise<FormState> {
  await requireAdmin();
  const name = clean(form.get("name"), 80);
  if (!name) return { error: "Name is required." };
  const slug = slugify(clean(form.get("slug"), 80) || name);
  const website = clean(form.get("website"), 300);
  if (website && !isUrl(website)) return { error: "Website must be a full URL." };
  db.prepare(`INSERT INTO brands (slug, name, category, bonus, description, website) VALUES (?,?,?,?,?,?)
    ON CONFLICT(slug) DO UPDATE SET name=excluded.name, category=excluded.category, bonus=excluded.bonus,
    description=excluded.description, website=excluded.website, updated_at=datetime('now')`)
    .run(slug, name, clean(form.get("category"), 40) || "Other", clean(form.get("bonus"), 120), clean(form.get("description"), 3000), website);
  revalidatePath("/", "layout");
  return { ok: true };
}

export async function addOwnerCode(_: FormState, form: FormData): Promise<FormState> {
  await requireAdmin();
  const brand = getBrand(clean(form.get("slug"), 100));
  if (!brand) return { error: "Pick a brand." };
  const code = clean(form.get("code"), 64), link = clean(form.get("link"), 500);
  if (!code && !link) return { error: "Enter a code or link." };
  if (link && !isUrl(link)) return { error: "Link must be a full URL." };
  db.prepare("INSERT INTO codes (brand_id, code, link, note, is_owner) VALUES (?,?,?,?,1)").run(brand.id, code, link, clean(form.get("note"), 200));
  db.prepare("UPDATE brands SET updated_at=datetime('now') WHERE id=?").run(brand.id);
  revalidatePath(`/${brand.slug}`);
  return { ok: true };
}

export async function deleteCode(form: FormData) {
  await requireAdmin();
  const row = db.prepare("SELECT b.slug FROM codes c JOIN brands b ON b.id=c.brand_id WHERE c.id=?").get(Number(form.get("id"))) as { slug: string } | undefined;
  db.prepare("DELETE FROM codes WHERE id=?").run(Number(form.get("id")));
  if (row) revalidatePath(`/${row.slug}`);
  revalidatePath("/admin");
}

export async function deleteBrand(form: FormData) {
  await requireAdmin();
  db.prepare("DELETE FROM brands WHERE id=?").run(Number(form.get("id")));
  revalidatePath("/", "layout");
}
