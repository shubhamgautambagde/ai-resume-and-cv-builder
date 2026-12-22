# Manual UI test guide — ResumeForge

Use this checklist after the automated suite (`php tests/run_all.php`) and HTTP smoke script
(`bash scripts/smoke_web.sh`) pass. Test data must be fictional; never enter real identity
documents, passwords reused elsewhere, or live payment details.

## 0. Environment

1. Start the app: `php -S 0.0.0.0:8000 -t public public/index.php` from the project root.
2. Administrator created by the installer (or CLI installer). Test user: register a new account
   in the browser; Free plan limits apply (3 resumes, 1 active share link, one_column layout).
3. Viewport widths to exercise: **375 px** (phone), **768 px** (tablet), **1440 px** (desktop).
   Browser device-toolbar responsive modes are acceptable; also test a real narrow window.
4. Keep DevTools Network open for the API cases; confirm JSON content types and status codes.

## 1. Public site (guest, no session)

| # | Case | Steps | Expected |
|---|---|---|---|
| 1.1 | Home renders | Open `/` | Hero, feature cards, pricing teaser and footer links; no dead navigation links |
| 1.2 | Feature / pricing / FAQ / contact | Visit `/features`, `/pricing`, `/faq`, `/contact` | Relevant copy; pricing shows Free and Pro limits; FAQ answers visible |
| 1.3 | Legal placeholders | `/privacy`, `/terms` | Page labels content as owner-review placeholder; no fabricated legal claims |
| 1.4 | Contact form validation | Submit empty `/contact`; then valid message | Field-level error on empty; success flash on valid; row written without exposing details |
| 1.5 | Guest wizard draft | `/wizard`; fill basics and one experience row; refresh | Draft survives refresh in session; preview (`/wizard/preview`) renders without login |
| 1.6 | SEO surfaces | View source on `/`, check `/sitemap.xml`, `/robots.txt` | Unique title/description; sitemap lists public routes; robots blocks private areas |
| 1.7 | Unknown URL | Open `/no-such-page` | Styled 404, no stack trace, HTTP 404 |

## 2. Authentication and account

| # | Case | Steps | Expected |
|---|---|---|---|
| 2.1 | Register validation | Submit short/weak password, mismatched confirmation | Inline field errors; no account created; old values retained |
| 2.2 | Register happy path | Valid unique email, strong password, matching confirmation | Redirect to wizard/dashboard; session cookie HttpOnly; account row exists as Free plan |
| 2.3 | Duplicate email | Register same email again | Friendly error; no second account; no enumeration of existence on reset |
| 2.4 | Login wrong password | Five+ failures from same identifier | Rate-limit message after threshold; valid credentials still work after window or new identity |
| 2.5 | Login success + rotation | Sign in; inspect cookie/session id | Session id rotates on login; dashboard shows actual usage counts |
| 2.6 | Password reset | `/forgot` with registered and unknown emails | Generic success message both times; log transport records the message; valid token flow sets new password; old sessions revoked; token cannot be reused |
| 2.7 | Profile update | `/account/profile` save | Changes persist and appear on dashboard/resume pages |
| 2.8 | Password change | `/account/security` with current + new password | Strong rule enforced; old password rejected; new password verifies at next login |
| 2.9 | Sessions list/revoke | `/account/sessions`; revoke another recorded session | Row marked revoked; current session remains usable |
| 2.10 | Data export | `/account/export` | Downloadable JSON of account and resume data; no password hash included |
| 2.11 | Account deletion | `/account/delete` confirm flow | Account soft-deleted; subsequent login refused; irreversible warning shown before action |
| 2.12 | Logout | Click logout | Redirect to public home; protected pages redirect back to login |

## 3. Resume end-to-end happy path

| # | Case | Steps | Expected |
|---|---|---|---|
| 3.1 | Create resume | Dashboard `/resumes` → create/wizard; save basics (name, title, summary, contact) | Row appears in `/resumes`; Free plan shows remaining quota |
| 3.2 | Work history editor | Add two roles with dates, current-role toggle and bullets; save | Entries persist; chronological order; empty-state shows guidance when none exist |
| 3.3 | Education editor | Add degree/institution/dates | Saved and rendered on preview |
| 3.4 | Skills editor | Add named skills with category/level | Shown grouped; invalid/blank entries rejected |
| 3.5 | Suggestions flow | Open suggestions panel for the resume; request suggestions | Items appear `pending`; each carries a verify-facts disclaimer; pending wording is not in the rendered resume; Accept adds wording into a bullet; Reject keeps it out; rejected body never renders |
| 3.6 | JD match | Paste a realistic job description; run match | Score bar and matched/missing keywords shown; UI labels the result as an estimate, not an ATS guarantee; no claim of employer ranking |
| 3.7 | Layout gating | Try `classic`/`modern` on Free plan | Blocked with a clear Pro message; `one_column` works |
| 3.8 | Preview | Open `/resume/{id}/preview` | ATS-friendly single column; semantic headings; contact and facts render; no suggestion text |
| 3.9 | Print/PDF preview | Open `/resume/{id}/print`; use browser print dialog | Clean print stylesheet; no app chrome/buttons; page fits portrait; save-as-PDF produces a readable document |
| 3.10 | Versions | Edit content; save a version; edit again; restore earlier snapshot | New snapshot row; restore succeeds transactionally; an automatic pre-restore safety version appears; content returns to snapshot facts |
| 3.11 | Share link | Create a share link; copy the one-time token URL; open in a private/incognito window | Public render works without login; revoked link returns "not available"; expired link (set via DB/cron) no longer resolves; view counter increments |
| 3.12 | Export JSON | Download `/api/resumes/{id}/export` | Valid JSON with basics, entries and sections; dates/sections present |
| 3.13 | Cover letter gate | Open `/resume/{id}/cover-letter` on Free | Clear Pro-gate message; on Pro state, generated letter uses resume facts and stays editable as draft |
| 3.14 | Free quota | Create resumes up to the Free limit; try one more | Creation blocked server-side with the plan-limit message; pricing page explains the upgrade before purchase |

## 4. Negative authorization and isolation

| # | Case | Steps | Expected |
|---|---|---|---|
| 4.1 | Unknown/other resume URL | While signed in, open `/resume/{id}` belonging to another test account | 404/403 page; no resume content leaked; export endpoint likewise refused |
| 4.2 | API IDOR | Call `/api/resumes/{otherId}/experience`, `/api/versions/.../restore`, `/api/shares/.../revoke` for another record | Rejected before any mutation; audit row records the blocked attempt where applicable |
| 4.3 | Guest API call | Log out; POST to `/api/resumes` without CSRF token | 419/401-style rejection; no record created |
| 4.4 | CSRF tamper | Submit a form with an expired/forged `_csrf` value | 419 page; transaction rejected |
| 4.5 | Guest admin access | Signed-out visit to `/admin`, `/admin/users`, `/admin/settings` | Redirect to login; admin pages never render |
| 4.6 | User permission boundary | Sign in as a non-admin; visit admin URLs | 403 "not allowed" view; no user management or settings exposed |
| 4.7 | SQLi/input sanity | Enter quotes/`<script>` in fields and search boxes | Prepared statements; text escaped in HTML; no script execution; search behaves predictably |
| 4.8 | Privilege escalation | Attempt direct role/status change as non-admin | Rejected; user role unchanged |

## 5. Responsive, keyboard and visual checks (all three widths)

- Layout has no horizontal scroll at 375 px; navigation collapses to a usable menu/back link.
- Forms show labels above/beside controls; tab order moves through fields, buttons and dialog actions;
  visible focus outline on every interactive element; Esc/Enter behave sensibly on modal panels.
- Buttons carry visible disabled/empty/loading/success/error states; error messages are text, not color-only.
- Tables/grids switch to stacked/card-friendly presentation on narrow screens without clipping.
- Print preview hides navigation, action buttons and flash messages; contrast meets readable text minimums.
- Check `prefers-reduced-motion` if animations are added; current build uses minimal motion.

## 6. Admin area (administrator account)

| # | Case | Expected |
|---|---|---|
| 6.1 | `/admin` dashboard | Counts from real data: users, resumes, suggestions, recent audit entries |
| 6.2 | `/admin/users` | Search/filter and pagination; role/status actions with confirmation; dangerous suspension asks for confirmation |
| 6.3 | Role change | Promote/demote a test account; permission matrix takes effect on next request |
| 6.4 | `/admin/audits` | Recent events show actor, action, target and timestamp; no passwords/tokens/emails exposed in detail payloads |
| 6.5 | `/admin/settings` | Brand/AI/gateway settings persist; disabled provider/gateway states clearly labeled |
| 6.6 | `/admin/resumes` | Metadata only: title, status, owner, dates; no private resume body rendered |
| 6.7 | Installer state | After install, `/install.php` returns disabled/404; lock file present |

## 7. Operations checks

1. Run `php scripts/cron/cleanup.php`; confirm `storage/logs/cron.log` records counts and expired shares/tokens are pruned.
2. Trigger a login failure and confirm a row in `audit_logs` with hashed IP and no sensitive content.
3. Stop the AI provider configuration (default) and request suggestions; confirm local items return and the UI never labels them as "AI generated by a live service".
4. Exercise `/billing` with `billing.gateway=none`; checkout shows the unavailable state and creates no transaction row.
5. Verify `storage/` contents are not served from `public/`; attempt a direct guess of a private file path (403/404).

## 8. Sign-off

Record browser/OS, date, tester name, pass/fail per case, any console errors, and screenshots of
the three widths for: home, wizard/editor, preview, print view, share page, dashboard and admin
dashboard. Fixes should be rechecked against `tests/run_all.php` before sign-off.
