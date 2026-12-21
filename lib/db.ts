import Database from "better-sqlite3";
import path from "path";
import fs from "fs";

export type Brand = {
  id: number;
  slug: string;
  name: string;
  category: string;
  bonus: string;
  description: string;
  website: string;
  updated_at: string;
};

export type Code = {
  id: number;
  brand_id: number;
  code: string;
  link: string;
  note: string;
  is_owner: number;
  ip: string;
  created_at: string;
};

const dbPath = process.env.DB_PATH || path.join(process.cwd(), "data", "site.db");
fs.mkdirSync(path.dirname(dbPath), { recursive: true });

const g = globalThis as unknown as { __db?: Database.Database };
export const db = g.__db ?? new Database(dbPath);
g.__db = db;

db.pragma("journal_mode = WAL");
db.exec(`
CREATE TABLE IF NOT EXISTS brands (
  id INTEGER PRIMARY KEY,
  slug TEXT UNIQUE NOT NULL,
  name TEXT NOT NULL,
  category TEXT NOT NULL DEFAULT 'Other',
  bonus TEXT NOT NULL DEFAULT '',
  description TEXT NOT NULL DEFAULT '',
  website TEXT NOT NULL DEFAULT '',
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE TABLE IF NOT EXISTS codes (
  id INTEGER PRIMARY KEY,
  brand_id INTEGER NOT NULL REFERENCES brands(id) ON DELETE CASCADE,
  code TEXT NOT NULL DEFAULT '',
  link TEXT NOT NULL DEFAULT '',
  note TEXT NOT NULL DEFAULT '',
  is_owner INTEGER NOT NULL DEFAULT 0,
  ip TEXT NOT NULL DEFAULT '',
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_codes_brand ON codes(brand_id, is_owner, created_at);
`);
db.pragma("foreign_keys = ON");

export function slugify(s: string) {
  return s.toLowerCase().normalize("NFKD").replace(/[^\w\s-]/g, "").trim().replace(/[\s_]+/g, "-").replace(/-+/g, "-");
}

export const getBrands = () =>
  db.prepare(`SELECT b.*, (SELECT COUNT(*) FROM codes c WHERE c.brand_id=b.id) AS code_count
              FROM brands b ORDER BY b.name`).all() as (Brand & { code_count: number })[];

export const getBrand = (slug: string) =>
  db.prepare("SELECT * FROM brands WHERE slug = ?").get(slug) as Brand | undefined;

// Your (owner) codes always come first, then user codes newest-first.
export const getCodes = (brandId: number) =>
  db.prepare("SELECT * FROM codes WHERE brand_id = ? ORDER BY is_owner DESC, created_at DESC, id DESC")
    .all(brandId) as Code[];
