# Web Application Security Audit — ongotitech.co.za

**Classification:** CONFIDENTIAL — for Ongoti Tech Solutions internal use
**Target:** https://www.ongotitech.co.za and the source code in this workspace
**Assessment mode:** **Mode A — Source-available** (full static + configuration review) with **passive** live reconnaissance
**Assessor:** Automated Web Application Security Auditor (Claude Code)
**Assessment date:** 2026-07-24 (start ~11:55 UTC, per live `Date` header)
**Authorization:** Declared authorized by the site owner (Ongoti Tech Solutions). *Authorization reference to be recorded by the owner.* All active/intrusive exploitation was intentionally **not performed** — see scope below.

---

## Scope, Methodology & Limitations

**In scope:** the website codebase in this workspace (static HTML/CSS/JS + one PHP endpoint), the `.htaccess` configuration, and passive assessment of the live host, TLS, HTTP headers and DNS/email-authentication for the owned domain `ongotitech.co.za`.

**Methodology / standards:** OWASP Top 10 (2021/2025), OWASP Testing Guide v4.2, CWE, CVSS v3.1, NIST CSF 2.0, ISO 27001:2022 Annex A.8, CIS/Mozilla TLS guidance, and **POPIA** (Protection of Personal Information Act, South Africa) as the governing privacy law.

**What was performed**
- Full static source review (source→sink taint analysis, secrets sweep, dependency review).
- Configuration/hosting review (`.htaccess`, headers, TLS, DNS email-auth).
- Passive live recon: HTTP header retrieval, TLS protocol/cert inspection, DNS-over-HTTPS lookups, and read-only path-exposure checks (HEAD/GET).

**What was NOT performed (and why)**
- **Active/dynamic exploitation (Phase 4)** — injection fuzzing, XSS PoC submission, forced browsing, authenticated attacks, and any form-abuse traffic — was **not performed**. This requires live attack traffic against the production host; it is marked *"Not performed — static/passive analysis substituted."* For a static site with one mail endpoint, the code+config review below already covers the realistic attack surface. If live validation is required, it should be scheduled as a separate, explicitly-authorized penetration test.

> **Important — live vs. repo drift:** The production site is currently an **earlier snapshot** than this workspace. The live homepage matches an earlier `index.html`, but `project-detail.html` and today's `assets/` are not yet deployed, and the live responses **do not carry the hardened `.htaccess` headers**. Several findings below are already **remediated in the repository and simply need to be uploaded** to production.

---

## Executive Summary

**Overall security posture — current live site: 76 / 100 (MEDIUM risk).**
**Projected after deploying the remediations already applied in this repo: ~88 / 100.**

Ongoti Tech's website is a low-complexity static marketing site with a single PHP contact-form handler. That small attack surface is a strength: there is **no database, no authentication/login, no client portal, no file upload, and no user-generated content rendered into the page** — which eliminates whole classes of high-severity risk (SQL injection, IDOR, account takeover, stored XSS). TLS is correctly configured (modern protocols only, valid certificate, HTTP→HTTPS redirect).

The residual risk is concentrated in three areas: **(1) hardening the mail form against spam/abuse and header injection** (now remediated in-repo), **(2) HTTP security headers and HSTS that are not yet live**, and **(3) email-authentication (DMARC) that would let attackers spoof the `ongotitech.co.za` domain in phishing** — a reputational and customer-trust risk rather than a direct compromise of the site.

From a **POPIA** standpoint, the site does process personal information (names, emails, phone numbers, free-text messages via the contact form) and already publishes a substantial compliance/legal section (privacy policy, PAIA, Information Officer, ISPA membership). The main gaps are a missing cross-border-transfer disclosure, no privacy-notice link at the point of collection (the contact form), and third-party embeds (Google Fonts/Maps, Pexels images) that leak visitor IPs offshore without notice.

**Findings by severity:** Critical 0 · High 0 · **Medium 4** · **Low 8** · Informational 4

**Top 3 business risks**
1. **Domain spoofing / phishing** — no DMARC means anyone can send mail *as* `@ongotitech.co.za`, risking customer fraud and brand damage.
2. **Contact form abuse** — an unauthenticated public mail endpoint is a spam/relay magnet and, if weakly coded, an email-header-injection vector (remediated this assessment).
3. **Missing security headers** in production — leaves clickjacking, MIME-sniffing and content-injection mitigations off until the new `.htaccess` is deployed.

**Top 3 recommendations**
1. Publish a **DMARC** record (start `p=none`, move to `p=quarantine`), tighten **SPF to `-all`**, and confirm **DKIM** with the mail provider.
2. **Deploy the hardened `.htaccess`** (CSP, security headers, `Options -Indexes`) and enable **HSTS** now that HTTPS is live.
3. **Deploy the hardened `contact.php`** and add a privacy-notice link at the contact form.

---

## Step 0 — Recon Summary

| Attribute | Finding |
|---|---|
| Platform / stack | **Custom static site** — hand-authored HTML5, inline CSS (design tokens/OKLCH), vanilla JS. **No CMS** (no WordPress/`wp-*`, no framework). One server-side file: `contact.php` (PHP `mail()`). |
| Web server | **LiteSpeed** (typical cPanel). Version not disclosed. HTTP/3 (`alt-svc`) advertised. |
| Pages | `index.html` (home), `project-detail.html`, `careers.html`, `compliance/` (10 legal pages + hub). |
| Input surfaces | **One** — the homepage contact form (`fn, ln, em, ph, svc, hear, msg` + `website` honeypot) → `POST contact.php`. No search, login, comments, or upload. |
| Third-party integrations | Google Fonts (CSS+fonts), Google Maps `<iframe>` embed, **Pexels** hotlinked images (4), ISPA links/badge. No analytics, chat, or payment SDKs observed. |
| Authentication | **None** — no login/admin/portal in scope. |
| Data storage | **None on-site** — form data is emailed, not stored in a DB. |
| TLS | Let's Encrypt cert (valid Jul 3 → Oct 1 2026); TLS 1.2 + 1.3 only (1.0/1.1 disabled). |
| DNS email-auth | SPF present (`~all`); **DMARC absent**; DKIM unconfirmed. MX → `mx1.tld-mx.com`. |

**Personal information processed (POPIA-relevant):** first/last name, email, phone, "how did you hear", and free-text message — submitted via the contact form and delivered to `info@ongotitech.co.za`.

---

## Phase 1 — Attack Surface Map

| URL / Endpoint | Method | Auth? | Input surface | Notes |
|---|---|---|---|---|
| `/` (`index.html`) | GET | No | Contact form | Only dynamic input path on the site |
| `/contact.php` | POST | No | `fn,ln,em,ph,svc,hear,msg,website` | Sends email via `mail()`; returns JSON. **Primary risk target.** |
| `/project-detail.html` | GET | No | — | Static |
| `/careers.html` | GET | No | — | Static; `mailto:` only |
| `/compliance/*` | GET | No | — | Static legal pages |

**Data flow (contact form):** Browser (`fetch` `multipart/form-data`) → `contact.php` (validate → build email → `mail()`) → mailbox `info@ongotitech.co.za`. No persistence, no third-party CRM.

**Top 5 areas investigated deeply:** (1) `contact.php` mail handling, (2) client-side DOM sinks / XSS, (3) HTTP security headers & CSP, (4) TLS + HTTPS enforcement, (5) DNS email-authentication.

---

## Phase 2 — Static Code Analysis (Results)

| Category (CWE) | Result |
|---|---|
| SQL / NoSQL / LDAP injection (89/943/90) | **No findings** — no database or query layer exists. |
| Command injection (78) | **No findings** — no shell/`exec`/`system` calls. |
| XSS — reflected/stored/DOM (79) | **No findings.** Only `innerHTML` writes are static button labels (`'Sending…'`, restore). The server JSON response is surfaced via `alert(data.error)`, **not** injected as HTML. No user data reaches a DOM HTML sink. |
| Auth / session (287/384/613) | **N/A** — no authentication anywhere in scope. |
| Access control / IDOR (862/863/639) | **N/A** — no object references or protected resources. |
| Crypto / secrets (327/798) | **No findings** — secrets sweep found no passwords/API keys/tokens; no `.env`, `.git`, `.sql`, `.bak` in the tree. |
| Deserialization / SSRF / XXE / upload (502/918/611/434) | **N/A** — no such features. |
| Email header injection / form abuse (93/799) | **Findings — see OTS-04 (remediated).** |
| Dependency vulnerabilities | **N/A** — zero third-party runtime dependencies (no `package.json`/`composer.json`; no bundled JS libraries after the legacy jQuery/Bootstrap bundle was removed). |

---

## Technical Findings (severity-descending)

### OTS-01 — Missing HTTP security headers in production · **MEDIUM** (remediated in repo, pending deploy)
- **CVSS v3.1:** 5.3 (AV:N/AC:L/PR:N/UI:R/S:U/C:L/I:L/A:N) · **CWE-693 / CWE-1021 / CWE-16**
- **Evidence:** live `curl -sSI https://www.ongotitech.co.za` returns only `X-XSS-Protection: 1; mode=block` — **no** `Content-Security-Policy`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, or `Permissions-Policy`.
- **Impact:** clickjacking, MIME-sniffing, and content-injection mitigations are absent; no CSP defence-in-depth.
- **Remediation:** **Done in repo** — [`.htaccess`](.htaccess) now sets `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, and a scoped `Content-Security-Policy`. **Action: upload the new `.htaccess`** and verify headers on the live response.

### OTS-02 — No DMARC record (domain spoofing) · **MEDIUM**
- **CVSS v3.1:** 5.3 (AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:L/A:N) · **CWE-290**
- **Evidence:** DNS-over-HTTPS lookup of `_dmarc.ongotitech.co.za` returns **no `v=DMARC1` policy**. SPF exists but ends in `~all` (softfail).
- **Impact:** attackers can spoof `@ongotitech.co.za` in phishing to customers/staff; without DMARC, receivers have no owner policy to reject/quarantine forgeries.
- **Remediation:** publish a DMARC TXT record (monitor first, then enforce):
  ```
  _dmarc.ongotitech.co.za  TXT  "v=DMARC1; p=none; rua=mailto:dmarc@ongotitech.co.za; fo=1; adkim=s; aspf=s"
  ```
  After 2–4 weeks of clean reports, move `p=none` → `p=quarantine` → `p=reject`. See OTS-05/06 for SPF/DKIM.

### OTS-03 — HSTS not enforced · **MEDIUM**
- **CVSS v3.1:** 4.8 (AV:N/AC:H/PR:N/UI:R/S:U/C:L/I:L/A:N) · **CWE-319**
- **Evidence:** HTTPS response contains **no `Strict-Transport-Security`** header (though HTTP→HTTPS 301 redirect is active).
- **Impact:** a first, pre-redirect request over HTTP is exposed to SSL-strip / MITM on hostile networks.
- **Remediation:** now that a valid cert is live, enable HSTS (already staged, commented, in [`.htaccess`](.htaccess)):
  ```apache
  Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
  ```
  Verify site-wide HTTPS works, then add `; preload` and submit to hstspreload.org.

### OTS-04 — Contact-form abuse & mail-handler hardening · **MEDIUM** (REMEDIATED this assessment)
- **CVSS v3.1 (pre-fix):** 6.1 (AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:L/A:L) · **CWE-93 (Email Header Injection), CWE-799 (Improper Control of Interaction Frequency), CWE-352, CWE-400, CWE-644, CWE-200**
- **Evidence / weaknesses (original `contact.php`):** sender domain derived from the attacker-controllable `Host` header; CR/LF only *stripped* (not rejected); no rate limiting (honeypot only); no per-field length caps; no same-origin/CSRF check; `X-Mailer` leaked the PHP version.
- **Impact:** the public endpoint could be driven for spam, its notification email spoofed, or abused for header injection on a misconfigured host.
- **Remediation — DONE** in [`contact.php`](contact.php):
  - Sender domain **hard-coded** (`$MAIL_DOMAIN`), never from `Host`. `[CWE-644]`
  - Header-bound fields (`fn/ln/em`) are **rejected** if they contain CR/LF/NUL. `[CWE-93]`
  - **Per-IP rate limiting** (5/hour, file-based sliding window). `[CWE-799]`
  - **Per-field length caps**; subject MIME-encoded; reply name via `mb_encode_mimeheader`. `[CWE-400]`
  - **Same-origin** `Origin`/`Referer` check. `[CWE-352]`
  - `display_errors` off; static `X-Mailer`; `X-Content-Type-Options`/`no-store` on the response. `[CWE-200]`
  - Honeypot retained.
- **Residual:** `mail()` has no cryptographic anti-automation; if spam persists, add a CAPTCHA (hCaptcha/Cloudflare Turnstile) or move to authenticated SMTP. Consider validating `mbstring` availability on the host.

### OTS-05 — SPF uses `~all` (softfail) · **LOW**
- **CWE-290.** Evidence: `v=spf1 +a +mx include:_spf.tld-mx.com ~all`. Once all legitimate senders are confirmed, change `~all` → `-all` (hardfail) for stronger anti-spoofing. Review the broad `+a +mx`.

### OTS-06 — DKIM not confirmed · **LOW**
- **CWE-347.** Standard selectors (`selector1/2`, `google`, `default`) returned no DKIM key. Confirm/enable DKIM signing with the mail provider (`tld-mx.com`) and publish the selector; DKIM is required for effective DMARC alignment.

### OTS-07 — Legacy `X-XSS-Protection` header · **LOW**
- **CWE-1021.** Live responses send `X-XSS-Protection: 1; mode=block`. This legacy header is deprecated and, in `mode=block`, has caused information-leak side effects in older browsers. Modern guidance: rely on CSP and set `X-XSS-Protection: 0` (or remove). The new `.htaccess` supersedes it with CSP; explicitly neutralise the legacy value:
  ```apache
  Header set X-XSS-Protection "0"
  ```

### OTS-08 — Third-party data leakage to offshore services · **LOW** (POPIA-relevant)
- **CWE-359 / privacy.** Evidence: Google Fonts (`fonts.googleapis.com`, `fonts.gstatic.com`), Google Maps `<iframe>` (`index.html:2533`), and 4 hotlinked Pexels images (`index.html:924/992/1006/1020`). Each discloses the visitor's IP/user-agent to a third party (mostly offshore) on page load, without notice or consent.
- **Remediation:** self-host fonts (download the WOFF2 and serve locally — also removes an external dependency); lazy-load the map behind a click-to-load consent gate; self-host licensed images (see OTS-13). Disclose remaining third parties in the privacy policy.

### OTS-09 — CSP weakened by inline scripts/handlers · **LOW**
- **CWE-1188.** The pages carry inline `<script>` blocks and inline `onerror=` handlers (`compliance/*.html`), so the deployed CSP must permit `script-src 'unsafe-inline'`, which materially weakens CSP's XSS protection. Because no user data reaches a script/HTML sink, current exploitability is low.
- **Remediation:** externalise inline JS into `.js` files and the `onerror` handlers into a small shared script, then drop `'unsafe-inline'` from `script-src` and adopt a per-response nonce (or hashes).

### OTS-10 — Insecure `http://` outbound link · **LOW**
- **CWE-319.** `compliance/paia.html:138` links to `http://www.acts.co.za/...`. Clicking it is MITM-exposed. Change to `https://` (or the official Information Regulator / gov.za HTTPS source).

### OTS-11 — Google Maps iframe lacks `sandbox` · **LOW**
- **CWE-1021.** The embed sets `referrerpolicy` (good) but no `sandbox`/`allow` allowlist. Add a least-privilege `sandbox="allow-scripts allow-same-origin allow-popups"` and restrict `allow=`.

### OTS-12 — POPIA disclosure gaps · **LOW** (compliance)
- No **cross-border transfer** disclosure (POPIA §72) despite offshore embeds/mail routing; the **contact form has no privacy-notice link/consent statement** at the point of collection (POPIA openness); the **privacy policy does not name POPIA** explicitly (it is referenced in `paia.html`/`protection-of-minors.html`). See Phase 5.

### OTS-13 — Pexels placeholder images (licensing + supply chain) · **INFORMATIONAL**
- Four production images are hotlinked from Pexels. Replace with owned/licensed, self-hosted assets to control licensing, availability, and visitor privacy.

### OTS-14 — Web-server technology disclosure · **INFORMATIONAL**
- `Server: LiteSpeed` is exposed (no version). Low value to an attacker; optionally suppress the token at the server level.

### OTS-15 — No CAPTCHA / anti-automation on the form · **INFORMATIONAL**
- Mitigated by the honeypot + new per-IP rate limiting. Add CAPTCHA only if spam volume warrants it.

### OTS-16 — Backup asset in repository · **INFORMATIONAL**
- `assets/ongoti-logo-source.png` (original artwork backup) is in the tree (not on live — `404`). Not sensitive; keep out of the deployed docroot or remove before upload if not needed.

---

## Phase 5 — POPIA Compliance Gap Assessment

Legend: **PASS** / **PARTIAL** / **FAIL** / **N/A**

| # | POPIA Condition | Status | Evidence / Notes |
|---|---|---|---|
| 1 | **Accountability** (responsible party / Information Officer) | **PASS** | Information Officer & Information Regulator named in `compliance/paia.html`; ISPA membership disclosed. |
| 2 | **Processing limitation** (lawful, minimal, consent) | **PARTIAL** | Contact form collects only reasonable fields, but has **no consent/privacy notice at collection**. (OTS-12) |
| 3 | **Purpose specification** (stated purpose, bounded retention) | **PARTIAL** | Privacy policy mentions retention; purpose not stated at the form itself. |
| 4 | **Further processing limitation** | **PASS** | No secondary use / CRM / marketing pipeline observed. |
| 5 | **Information quality** | **N/A** | No stored account data to keep accurate; correction addressed in privacy policy. |
| 6 | **Openness** (privacy notice / PAIA manual) | **PARTIAL** | Privacy policy + PAIA page exist; **no cross-border disclosure**, POPIA not named in the privacy policy, no notice at the form. (OTS-12) |
| 7 | **Security safeguards** (§19) | **PARTIAL** | Strong: TLS 1.2/1.3, HTTPS redirect, no data-at-rest store, hardened form. Gaps: security headers/HSTS not live (OTS-01/03), DMARC (OTS-02). |
| 8 | **Data subject participation** (access/correction/deletion) | **PARTIAL** | "Right to"/correction language present in privacy policy; **erasure/deletion not explicit**, no clear request channel at collection. |
| — | **Cross-border transfer** (§72) | **FAIL** | Offshore third-party embeds/images and mail routing not disclosed. |
| — | **Cookie / tracking consent** | **PARTIAL** | Site sets no first-party tracking cookies, but Google Maps/Fonts may set third-party cookies without a consent banner. |
| — | **Marketing consent / unsubscribe** | **N/A** | No newsletter/marketing signup on the site. |

**Best-practice overlay:** NIST CSF 2.0 — *Protect* (headers/HSTS/email-auth) and *Identify* (third-party inventory) are the weak functions; *Govern/Detect/Respond/Recover* are largely out of scope for a brochure site. ISO 27001:2022 A.8.23 (web filtering), A.8.24 (crypto — met), A.8.9 (config management — improve via the hardened `.htaccess`). PCI DSS and SOC 2: **N/A** (no card processing, no SaaS customer data).

---

## Risk Prioritization Matrix

| Priority | Finding | Severity | Impact | Effort | Action |
|---|---|---|---|---|---|
| 1 | OTS-02 DMARC missing | MEDIUM | Brand/phishing | Low | Publish DMARC TXT (monitor→enforce) |
| 2 | OTS-01 Security headers not live | MEDIUM | Injection/clickjacking | Low | Deploy hardened `.htaccess` |
| 3 | OTS-03 HSTS | MEDIUM | MITM/SSL-strip | Low | Enable HSTS header |
| 4 | OTS-04 Form hardening | MEDIUM | Spam/spoofing | — | **Done** — deploy `contact.php` |
| 5 | OTS-05/06 SPF/DKIM | LOW | Spoofing | Low | `-all`; enable/verify DKIM |
| 6 | OTS-08 Third-party leakage | LOW | Privacy/POPIA | Med | Self-host fonts/images; click-to-load map |
| 7 | OTS-12 POPIA disclosures | LOW | Compliance | Low | Add notice/link, cross-border text |
| 8 | OTS-07/09/10/11 | LOW | Hardening | Low–Med | Headers/CSP/link/iframe fixes |

---

## Executive Action Plan

**0–30 days (quick wins, high ROI)**
1. Upload the hardened **`.htaccess`** (OTS-01) and **`contact.php`** (OTS-04); verify live headers.
2. Publish **DMARC** `p=none` and tighten **SPF → `-all`**; confirm **DKIM** (OTS-02/05/06).
3. Enable **HSTS** (OTS-03); neutralise legacy `X-XSS-Protection` (OTS-07).
4. Add a **privacy-notice link + short consent line** at the contact form (OTS-12).
*Expected risk reduction: ~70% of current exposure.*

**30–90 days**
5. Self-host **fonts and images**; add a click-to-load consent gate for the **map** (OTS-08/13).
6. Add **cross-border-transfer** and explicit **POPIA/data-subject-rights** wording to the privacy policy (OTS-12).
7. Externalise inline JS/handlers and remove `'unsafe-inline'` from `script-src` via nonce/hash (OTS-09).
8. Move DMARC to **`p=quarantine`** after reviewing aggregate reports.

**90–365 days**
9. Add CAPTCHA only if spam warrants (OTS-15); consider authenticated SMTP for deliverability.
10. Establish a light patch/review cadence and a documented breach-response contact (POPIA §22 readiness); move DMARC to **`p=reject`**.

---

## Appendices

**A. Tools used:** `curl` (headers/paths), `openssl s_client`/`x509` (TLS), Google DNS-over-HTTPS `dns.google/resolve` (SPF/DKIM/DMARC/MX), `grep`/`find` static analysis, manual source review. No active scanners or exploit tooling were run against the host.

**B. Endpoint inventory:** `/`, `/project-detail.html`, `/careers.html`, `/compliance/` + 10 sub-pages, `/contact.php` (POST). See Phase 1.

**C. Dependency / plugin vulnerabilities:** none — the site ships **zero third-party runtime libraries** (legacy jQuery/Bootstrap/Magnific bundle was removed) and has **no package manifest**.

**D. Selected raw evidence**
```
# Live HTTPS headers (security headers absent)
HTTP/1.1 200 OK · Server: LiteSpeed · X-XSS-Protection: 1; mode=block
(no CSP / X-Content-Type-Options / X-Frame-Options / Referrer-Policy / HSTS)

# HTTP -> HTTPS
301 -> https://www.ongotitech.co.za/

# TLS
issuer=Let's Encrypt · subject=CN=www.ongotitech.co.za · notAfter=Oct 1 2026
tls1: no · tls1_1: no · tls1_2: yes · tls1_3: yes

# DNS
SPF   : v=spf1 +a +mx include:_spf.tld-mx.com ~all
DMARC : (no v=DMARC1 record)
MX    : 10 mx1.tld-mx.com
DKIM  : selector1/2/google absent (unconfirmed)

# Path exposure (passive)
/.git/HEAD 403 · /.env 404 · /.htaccess 403 · /contact.php 405(GET) · /server-status 404
```

**E. Remediations applied during this assessment (in-repo, pending deploy):**
- `contact.php` — full mail-handler hardening (OTS-04).
- `.htaccess` — `Options -Indexes`, CSP, `Permissions-Policy`, `X-Pingback` unset, staged HSTS (OTS-01, partial OTS-03/07).

---
*End of report. This assessment reflects the code and configuration as of 2026-07-24 and the live site's then-current responses. Re-test after deploying the remediations, and schedule an authorized dynamic/penetration test if live-exploitation validation is required.*
