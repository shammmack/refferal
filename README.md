# Referral code site

Next.js + SQLite. One SEO page per brand (`/revolut`, `/uber`, …). Your own codes are pinned
to the top as **Featured**; codes submitted by visitors show underneath, newest first.

## Run locally
```
cp .env.example .env.local   # set ADMIN_PASSWORD and SITE_URL
npm install
npm run seed                 # optional example brands
npm run dev                  # http://localhost:3000
```
Admin panel: `/admin` (add brands, add your own codes, delete spam).

## SEO built in
- Title per page: "Revolut Referral Code (December 2026): <bonus>", which stays current every month
- Meta description, canonical URL, Open Graph tags
- JSON-LD: Breadcrumbs + FAQ (eligible for rich results)
- `/sitemap.xml` and `/robots.txt` (admin is hidden from search)
- Static pages, refreshed every 5 min and instantly after a new code: fast load times
- Internal links between brands in the same category
- Referral links use `rel="nofollow sponsored"` per Google's guidelines

**Biggest SEO lever:** write a real, unique description (300+ words) for each brand in /admin.

## Spam protection
Hidden honeypot field, max 5 submissions per IP per day, duplicate codes rejected, code format validation.

## Deploying
SQLite needs a server with a persistent disk (Railway, Fly.io, Render with a disk, or a VPS).
It will NOT persist on Vercel/Netlify serverless; for those, swap `lib/db.ts` to Postgres.
Set `SITE_URL` to your real domain, then submit `https://yourdomain.com/sitemap.xml` in Google Search Console.

### Railway step by step
1. railway.com → New Project → Deploy from GitHub repo → pick this repo.
2. In the service: right-click → **Add Volume**, mount path `/data`.
3. **Variables**: `ADMIN_PASSWORD` (long + secret), `DB_PATH=/data/site.db`, `SITE_NAME`.
4. **Settings → Networking → Generate Domain** (or add your own domain).
5. Add variable `SITE_URL=https://<that domain>` → it redeploys.
6. Visit `/admin`, log in, add brands and your codes.
