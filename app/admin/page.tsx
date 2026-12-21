import type { Metadata } from "next";
import { isAdmin } from "@/lib/auth";
import { db, getBrands } from "@/lib/db";
import { LoginForm, BrandForm, OwnerCodeForm } from "@/app/components/Forms";
import { adminLogout, deleteCode, deleteBrand } from "@/app/actions";

export const metadata: Metadata = { title: "Admin", robots: { index: false, follow: false } };
export const dynamic = "force-dynamic";

export default async function Admin() {
  if (!(await isAdmin())) return <><h1>Admin</h1><LoginForm /></>;
  const brands = getBrands();
  const codes = db.prepare(`SELECT c.*, b.name brand FROM codes c JOIN brands b ON b.id=c.brand_id ORDER BY c.created_at DESC LIMIT 200`).all() as any[];
  return (
    <>
      <h1>Admin</h1>
      <form action={adminLogout}><button className="btn small alt">Log out</button></form>
      <div className="two"><BrandForm /><OwnerCodeForm brands={brands} /></div>
      <h2>Brands</h2>
      <table><tbody>{brands.map(b => (
        <tr key={b.id}><td><a href={`/${b.slug}`}>{b.name}</a></td><td>/{b.slug}</td><td>{b.category}</td><td>{b.code_count} codes</td>
          <td><form action={deleteBrand}><input type="hidden" name="id" value={b.id} /><button className="btn small danger">Delete</button></form></td></tr>
      ))}</tbody></table>
      <h2>Latest codes</h2>
      <table><tbody>{codes.map(c => (
        <tr key={c.id}><td>{c.brand}</td><td><code>{c.code}</code> {c.link && <a href={c.link} rel="nofollow">link</a>}</td>
          <td>{c.is_owner ? "★ yours" : c.ip}</td><td>{c.created_at}</td>
          <td><form action={deleteCode}><input type="hidden" name="id" value={c.id} /><button className="btn small danger">Delete</button></form></td></tr>
      ))}</tbody></table>
    </>
  );
}
