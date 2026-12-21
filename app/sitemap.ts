import type { MetadataRoute } from "next";
import { getBrands } from "@/lib/db";
import { SITE_URL } from "@/lib/site";
export const dynamic = "force-dynamic";
export default function sitemap(): MetadataRoute.Sitemap {
  return [
    { url: SITE_URL, changeFrequency: "daily", priority: 1 },
    ...getBrands().map(b => ({ url: `${SITE_URL}/${b.slug}`, lastModified: new Date(b.updated_at.replace(" ", "T") + "Z"), changeFrequency: "daily" as const, priority: 0.8 })),
  ];
}
