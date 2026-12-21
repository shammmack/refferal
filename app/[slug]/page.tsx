import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { getBrand, getBrands, getCodes } from "@/lib/db";
import { SITE_URL } from "@/lib/site";
import CopyButton from "@/app/components/CopyButton";
import { SubmitCodeForm } from "@/app/components/Forms";

export const revalidate = 300;
export const dynamicParams = true;
type Props = { params: Promise<{ slug: string }> };

const monthYear = () => new Date().toLocaleDateString("en-GB", { month: "long", year: "numeric" });

export function generateStaticParams() {
  return getBrands().map(b => ({ slug: b.slug }));
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const b = getBrand((await params).slug);
  if (!b) return {};
  const title = `${b.name} Referral Code (${monthYear()})${b.bonus ? `: ${b.bonus}` : ""}`;
  const description = `Use a working ${b.name} referral code${b.bonus ? ` to ${b.bonus.charAt(0).toLowerCase() + b.bonus.slice(1)}` : ""}. Verified codes plus codes shared by the community, updated ${monthYear()}.`;
  return {
    title, description,
    alternates: { canonical: `/${b.slug}` },
    openGraph: { title, description, url: `/${b.slug}`, type: "article" },
    twitter: { card: "summary", title, description },
  };
}

export default async function BrandPage({ params }: Props) {
  const b = getBrand((await params).slug);
  if (!b) notFound();
  const codes = getCodes(b.id);
  const top = codes[0];
  const related = getBrands().filter(x => x.category === b.category && x.id !== b.id).slice(0, 6);
  const updated = new Date(b.updated_at.replace(" ", "T") + "Z");

  const faqs = [
    { q: `What is the best ${b.name} referral code?`, a: top ? `The top code right now is ${top.code || "the referral link at the top of this page"}. Copy it and enter it when you sign up to ${b.name}.` : `No codes have been shared yet. Be the first to add one.` },
    { q: `How do I use a ${b.name} referral code?`, a: `Copy a code from this page (or open a referral link), then enter it during ${b.name} sign-up. The bonus is usually credited after you meet ${b.name}'s qualifying conditions.` },
    { q: `Can I share my own ${b.name} referral code here?`, a: `Yes. Use the form on this page to add your code for free. It will appear in the community list.` },
  ];
  const jsonLd = [
    { "@context": "https://schema.org", "@type": "BreadcrumbList", itemListElement: [
      { "@type": "ListItem", position: 1, name: "Home", item: SITE_URL },
      { "@type": "ListItem", position: 2, name: `${b.name} referral code`, item: `${SITE_URL}/${b.slug}` },
    ]},
    { "@context": "https://schema.org", "@type": "FAQPage", mainEntity: faqs.map(f => ({ "@type": "Question", name: f.q, acceptedAnswer: { "@type": "Answer", text: f.a } })) },
  ];

  return (
    <article>
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd).replace(/</g, "\\u003c") }} />
      <nav className="crumbs"><Link href="/">Home</Link> › {b.category} › {b.name}</nav>
      <h1>{b.name} referral code{b.bonus ? `: ${b.bonus}` : ""}</h1>
      <p className="muted">Updated <time dateTime={updated.toISOString()}>{updated.toLocaleDateString("en-GB", { day: "numeric", month: "long", year: "numeric" })}</time> · {codes.length} code{codes.length === 1 ? "" : "s"}</p>

      <section aria-label="Referral codes">
        {codes.length === 0 && <p className="card">No {b.name} codes yet. Share yours below!</p>}
        <ol className="codes">
          {codes.map(c => (
            <li key={c.id} className={`card code ${c.is_owner ? "featured" : ""}`}>
              {c.is_owner ? <span className="badge">Featured</span> : null}
              <div className="code-main">
                {c.code && <code className="the-code">{c.code}</code>}
                {c.code && <CopyButton text={c.code} />}
                {c.link && <a className="btn small alt" href={c.link} target="_blank" rel="nofollow sponsored noopener">Open link</a>}
              </div>
              {c.note && <p className="note">{c.note}</p>}
              <p className="muted tiny">{c.is_owner ? "Verified by us" : `Shared ${new Date(c.created_at.replace(" ", "T") + "Z").toLocaleDateString("en-GB")}`}</p>
            </li>
          ))}
        </ol>
      </section>

      {b.description && <section className="prose"><h2>About the {b.name} referral programme</h2>
        {b.description.split(/\n{2,}/).map((p, i) => <p key={i}>{p}</p>)}
        {b.website && <p>Official site: <a href={b.website} rel="nofollow noopener" target="_blank">{new URL(b.website).hostname}</a></p>}
      </section>}

      <section><h2>Share your {b.name} referral code</h2><SubmitCodeForm slug={b.slug} name={b.name} /></section>

      <section className="prose"><h2>{b.name} referral code FAQ</h2>
        {faqs.map(f => <div key={f.q}><h3>{f.q}</h3><p>{f.a}</p></div>)}
      </section>

      {related.length > 0 && <section><h2>More {b.category.toLowerCase()} referral codes</h2>
        <ul className="grid">{related.map(r => <li key={r.id}><Link className="card tile" href={`/${r.slug}`}><strong>{r.name} referral code</strong>{r.bonus && <span className="bonus">{r.bonus}</span>}</Link></li>)}</ul>
      </section>}
    </article>
  );
}
