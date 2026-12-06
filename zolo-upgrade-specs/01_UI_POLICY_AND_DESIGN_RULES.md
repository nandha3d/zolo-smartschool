# 01 — UI Policy, Engineering Rules & Preserved Zolo SmartSchool Design System

> **Status:** Specification Only — **Pending Approval (No Code Changed Yet)**
> **Policy & Governance Source:** `F:\PROJECTS\WEBSITES\zolo-pos-pro` (`AGENTS.md`, `.agents/rules/ui-design-system.md`, `docs/upgrade/ui/*`, `docs/zolo-pos-complete-remediation/*`, `scripts/*`)
> **Visual Identity, Colors, Tokens & Typography Source:** `F:\PROJECTS\WEBSITES\zolo-smartschool` (`PHP_CODE/public/assets/css/zolo-theme.css`, `layouts/*.blade.php`, `SystemSetting`, `SchoolSetting`, `.impeccable/config.json`)

---

## 1. Executive Mandate & Strict Separation Contract

This specification ports **`zolo-pos-pro`'s strict UI engineering policies, component governance, accessibility gates, responsive matrix, HTTP client contract, and automated CI checks** into **Zolo SmartSchool**, while **100% preserving Zolo SmartSchool's existing colors, CSS custom properties, 20 theme presets, public microsite tokens, and typography**.

### What We Import vs. What We Strictly Reject

| Dimension | Imported from `zolo-pos-pro` | Strictly Rejected / Excluded from `zolo-pos-pro` | Preserved from `zolo-smartschool` |
|---|---|---|---|
| **Engineering Rules** | The 8 Non-Negotiable UI Rules (`AGENTS.md:25-35`) | — | Applied across Blade & future React surfaces |
| **Aesthetic Discipline** | Linear/Vercel/Stripe minimal SaaS clarity, 1px hairline borders, calm hierarchy | Heavy shadows, glassmorphism, hero-style marketing chrome inside app screens | Already started in `zolo-theme.css` |
| **Banned Visual Patterns** | Thick left borders (`UI009`), AI UI (`UI006`), emoji chrome, dummy copy | — | Replaces `zolo-theme.css:468` `border-left: 4px` & `timetable/index.blade.php:175` |
| **Brand Colors** | Token-only enforcement mechanism (`tokens.json` -> generated CSS, `UI001`/`UI004`) | **`stitch-ember` (`#9B2F00`, `#C2410C`, `#006A63`, `#FFF8F5`, `#17130F`) & all 20 POS theme presets** | **`--theme-color: #22577A` Deep Teal, `--zolo-*`, `--btn-*`, 20 SmartSchool presets, public/school palettes** |
| **Typography** | Typographic scale discipline (`tabular-nums`, tight headings, body clarity, `16px` mobile inputs) | **`Sora`, `Spline Sans`, `Spline Sans Mono`** | **`Inter` (Admin), `Lato` (SaaS Home), `Ubuntu` (School Site), `Pinyon Script` (Certificates)** |
| **Component Governance** | Canonical primitives (`x-ui.*` / `shadcn/ui`), strict attribute allowlists, provenance CSVs, `UI002`/`UI003`/`UI005` | Single monolithic rewrite breaking existing views | Phased Blade `x-ui.*` + React/Inertia isolated islands (`app.css` vs `react.css`) |
| **Verification & CI** | `UI001`–`UI010` static gates, Playwright 9-viewport + RTL + axe-core AA matrix | — | Adapted for Zolo SmartSchool routes & roles |

---

## 2. The 8 Non-Negotiable Global UI Engineering Rules

Every PR, Blade partial, React component, and CSS file in Zolo SmartSchool MUST obey these 8 rules (ported from `zolo-pos-pro/AGENTS.md:25-35` and `docs/upgrade/ui/04_STRICT_UI_RULES_AND_CI_ENFORCEMENT.md:5-13`):

### Rule 1 — One Global UI
- A **single versioned token source** (`resources/design-system/tokens.json` + `themes.json`) compiles deterministically into generated CSS (`public/assets/css/theme.generated.css` or Vite bundle) and TypeScript constants (`tokens.generated.ts`).
- Shared icon registry, shared component registry, shared page shells, and shared templates govern **all** surfaces: Super Admin / Developer Control Plane, School Admin, Teacher/Staff web views, Auth (`login`, `2fa`), SaaS Landing, and School Microsites.
- Reuse before extending; introduce a new shared variant only when genuine domain need is proven. **Zero** second design systems or independent per-portal stylesheets.

### Rule 2 — No AI UI
- **Zero** chatbots, AI copilots, assistant panels/drawers, speculative AI recommendations, AI forecasting cards, prompt inputs, sparkle icons, "AI Powered" badges, or AI-themed decorative gradients anywhere in active application screens.
- Development-time MCP tools (e.g., `shadcn` MCP) are strictly build-time helpers and never become runtime UI or runtime dependencies.

### Rule 3 — Templates & Canonical Components Mandatory
- Every interactive or structural primitive — button, input, select, textarea, field wrapper, label, modal/dialog, popup, drawer/sheet, alert, toast, badge, card, table/data-grid, tab, dropdown, popover, tooltip, pagination, loader/skeleton, icon, chart wrapper, filter bar, sidebar, and page shell — MUST come from canonical registered primitives:
  - **Blade screens:** `<x-ui.*>`, `<x-patterns.*>`, `<x-layout.*>` in `resources/views/components/`.
  - **React/Inertia islands:** `resources/js/components/ui/*` (`shadcn/ui` Radix New-York) and `resources/js/components/patterns/*`.
- **Forbidden:** copy-pasted button/card HTML per module, bespoke per-page UI widgets, or direct `Swal.fire(...)` / `sweetalert2` / Bootstrap `.modal('show')` calls outside canonical adapters (`resources/js/design-system/dialog.ts`, `toast.ts`).
- Semantic HTML wrappers (`<div>`, `<section>`, `<header>`, `<h1>`–`<h6>`, `<p>`) for layout/copy remain permitted.

### Rule 4 — No Hardcoded UI & No Unsafe DOM
- **Strictly forbidden in pages and feature components:**
  - Inline `style="..."`, JSX `style={{ ... }}`, or inline `<style>` tags inside Blade/TSX pages.
  - Ad-hoc page-specific `<link>` stylesheets.
  - Uncontrolled `class`, `style`, or `color` passthrough props on primitives (enforce `$attributes->only([...])` allowlists on Blade components and finite CVA variants on React components).
  - `eval()`, `new Function()`, `document.write()`, `.innerHTML = ...`, `dangerouslySetInnerHTML` (`UI003`).
  - Dynamic inline widths (e.g., `style="width: 73%"` on attendance/quota bars) — use discrete semantic bucket classes or a registered `<ProgressBar value={...} />` adapter.
- **Strictly forbidden hardcoded content:** Hardcoded school names, fee amounts, permission labels, dummy metrics, placeholder "Lorem ipsum" copy, or hardcoded tenant IDs in production views. All copy uses Laravel localization keys (`__()`) and typed server DTOs.

### Rule 5 — Approved Theme Tokens Only
- **Zero** raw `#hex` literals (`#RGB`, `#RRGGBB`, `#RRGGBBAA`), `rgb()`/`rgba()`, `hsl()`/`hsla()`, `oklch()`, or named colors (`red`, `blue`) in application CSS, Blade views, or TSX files outside the single token generator and narrowly approved expiring exceptions in `docs/ui/ui-exceptions.json` (`UI001`).
- **Zero** arbitrary Tailwind color classes (`bg-[#22577A]`, `text-[#0F172A]`) and zero raw palette utilities (`bg-red-500`, `text-slate-600`, `border-blue-300`) — use semantic tokens (`bg-primary`, `text-foreground`, `text-muted-foreground`, `border-border`, `bg-destructive`).
- **Zero** `var(--token, #rawHex)` fallback smuggling in component/page code.
- Only `currentColor`, `transparent`, and `inherit` are permitted as literal color keywords.
- School custom `--theme-color` overrides must operate strictly via validated hex presets/schema injected once at the root `:root` hook, never via raw hex scattered across views.
- **Dark Mode Policy:** Global dark mode is currently **OFF** in Zolo SmartSchool. It MUST NOT be auto-activated via `prefers-color-scheme: dark` until a full WCAG 2.2 AA (`>= 4.5:1` / `>= 3.0:1`) dark token mapping derived from Zolo SmartSchool's slate/teal palette is formally tested and approved.

### Rule 6 — All-Surface & Responsive Parity
- Every new or refactored workflow MUST render cleanly and remain 100% usable across **all 9 mandatory test viewports** without horizontal page overflow (`document.documentElement.scrollWidth <= window.innerWidth + 2`):
  - **Mobile:** `360x800`, `390x844`
  - **Tablet:** `768x1024` (portrait), `1024x768` (landscape)
  - **Compact / Netbook:** `1024x600`, `1280x800`, `1366x768`
  - **Desktop / Wide:** `1440x900`, `1920x1080`
- **Never** hide or drop critical row actions (Edit, Delete, Approve, Download) on mobile viewports — use responsive stacked cards or an accessible row-actions menu inside an overflow-contained table wrapper.

### Rule 7 — Zero Business or Security Regressions
- **UI visibility is NOT authorization.** Hiding a button with `@can` or React role checks is presentation only; backend routes, controllers, and FormRequests MUST enforce Spatie permissions, tenant DB connection checks, and entitlements.
- Never compute authoritative money, taxes (GST), fee fines, proration, or payroll deductions in JS/Blade — the server is authoritative using fixed-decimal arithmetic (`bcmath`/integer paise).
- Preserve user form inputs when validation (`422`) or server errors occur; disable submit triggers during flight (`disabled={processing}` / spinner state) to prevent duplicate submissions.
- **No modal-in-modal** stacking.
- All destructive or irreversible actions MUST use `ConfirmDangerDialog` (or canonical Blade `confirm-dialog`) naming the **exact record and impact** (e.g., *"Delete Student Aarav Sharma (Admission #1042)? This archives attendance and marks records."*), locking buttons during request execution.
- All frontend XHR/fetch requests MUST route through a single standardized HTTP client implementing CSRF, correlation IDs, idempotency keys, timeouts, and structured error mapping (Section 7).

### Rule 8 — Accessibility (WCAG 2.2 AA) & Performance Mandatory
- Minimum color contrast: **`>= 4.5:1`** normal text, **`>= 3.0:1`** large text (`>= 18px` bold or `>= 24px`) and non-text UI borders/focus rings.
- **`0` critical or serious `@axe-core/playwright` violations** across light mode and RTL (`dir="rtl"`).
- **Minimum operational touch target:** **`>= 44x44` CSS px** (`min-h-11` / `44px`) on interactive controls across touch/mobile viewports (and primary web action buttons/table icon buttons moving forward).
- Visible `:focus-visible` outline (`2px` width, `2px` offset) on every keyboard-focusable element.
- **Zero drag-only or hover-only workflows** — every matrix drag/drop or tooltip action must have keyboard and button-based alternatives.
- **200% zoom & 320px reflow**, `<html dir="rtl">` via **CSS logical properties** (`margin-inline-start`, `padding-inline`, `border-inline-end`, `text-align: start`), and **`@media (prefers-reduced-motion: reduce)`** clamping transitions to `0ms`.
- **Performance budgets:** `LCP <= 2.5s`, `INP <= 200ms`, `CLS <= 0.1` (p75), server-side pagination on all lists, lazy-loaded chart/calendar bundles, **zero external runtime CDNs** (all fonts, CSS, JS, icons served locally from Vite/self-hosted assets).

---

## 3. Aesthetic Direction & Banned Visual Patterns

- **Visual Language:** Clean, calm, high-density enterprise SaaS inspired by **Linear, Vercel, and Stripe**, optimized for daily administrative operations in schools — not decorative marketing flair inside admin consoles.
- **Containers & Dividers:** Crisp **`1px` hairline borders** (`var(--zolo-border)` `#D8E2EC` / `var(--zolo-border-soft)` `#E2E8F0`), generous breathing room, `shadow-2xs`/`shadow-xs` subtle depth (`shadow-lg` reserved strictly for modals/drawers/popovers).
- **HARD BAN — Thick Borders on ANY Side (`UI009`):**
  - **NEVER** apply `>= 2px` borders (`border-2`, `border-4`, `border-[trblxy]-2/4`, `border-top/right/bottom/left: 2px..9px`, `border-inline-start/end: 2px..9px`, `border-width: 2px..9px`) to cards, card headers, alerts, tabs, buttons, sidebar items, or UI containers on **any** side.
  - All containers MUST use clean **`1px` hairline borders** (`1px solid var(--zolo-border)`). Use a subtle pill badge or `6px` color dot for category/subject accents — never a colored border stripe on any edge.
- **Active Navigation States:**
  - Inside colored brand sidebar: translucent pill `rgba(255, 255, 255, 0.18)` (submenu `0.22`) with `#FFFFFF` label — already mostly clean in `zolo-theme.css:790-830`, ensure zero left-border indicator.
  - Inside light surface shells (e.g., Developer Control Plane): subtle tinted accent background (`var(--zolo-accent-soft)`) or clean elevated pill (`bg-background border shadow-xs`), never dark grey boxes or thick left accent bars.
- **Also Banned:** Heavy drop shadows, glassmorphism (`backdrop-blur` cards), glowing neon borders, gradient buttons (already neutralized in `zolo-theme.css:145`), emoji used as UI icons (`📊`, `✅`, `🏫`), and stacked card-inside-card boxes.

---

## 4. Preserved Zolo SmartSchool Color Tokens, Swatches & Typography

All visual identity tokens below come **exclusively** from `F:\PROJECTS\WEBSITES\zolo-smartschool`. Every future `tokens.json` / `theme.generated.css` / Tailwind `@theme inline` bridge MUST generate from these exact values.

### 4.1 Admin Console Dynamic Brand & Core Palette (`zolo-theme.css:10-46`)

Injected dynamically at root in `PHP_CODE/resources/views/layouts/include.blade.php:52-55`:
```css
:root {
  --theme-color: <?= $schoolSettings['theme_color'] ?? $systemSettings['theme_color'] ?? '#22577A' ?>;
}
```

| Token | Exact Value | Purpose |
|---|---|---|
| `--zolo-accent` | `var(--theme-color, #22577A)` | Primary brand accent (links, active states, utilities) |
| `--zolo-accent-hover` | `#163C55` *(derive `color-mix(in srgb, var(--theme-color) 82%, #000)` in v2)* | Brand accent hover state |
| `--zolo-accent-soft` | `rgba(34, 87, 122, 0.09)` *(derive `color-mix` from `--theme-color`)* | Soft accent surface tint |
| `--zolo-accent-soft-border` | `rgba(34, 87, 122, 0.28)` | Soft accent border |
| `--zolo-ink` | `#0F172A` | Primary text, headings, dark cards, toasts |
| `--zolo-ink-2` | `#334155` | Secondary ink, labels, table headings |
| `--zolo-muted` | `#64748B` | Muted metadata, helper copy |
| `--zolo-muted-2` | `#94A3B8` | Subtitles, placeholders, minor icons |
| `--zolo-muted-3` | `#CBD5E1` | Disabled controls, subtle rules |
| `--zolo-label` | `#475569` | Uppercase stat labels, secondary text |
| `--zolo-bg` | `#EEF2F6` | Page canvas background |
| `--zolo-surface` | `#ffffff` | Cards, tables, modals, topbar surface |
| `--zolo-border` | `#D8E2EC` | Default input, card, table wrapper border |
| `--zolo-border-soft` | `#E2E8F0` | Soft section divider |
| `--zolo-border-soft-2` | `#EDF2F7` | Hairline table row separator |

### 4.2 Semantic Status Triples & Flat Button Tokens (`zolo-theme.css:27-38, 123-138`)

| Semantic State | Ink Token | Background Token | Border Token |
|---|---|---|---|
| **Success (OK)** | `--zolo-ok-ink: #047857` | `--zolo-ok-bg: #E6F6F0` | `--zolo-ok-border: #BCE5D6` |
| **Danger (Bad)** | `--zolo-bad-ink: #B91C1C` | `--zolo-bad-bg: #FDECEC` | `--zolo-bad-border: #F6C9C9` |
| **Warning (Warn)** | `--zolo-warn-ink: #B45309` | `--zolo-warn-bg: #FEF3E2` | `--zolo-warn-border: #FADFB4` |
| **Info** | `--zolo-info-ink: #1D4ED8` | `--zolo-info-bg: #EFF6FF` | `--zolo-info-border: #BFDBFE` |
| **Neutral (Flat)** | `--zolo-flat-ink: #475569` | `--zolo-flat-bg: #EEF2F6` | `--zolo-flat-border: #D8E2EC` |

| Button Token | Default Bg | Hover Bg | Text |
|---|---|---|---|
| `--btn-primary-bg` / `--btn-primary-hover` | `var(--theme-color, #22577A)` | `#163C55` | `#FFFFFF` |
| `--btn-secondary-bg` / `--btn-secondary-hover` | `#475569` | `#334155` | `#FFFFFF` |
| `--btn-success-bg` / `--btn-success-hover` | `#10B981` | `#059669` | `#FFFFFF` *(Verify >= 4.5:1 on large/bold or darken ink to `#047857` where needed)* |
| `--btn-danger-bg` / `--btn-danger-hover` | `#EF4444` | `#DC2626` | `#FFFFFF` *(Audit `#DC2626` for AA contrast on 14px text -> `4.83:1` vs `#EF4444` `3.76:1`)* |
| `--btn-warning-bg` / `--btn-warning-hover` | `#F59E0B` | `#D97706` | `#0F172A` *(Recommended for >= 4.5:1 AA instead of white on amber)* |
| `--btn-help-bg` / `--btn-help-hover` | `#9333EA` | `#7E22CE` | `#FFFFFF` |
| `--btn-disabled-bg` | `rgba(34, 87, 122, 0.45)` | — | `#FFFFFF` |

> [!IMPORTANT]
> **WCAG 2.2 AA Contrast Note on Flat Buttons:** During UI governance onboarding, keep the semantic hues exact in tokens while verifying text contrast on buttons (`#DC2626` gives `4.83:1` with white text whereas `#EF4444` is `3.76:1`; `#047857` gives `5.48:1` whereas `#10B981` is `2.54:1`; dark `#0F172A` text on `#F59E0B` gives `9.2:1` whereas white gives `2.15:1`). Document any contrast refinement in `tokens.json` without changing the brand hue family.

### 4.3 Preserved 20 `theme_color` Swatches (`system-settings-form.blade.php:125-175` & `general-settings.blade.php:69-118`)

- **Light / Professional Sidebar Swatches (10):**
  1. `#22577A` Deep Teal *(System & School Default)*
  2. `#1A535C` Dark Cyan
  3. `#2E4057` Navy Slate
  4. `#1B4332` Forest Green
  5. `#3D405B` Charcoal Indigo
  6. `#2D3142` Gunmetal Blue
  7. `#264653` Dark Sea Green
  8. `#4A5568` Warm Slate
  9. `#285E61` Teal
  10. `#553C9A` Royal Purple
- **Dark / Bold Sidebar Swatches (10):**
  11. `#0F172A` Midnight Navy
  12. `#1E293B` Dark Slate
  13. `#18181B` Jet Black
  14. `#171923` Obsidian
  15. `#1A202C` Dark Charcoal
  16. `#312E81` Deep Indigo
  17. `#701A75` Dark Magenta
  18. `#7C2D12` Burnt Sienna
  19. `#92400E` Deep Amber
  20. `#065F46` Emerald Dark

### 4.4 Chrome, Tables, Dark Accent Cards & Public/School Microsite Tokens

- **Sidebar & Topbar (`zolo-theme.css:741-1042, 2790-2885`):** Sidebar uses `var(--theme-color, #22577A)` with `rgba(255,255,255,0.88)` nav labels, `rgba(255,255,255,0.18)` active pill, `rgba(0,0,0,0.22)` submenu trough, `#FFFFFF` brand logo pill. Topbar is `#FFFFFF`, `70px` desktop height (tighten to `<= 48px` on high-density operational workspaces like Timetable Studio / Control Plane), `1px solid var(--zolo-border)`.
- **Tables (`zolo-theme.css:486-527, 3259-3538`):** Header bg `#F1F5F9`, header text `#0F172A`, header bottom border `2px solid #CBD5E1`; zebra `#FFFFFF` / `#F8FAFC`, row hover `#EFF6FF`, body ink `#1E293B`, row divider `#F1F5F9`.
- **Dark Surface Cards:** `.zolo-card-dark` / `.zolo-toast` / `.zolo-att-card` (`#0F172A` surface, `#FFFFFF` ink, `#94A3C0` subtitle), `.zolo-login-aside` (`#0B132B`).
- **SaaS Home & Auth Defaults (`SystemSetting` / `AddSuperAdminSeeder.php:145-165`):**
  - `theme_primary_color`: `#56cc99` | `theme_secondary_color`: `#215679` | `theme_secondary_color_1`: `#38a3a5` | `theme_primary_background_color`: `#f2f5f7` | `theme_text_secondary_color`: `#5c788c`. *(Cleanup note: remove duplicate overriding `<style>` in `views/auth/login.blade.php:50-54` during Phase 1.)*
- **School Public Website Defaults (`SchoolSetting` / `layouts/school/include.blade.php:26-38`):**
  - `primary_color`: `#22577a` | `primary_hover_color`: `#143449` | `secondary_color`: `#57cc99` / `#38a3a5` | `primary_background_color`: `#f2f5f7` | `text_secondary_color`: `#2d2c2fb5` | fixed `#80ed99`, `#fff`.
- **Preserved Fonts (`.impeccable/config.json`, `layouts/include.blade.php:5-11`):**
  - **Admin & Control Plane:** Self-hosted `Inter` (`public/assets/fonts/inter/inter.css`, `@fontsource-variable/inter 5.1.0`) — `--zolo-font-heading` & `--zolo-font-body`.
  - **SaaS Landing:** Self-hosted `Lato` (`public/assets/fonts/lato/lato.css`).
  - **School Microsite:** Self-hosted `Ubuntu` (`public/assets/fonts/ubuntu/ubuntu.css`).
  - **Certificates:** Self-hosted `Pinyon Script` (`public/assets/fonts/pinyon-script/pinyon-script.css`).

---

## 5. Layout, Typography, Spacing, Sizing & Motion Standards

Ported structurally from `zolo-pos-pro` mapped onto Zolo SmartSchool tokens:

- **Typography Hierarchy:**
  - Page `h1` / `.zolo-page-title`: `26px` (`1.625rem`) weight `700`, tracking `-0.025em`, line-height `1.25` *(or `20px` `font-semibold` inside compact React operational tools)*.
  - `h2`: `22px` weight `700`; `h3`: `18px` weight `600`; Card/Modal Titles (`h4`/`h5`/`.card-title`): `15px` weight `600`; Body: `14px` weight `400`, line-height `1.5`.
  - Sidebar group labels / Table `<th>`: `11px–12px`, `600` weight, `uppercase`, `letter-spacing: 0.04em–0.06em`.
  - **Mandatory `tabular-nums` (`.zolo-tabular`):** All KPI metrics, currency values (`₹`), student counts, attendance percentages, timetable slots, and table numeric columns.
- **4px / 8px Spacing Grid:**
  - Tokens: `--zolo-space-1: 4px`, `2: 8px`, `3: 12px`, `4: 16px`, `5: 20px`, `6: 24px`, `8: 32px`.
  - Main content padding: `16px` mobile, `24px` desktop (`p-4 md:p-6`).
  - Form field gap: `16px` vertical between fields, `6px` between label/input/error.
- **Border Radii (Preserved + Unified):**
  - `--zolo-radius-sm: 7px` (pagination, compact tags), `--zolo-radius: 9px` (inputs, buttons `--btn-radius: 8px`, dropdowns), `--zolo-radius-lg: 12px` (cards, tables, modals), `--zolo-radius-pill: 9999px` (badges, status pills).
- **Control Sizing & Touch Accessibility:**
  - Desktop standard inputs/buttons: `36px–40px` (`h-9`/`h-10`); **Operational/Mobile Touch Minimum: `>= 44x44px` (`h-11` / `min-h-[44px]`)** — fixes current `zolo-theme.css:1718-1721` `32x32px` table buttons and `.zolo-compact-modal .form-control` `32px` height on touch/mobile.
  - Mobile `<input>` / `<select>` font size: minimum `16px` (`text-base md:text-sm`) to eliminate iOS Safari auto-zoom.
- **Focus & Motion:**
  - `:focus-visible`: `2px solid var(--zolo-accent)` with `2px` outline-offset.
  - Motion: `--zolo-motion-fast: 100ms`, `--zolo-motion-normal: 180ms`, `cubic-bezier(0.2, 0, 0, 1)`; `@media (prefers-reduced-motion: reduce)` sets both to `0ms`.
- **Single Icon Standard:** Consolidate from 3 bundled icon packs (`material-symbols-sharp`, `materialdesignicons`, `font-awesome`) down to a canonical `x-ui.icon` / `ZoloIcon` registry (`lucide-react` on React islands; `mdi` or local inline Lucide SVG sprite on Blade during transition, retiring redundant CSS icon fonts once migrated). Decorative icons require `aria-hidden="true"`; standalone icon buttons require mandatory `aria-label` + `title`.

---

## 6. Standard Page Shells, Component & HTTP Interaction Rules

### 6.1 Mandatory Shell & Page Templates

| Template | Required Anatomy | Non-Negotiable Rules |
|---|---|---|
| **AppShell (`School` / `Staff`)** | Server-driven sidebar (`240px` expanded / `72px` collapsed / `288px` mobile drawer) + topbar + flash alert banner + main container | Sidebar links sourced from single PHP `NavigationRegistry` filtered by Spatie permission & Tenant Entitlement; never duplicate arrays in JS |
| **ControlPlaneShell (`/developer`)** | Distinct shell + separate `control_plane` auth badge + MFA indicator + global tenant/search bar | Never shares tenant DB session; immutable audit notice on tenant impersonation |
| **DataListPage (CRUD)** | `PageHeader` (Title + Subtitle + Primary CTA) -> KPI Strip (max 4 `.zolo-tabular` cards) -> Search/Filter Bar -> Server-paginated Table inside `.zolo-table-wrap` -> Pagination | Mobile retains Edit/Delete/View via stacked card or action dropdown; empty state uses dedicated row/banner; skeleton loading; error + retry |
| **FormPage / Side Sheet** | Back link + Card (`max-w-2xl` default) + grouped `FormField` (`Label *`, control, inline `aria-invalid` error) + Cancel/Submit footer | Preserve inputs on validation error; lock Submit while pending; unsaved-changes guard; NO modal-in-modal |
| **DetailPage** | Header + status badge (icon + text, never color alone) + tabs + audit timeline + action bar | Tabs sync URL query/hash or clean button tabs without thick left borders |
| **ConfirmDangerDialog** | Modal title + explicit impact sentence naming record ID/name + optional reason input + Cancel + Destructive button | Required for ALL deletes, suspensions, invoice voids, payroll locks, timetable clear |

### 6.2 Standardized Frontend HTTP Client (`resources/js/lib/http.ts` & Blade `zoloFetch`)

Every AJAX / fetch / XHR wrapper across Blade and React islands MUST standardize on:
1. **Required Headers:** `Accept: application/json`, `X-CSRF-TOKEN` (from `<meta name="csrf-token">`), `X-Requested-With: XMLHttpRequest`, `X-Correlation-ID: crypto.randomUUID()`, plus `X-Idempotency-Key` on payment/billing/enrollment/attendance punch mutations.
2. **Credentials & Timeout:** `credentials: 'same-origin'`, `15000ms` `AbortController` timeout (longer explicit timeout only for batch solver/report downloads).
3. **Deterministic Status Mapping:**
   - `401` / `419`: Refresh CSRF token once if GET/idempotent, or trigger `AUTH_EXPIRED` re-login modal preserving unsaved state on non-GET.
   - `403`: Surface structured permission/entitlement denial banner (never silently fail).
   - `409`: Surface concurrency/lock conflict message (e.g., timetable slot changed or seat already taken).
   - `422`: Map `errors.<field>` directly under offending `FormField` and move focus to first invalid input.
   - `429` / `5xx` / Timeout: Show retryable error alert with correlation ID; **never** auto-retry non-idempotent financial writes with a new key.

---

## 7. Phased Coexistence Architecture (Blade + Bootstrap + React/Inertia)

Directly following `zolo-pos-pro`'s coexistence architecture (`03_SHADCN_MCP:39`):

1. **Zero Global Tailwind Preflight on Blade Pages:**
   - **Blade Entry (`resources/css/app.css` -> `zolo-theme.css`):** Bridges Bootstrap 5 variables (`--bs-primary`, `--bs-body-bg`, `--bs-border-color`, `--bs-border-radius`) onto Zolo's `--zolo-*` and `--theme-color` tokens. Unify Zolo SmartSchool's current Bootstrap version split (4.3.1 / 4.6.0 / 5.0.2) onto one local Bootstrap 5.3 bundle.
   - **React/Inertia Entry (`resources/css/react.css`):** Imports `@import "tailwindcss";` + generated `--zolo-*` tokens + `@theme inline { --color-primary: var(--zolo-accent); --color-background: var(--zolo-bg); --color-card: var(--zolo-surface); ... }` for `shadcn/ui` (Radix New-York).
2. **One Authoritative Renderer Per Route:** A Laravel route renders **either** a Blade view (using `app.css` + `x-ui.*`) **or** an `Inertia::render(...)` React page (using `react.css` + `ui/*`). Never mount React widgets inside jQuery-controlled forms or run Bootstrap JS `data-bs-toggle` against Radix portals on the same route.

---

## 8. Automated CI Enforcement (`UI001`–`UI010`) & Governance Artifacts

Port the following scripts and CSV/JSON governance artifacts into `PHP_CODE/`:

| Rule ID | Check Name | Automated Gate Script | What Fails CI |
|---|---|---|---|
| `UI001` | Raw Color & Unapproved Utility Ban | `scripts/lint-ui.mjs`, `scripts/check-theme.mjs` | Raw `#hex`, `rgb()`, `hsl()`, `oklch()`, `bg-[#...]`, Tailwind raw palette classes (`bg-red-500`), or `var(--x, #hex)` outside `tokens.json` / generated CSS / non-expired `ui-exceptions.json` |
| `UI002` | Canonical Component & Inline Style Ban | `scripts/lint-ui.mjs` | Raw `<button>`, `<input>` (except `hidden`), `<select>`, `<textarea>`, `style=`, `style={{}}`, `<style>` tags in page views/React pages |
| `UI003` | Unsafe DOM & Modal Adapter Ban | `scripts/lint-ui.mjs` (TS AST + Blade scan) | Direct `sweetalert2` / `Swal.fire` outside `design-system/`, `dangerouslySetInnerHTML`, `eval()`, `.innerHTML =` |
| `UI004` | Token Generation & Parity Check | `scripts/check-theme.mjs` | Drift between `resources/design-system/tokens.json` / `themes.json` and generated CSS/TS |
| `UI005` | Component Registry Completeness | `scripts/check-components.mjs` | Any file in `components/ui/`, `components/patterns/`, or `views/components/ui/` missing from `docs/ui/component-registry.csv` |
| `UI006` | No AI UI & Valid Exceptions | `scripts/lint-ui.mjs` | AI tokens (`copilot`, `ai_assistant`, `ask_ai`, sparkle badges) or expired/incomplete entries in `docs/ui/ui-exceptions.json` |
| `UI007` | Provenance & Surface Parity CSV Check | `scripts/check-components.mjs`, `scripts/check-parity.mjs` | Unregistered upstream component provenance or incomplete surface matrix rows in `docs/ui/platform-parity.csv` |
| `UI008` | i18n & Domain Hardcoding Check | `scripts/lint-ui.mjs` | Unlocalized raw English strings or hardcoded business numbers in governed new views |
| `UI009` | Banned Thick Left Borders & Visual E2E | `scripts/lint-ui.mjs`, `check-theme.mjs`, `tests/browser/ui-matrix.spec.ts` | `border-l-2`, `border-l-4`, `border-left: 2-9px`, `border-inline-start: 2-9px`, horizontal overflow across 9 viewports, `>=1` critical/serious axe-core violation, target `<44x44px` on touch surfaces |
| `UI010` | Production Asset Hygiene | Build scan / CI | Runtime external CDN `<script>` / `<link>` URLs, debug routes, source maps in prod, or vulnerable `npm audit` |

### Exception Registry Contract (`docs/ui/ui-exceptions.json`)
Every temporary legacy waiver (for gradual Blade remediation) MUST specify:
```json
{
  "exceptions": [
    {
      "rule": "UI002",
      "path": "resources/views/fees/legacy_receipt.blade.php",
      "rationale": "Legacy PDF receipt print template pending DomPDF refactor",
      "owner": "platform-ui",
      "expiry": "2026-09-30",
      "approved_by": "Engineering Lead"
    }
  ]
}
```
CI **automatically fails** once `expiry < today`.

---

## 9. Existing `zolo-smartschool` Violations & Migration Checklist

1. **Thick Left Border Violations (`UI009`):** Remove `border-left: 4px solid var(--theme-color, #22577A) !important;` from `zolo-theme.css:468` (`.card-header`) and `border-left: 3px` from `views/timetable/index.blade.php:175`; replace with clean `1px` top/full hairline borders or subtle header padding.
2. **Bootstrap Version Fragmentation:** Standardize Admin (`4.3.1`), Vendor (`4.6.0`), and Public/School sites (`5.0.2`) onto unified local Bootstrap 5.3 + single Vite build; delete unused Laravel Mix / Vue 2 scaffolds.
3. **Touch Target Upgrade:** Increase mobile/touch icon-action buttons (`32x32px` at `zolo-theme.css:1718-1721`) and modal controls (`32px` at `zolo-theme.css:3749`) to `>= 44x44px` on touch/coarse-pointer/mobile breakpoints.
4. **Dynamic Theme Mixing:** Replace hardcoded `rgba(34, 87, 122, ...)` and `#163C55` hover literals in `zolo-theme.css` with relative CSS (`color-mix(in srgb, var(--theme-color) 9%, transparent)`) so all 20 school presets tint badges/hovers harmoniously.
5. **SweetAlert & Inline Style Extraction:** Wrap all `Swal.fire` calls behind `zoloConfirm()` / `zoloToast()` and extract inline `<style>`/`<script>` blocks (including `views/auth/login.blade.php:19-54` duplicate style block and `views/timetable/*.blade.php`) into governed Vite modules.
6. **External CDN Removal:** Audit all Blade layouts for external Google Fonts / CDNs and verify 100% self-hosted asset loading (matching `.impeccable/config.json` pattern for `Inter`).
