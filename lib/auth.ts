import crypto from "crypto";
import { cookies } from "next/headers";

const COOKIE = "admin_session";
const token = () =>
  crypto.createHmac("sha256", process.env.ADMIN_PASSWORD || "").update("admin").digest("hex");

export async function isAdmin() {
  if (!process.env.ADMIN_PASSWORD) return false;
  const c = (await cookies()).get(COOKIE)?.value;
  return !!c && c.length === token().length && crypto.timingSafeEqual(Buffer.from(c), Buffer.from(token()));
}

export async function login(password: string) {
  const expected = process.env.ADMIN_PASSWORD;
  if (!expected) return false;
  const a = crypto.createHash("sha256").update(password).digest();
  const b = crypto.createHash("sha256").update(expected).digest();
  if (!crypto.timingSafeEqual(a, b)) return false;
  (await cookies()).set(COOKIE, token(), { httpOnly: true, sameSite: "lax", secure: process.env.NODE_ENV === "production", path: "/", maxAge: 60 * 60 * 24 * 30 });
  return true;
}

export async function logout() {
  (await cookies()).delete(COOKIE);
}
