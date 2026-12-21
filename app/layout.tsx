import type { Metadata } from "next";
import Link from "next/link";
import { SITE_NAME, SITE_URL, SITE_TAGLINE } from "@/lib/site";
import "./globals.css";

export const metadata: Metadata = {
  metadataBase: new URL(SITE_URL),
  title: { default: `${SITE_NAME}: ${SITE_TAGLINE}`, template: `%s | ${SITE_NAME}` },
  description: "Find working referral codes and sign-up bonuses for apps, banks and services. Share your own code for free.",
  openGraph: { siteName: SITE_NAME, type: "website" },
  robots: { index: true, follow: true },
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en">
      <body>
        <header className="top"><div className="wrap">
          <Link href="/" className="logo">{SITE_NAME}</Link>
          <nav><Link href="/">All codes</Link></nav>
        </div></header>
        <main className="wrap">{children}</main>
        <footer className="wrap foot">
          <p>© {new Date().getFullYear()} {SITE_NAME}. Codes marked “Featured” belong to the site owner, who may earn a reward when you use them. Other codes are submitted by users.</p>
        </footer>
      </body>
    </html>
  );
}
