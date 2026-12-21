# Referral Codes Hub: WordPress plugin

Adds SEO-friendly referral code pages to a WordPress site. **Your codes are always pinned to the top**
(gold "Featured" badge); codes submitted by visitors show underneath, newest first.

## Install
1. Download **`referral-codes.zip`** from this repo.
2. In WordPress: **Plugins → Add New → Upload Plugin**, choose the zip, then **Install Now → Activate**.
3. Go to **Settings → Permalinks** and click **Save** once (refreshes the URLs).

Needs a WordPress site where you can install plugins: any self-hosted site, or WordPress.com on a plan that allows plugins.

## Using it
- **Referral Codes → Add brand**: the title is the brand name ("Revolut"). The main editor text is the page
  description. Write 300+ unique words, which matters more for SEO than anything else.
- Pick a **Brand category** on the right (used for "More referral codes" links).
- Scroll to the bottom of the editor, open **Meta Boxes**, then **Referral details & your codes**: set the bonus
  headline, the official website, and **add your own codes**. Click Save.
- **Referral Codes → Submitted codes**: delete spam and approve visitor codes (if approval is turned on).
- **Referral Codes → Settings**: URL base (pick before launch), heading format, approval on/off, daily limit, FAQ.

Brand pages live at `yoursite.com/referral-codes/<brand>/` and the list of all brands at `yoursite.com/referral-codes/`.

### Shortcodes
- `[referral_brands]`: grid of all brands (`category="banking"` to filter). Good for your homepage.
- `[referral_codes brand="revolut"]`: codes and submit form for one brand, inside any page or post.

## SEO
- With **no SEO plugin**: title becomes "Revolut Referral Code (December 2026): <bonus>", and the plugin adds a meta description.
- With **Yoast / Rank Math**: they control the title. Recommended Yoast title template for Brands:
  `%%title%% Referral Code (%%currentmonth%% %%currentyear%%): %%rch_bonus%% %%sep%% %%sitename%%`
  (Rank Math: `%title% Referral Code (%currentmonth% %currentyear%): %rch_bonus%`).
- FAQ schema is added on every brand page. Brands go into the WordPress / Yoast / Rank Math sitemap automatically.
- The page's "last updated" date refreshes whenever a code is added, which signals fresh content.
- Referral links use `rel="nofollow sponsored"`, as Google requires for affiliate links.
- Submit your sitemap in Google Search Console.

## Rebuilding the zip after changes
```
zip -r referral-codes.zip referral-codes
```
