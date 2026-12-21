// Adds a few example brands so the site isn't empty. Edit/delete them in /admin.
import Database from "better-sqlite3";
import fs from "fs";
fs.mkdirSync("data", { recursive: true });
const db = new Database(process.env.DB_PATH || "data/site.db");
db.exec(`CREATE TABLE IF NOT EXISTS brands (id INTEGER PRIMARY KEY, slug TEXT UNIQUE NOT NULL, name TEXT NOT NULL, category TEXT NOT NULL DEFAULT 'Other', bonus TEXT NOT NULL DEFAULT '', description TEXT NOT NULL DEFAULT '', website TEXT NOT NULL DEFAULT '', updated_at TEXT NOT NULL DEFAULT (datetime('now')));`);
const ins = db.prepare("INSERT OR IGNORE INTO brands (slug,name,category,description) VALUES (?,?,?,?)");
for (const [slug, name, cat] of [["revolut","Revolut","Banking"],["wise","Wise","Banking"],["uber","Uber","Travel"],["airbnb","Airbnb","Travel"]])
  ins.run(slug, name, cat, `Example description for ${name}. Replace this in /admin with a real write-up of how the ${name} referral programme works, the current bonus, and the conditions.`);
console.log("Seeded example brands.");
