"use client";
import { useActionState, useRef, useEffect } from "react";
import { submitCode, adminLogin, saveBrand, addOwnerCode, type FormState } from "@/app/actions";

function Msg({ s, okText }: { s: FormState; okText: string }) {
  if (s?.error) return <p className="msg err" role="alert">{s.error}</p>;
  if (s?.ok) return <p className="msg ok" role="status">{okText}</p>;
  return null;
}
function useResetOnOk(s: FormState) {
  const ref = useRef<HTMLFormElement>(null);
  useEffect(() => { if (s?.ok) ref.current?.reset(); }, [s]);
  return ref;
}

export function SubmitCodeForm({ slug, name }: { slug: string; name: string }) {
  const [s, act, pending] = useActionState(submitCode, undefined);
  const ref = useResetOnOk(s);
  return (
    <form ref={ref} action={act} className="card form">
      <input type="hidden" name="slug" value={slug} />
      <input type="text" name="website_hp" tabIndex={-1} autoComplete="off" className="hp" aria-hidden="true" />
      <label>Your {name} referral code<input name="code" maxLength={64} placeholder="e.g. JOHN123" /></label>
      <label>or referral link<input name="link" type="url" maxLength={500} placeholder="https://..." /></label>
      <label>Note (optional)<input name="note" maxLength={200} placeholder="Anything people should know" /></label>
      <button className="btn" disabled={pending}>{pending ? "Submitting…" : "Submit code"}</button>
      <Msg s={s} okText="Thanks! Your code is now listed." />
    </form>
  );
}

export function LoginForm() {
  const [s, act, pending] = useActionState(adminLogin, undefined);
  return (
    <form action={act} className="card form">
      <label>Admin password<input name="password" type="password" required autoFocus /></label>
      <button className="btn" disabled={pending}>Log in</button>
      <Msg s={s} okText="" />
    </form>
  );
}

export function BrandForm() {
  const [s, act, pending] = useActionState(saveBrand, undefined);
  const ref = useResetOnOk(s);
  return (
    <form ref={ref} action={act} className="card form">
      <h3>Add / update brand</h3>
      <label>Name<input name="name" required placeholder="e.g. Revolut" /></label>
      <label>URL slug (optional, an existing slug updates that brand)<input name="slug" placeholder="revolut" /></label>
      <label>Category<input name="category" placeholder="Banking" /></label>
      <label>Bonus headline<input name="bonus" placeholder="e.g. Get a free share" /></label>
      <label>Official website<input name="website" type="url" placeholder="https://..." /></label>
      <label>Description (shown on the page, aim for 150+ words for SEO; blank lines = new paragraph)<textarea name="description" rows={6} /></label>
      <button className="btn" disabled={pending}>Save brand</button>
      <Msg s={s} okText="Saved." />
    </form>
  );
}

export function OwnerCodeForm({ brands }: { brands: { slug: string; name: string }[] }) {
  const [s, act, pending] = useActionState(addOwnerCode, undefined);
  const ref = useResetOnOk(s);
  return (
    <form ref={ref} action={act} className="card form">
      <h3>Add your code (pinned to the top)</h3>
      <label>Brand<select name="slug" required defaultValue="">
        <option value="" disabled>Choose…</option>
        {brands.map(b => <option key={b.slug} value={b.slug}>{b.name}</option>)}
      </select></label>
      <label>Code<input name="code" /></label>
      <label>Link<input name="link" type="url" /></label>
      <label>Note<input name="note" /></label>
      <button className="btn" disabled={pending}>Add my code</button>
      <Msg s={s} okText="Added. It now shows first on that brand's page." />
    </form>
  );
}
