# Ongoti Tech Website — System, Stack & Improvement Report

**Date:** 2026-07-24 · **Scope:** full workspace (`c:\pe\Ongoti Website`) · **Companion doc:** `SECURITY_AUDIT_REPORT.md`

---

## 1. System Overview

A **hand-authored static marketing website** for Ongoti Tech Solutions (ICT provider, Durban ZA) with a single server-side endpoint for the contact form. No CMS, no build system, no runtime dependencies.

```
Browser ──HTTP/2·3──> LiteSpeed (cPanel) ──> static HTML/CSS/JS/images
                                          └──> contact.php (PHP mail()) ──> info@ongotitech.co.za
Third parties (client-side): Google Fonts · Google Maps embed · Pexels images
```

## 2. Technology Stack

| Layer | Technology | Notes |
|---|---|---|
| **Markup** | Semantic HTML5 | `data-theme`/`data-font` attribute theming; one `<h1>`/page |
| **Styling** | Inline CSS with custom properties (design tokens) | **OKLCH** color, `clamp()` fluid type, CSS Grid/Flex, `color-mix()`, light/dark via `prefers-color-scheme` + toggle |
| **Fonts** | Google Fonts — Space Grotesk, Hanken Grotesk, Space Mono (+ Sora/Manrope/Bricolage) | Externally hosted |
| **Scripting** | **Vanilla JS** (no framework, no jQuery) | Nav shadow, mobile drawer, theme toggle, scroll-spy, reveal-on-scroll, back-to-top, form submit via `fetch` |
| **Backend** | **PHP** (`contact.php`) using `mail()` | Only dynamic component; hardened (see security report) |
| **Server / host** | LiteSpeed on **cPanel**, `.htaccess` config, HTTP/3 | Let's Encrypt TLS 1.2/1.3 |
| **Build/deps** | **None** — no `package.json`, bundler, or third-party libraries | Legacy Bootstrap/jQuery bundle already removed |
| **Compliance module** | `compliance/` — 10 legal pages + shared `compliance.css` / `compliance.js` | ISPA/POPIA/PAIA content |

**Architecture verdict:** appropriate and lean for a brochure site. Zero dependencies = tiny attack/maintenance surface. Main trade-off: design-token CSS is **duplicated inline** across pages (see §6, R7).

## 3. File Inventory (post-optimization)

| Area | Files | Notes |
|---|---|---|
| Pages | `index.html` (135 KB), `project-detail.html`, `careers.html`, `404.html`, `compliance/*.html` ×10 | All valid, all links resolve ✓ |
| Handler | `contact.php` | Hardened |
| Config/SEO | `.htaccess`, `robots.txt`, `sitemap.xml` | robots/sitemap/404 **added this pass** |
| Assets | `assets/` (logo, favicon, hero) + `compliance/` images | Optimized this pass |
| Docs | `SECURITY_AUDIT_REPORT.md`, `SYSTEM_REPORT.md` | |

## 4. Health Check — Errors & Correctness

| Check | Result |
|---|---|
| Broken internal references (all pages) | **0** — everything resolves ✓ |
| Duplicate element IDs | **0** ✓ |
| `<h1>` per page | Exactly **1** each ✓ |
| Images missing `alt` | **0** ✓ |
| `<html lang>` / `<title>` / meta description | Present on **every** page ✓ |
| Contact-form JS wiring (`contactForm/formFields/formDone/submitBtn`) | Fully wired ✓ |
| Scroll-spy target sections | All present ✓ |
| Orphan references to deleted `css/`·`js/` bundle | **None** ✓ |
| **Google Maps embed** | ⚠️ Contains a **placeholder ID** (`0x…1234567890`) — verify it points to the real address |
| Open Graph / Twitter Card meta | ⚠️ **Absent on all pages** |
| `theme-color` meta / web manifest | ⚠️ Absent |
| Browser-support lint (OKLCH, `backdrop-filter`, inline styles) | Non-blocking; OKLCH unsupported on Chrome <111 with no fallback (rare now) |

**No functional/JS errors, no dead links, no broken markup.** The two ⚠️ correctness items are the map placeholder and missing social/meta tags.

## 5. Performance — Applied Optimizations ✅

The biggest defect was **massively oversized images** (a 650 KB logo loaded on every page). Re-encoded at display-appropriate size + palette compression, no visible quality change:

| File | Before | After | Saving |
|---|---|---|---|
| `assets/ongoti-logo.png` (every page) | 650 KB | **18 KB** | −97% |
| `compliance/ongoti-logo.png` | 650 KB | **18 KB** | −97% |
| `assets/favicon.png` | 55 KB | **3 KB** | −95% |
| `assets/hero-image.jpg` | 308 KB | **136 KB** | −56% |
| **Total served images** | **1663 KB** | **175 KB** | **−89%** |

Homepage transfer (HTML + own images) now **~293 KB** (was ~1.1 MB). Expected Lighthouse Performance jump on mobile, especially LCP.

## 6. Website Advancements

### Applied this pass ✅
- **R0 Image optimization** — 89% smaller (above).
- **R1 `robots.txt`** — added, references the sitemap, disallows `/contact.php`.
- **R2 `sitemap.xml`** — added (13 URLs); submit in Google Search Console.
- **R3 Branded `404.html`** — replaces the soft-404 (`404 → index.html`) with a real 404-status page; `.htaccess` updated.

### Recommended — Priority 1 (SEO/visibility, low effort)
- **R4 Fix the Google Map embed.** The `pb=` string carries a placeholder place-ID. Regenerate the embed from Google Maps for *2798 Drumcastle Drive, Newlands West, Durban* so it shows the correct pin.
- **R5 Add Open Graph + Twitter Card meta** so shared links show a title/description/image. Ready to paste into each `<head>`:
  ```html
  <meta property="og:type" content="website" />
  <meta property="og:title" content="Ongoti Tech Solutions — ICT Solutions Provider" />
  <meta property="og:description" content="Software, data & digital transformation across South Africa since 2011." />
  <meta property="og:url" content="https://www.ongotitech.co.za/" />
  <meta property="og:image" content="https://www.ongotitech.co.za/assets/og-cover.jpg" />
  <meta name="twitter:card" content="summary_large_image" />
  ```
  (Create a 1200×630 `assets/og-cover.jpg`.)
- **R6 Add JSON-LD structured data** (`Organization` + `LocalBusiness`) to `index.html` — strong for local/Durban search and Google rich results (name, logo, address, phone, `sameAs` LinkedIn, opening hours).

### Recommended — Priority 2 (performance + privacy + polish)
- **R7 Self-host fonts & images.** Serve the WOFF2 fonts and replace the 4 hotlinked **Pexels** images with owned/licensed local files. Removes offshore third-party calls (faster + POPIA privacy — see security report OTS-08/13).
- **R8 Prevent layout shift (CLS):** add explicit `width`/`height` (or `aspect-ratio`) to `<img>` tags; keep `loading="lazy"` on below-the-fold images.
- **R9 `theme-color` meta + `site.webmanifest`** for mobile browser-chrome color and an installable (PWA-lite) experience.

### Recommended — Priority 3 (maintainability / product)
- **R10 Extract shared CSS.** The design-token + component CSS is duplicated inline in `index/project-detail/careers/404`. Move it to `assets/ongoti.css` (cached once) — smaller pages, single source of truth.
- **R11 Contact-form UX/a11y:** replace `alert()` error handling with an inline `aria-live` status region; the success state is already good.
- **R12 Case-studies routing:** `project-detail.html` is a reusable template but nothing links to it yet — wire the homepage case-study cards to per-project pages (or a `/case-studies/` index).
- **R13 Put the project under Git** + optional CI (HTML validate / Lighthouse budget / image-size check) so regressions like the 650 KB logo can't recur.
- **R14 Privacy-friendly analytics** (e.g., Plausible/Umami) if traffic insight is wanted — avoids Google Analytics' POPIA/cookie overhead.
- **R15 Housekeeping:** `assets/ongoti-logo-source.png` (859 KB backup) sits in the deploy directory though nothing references it — keep it out of the docroot or remove before upload.

## 7. Cross-reference — Security & Compliance

Header/HSTS/DMARC/POPIA items are tracked in **`SECURITY_AUDIT_REPORT.md`**. The highest-impact overlap with this report: **self-hosting fonts/images (R7)** improves both performance *and* visitor privacy, and **deploying the hardened `.htaccess`** delivers the security headers *and* the `Options -Indexes`/caching benefits.

## 8. Summary Scorecard

| Dimension | Status |
|---|---|
| Correctness / errors | ✅ Clean (2 minor: map placeholder, meta tags) |
| Performance | ✅ Greatly improved (−89% images); R7/R8 remain |
| SEO | 🟡 Good base + sitemap/robots added; add OG + JSON-LD (R5/R6) |
| Accessibility | ✅ Solid (alt/lang/labels/headings); R11 polish |
| Maintainability | 🟡 Lean but CSS duplicated (R10); no Git (R13) |
| Security/Privacy | 🟡 See security report (deploy `.htaccess` + DMARC) |

**Overall:** a well-built, lean site now free of its main performance defect and missing SEO infrastructure. The remaining advancements are incremental — none are blocking.
