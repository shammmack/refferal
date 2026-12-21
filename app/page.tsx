import Link from "next/link";
import { getBrands } from "@/lib/db";
import { SITE_NAME, SITE_URL, SITE_TAGLINE } from "@/lib/site";

export const dynamic = "force-dynamic";

export default function Home() {
  const brands = getBrands();
  const byCat = new Map<string, typeof brands>();
  for (const b of brands) byCat.set(b.category, [...(byCat.get(b.category) ?? []), b]);
  const jsonLd = { "@context": "https://schema.org", "@type": "WebSite", name: SITE_NAME, url: SITE_URL };
  return (
    <>
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd) }} />
      <section className="hero">
        <h1>Referral codes &amp; sign-up bonuses</h1>
        <p>{SITE_TAGLINE}. Pick a service to get a code, or share your own.</p>
      </section>
      {brands.length === 0 && <p>No brands yet. Add some in <Link href="/admin">/admin</Link>.</p>}
      {[...byCat.entries()].sort().map(([cat, list]) => (
        <section key={cat}>
          <h2>{cat} referral codes</h2>
          <ul className="grid">
            {list.map(b => (
              <li key={b.id}><Link href={`/${b.slug}`} className="card tile">
                <strong>{b.name} referral code</strong>
                {b.bonus && <span className="bonus">{b.bonus}</span>}
                <span className="muted">{b.code_count} code{b.code_count === 1 ? "" : "s"}</span>
              </Link></li>
            ))}
          </ul>
        </section>
      ))}
    </>
  );
}
