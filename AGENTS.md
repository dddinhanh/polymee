# PolyMee — AI Coding Agent & Architecture Guide

PolyMee is a **PHP 8 MVC + Vanilla JS + Bootstrap 5** web application backed by SQLite (default) / MySQL / SQL Server via PDO. Do NOT convert the project to React/Vue or introduce a JS bundler.

## 1. Directory Map
- `core/`: Minimal MVC router (`App.php` maps `/controller/action/params`), `Controller.php`, `Database.php` (PDO singleton).
- `config/`: `config.php` (`APP_ROOT`, `SITE_NAME`, DB constants), `database.php`.
- `app/controllers/`: Request handlers extending `BaseController` (auth, CSRF, JSON responses, view rendering).
- `app/models/`: PDO table models extending `BaseModel`.
- `app/services/`: Domain business logic:
  - `CollisionService.php` (location & student shift conflict detection)
  - `ActivityLogService.php` (centralized audit trail logging)
  - `ShiftAssignmentService.php` (bulk assignment & bulk email invite)
  - `AiEventAnalyticsService.php` (Pre-Audit, 1-Click Post-Event Report, Smart CTV Matching)
  - `AiService.php`, `GoogleAuthService.php`
- `app/helpers/`: `SessionHelper.php` (session/CSRF/flash), `RolePermissionHelper.php` (RBAC SSOT), `UiHelper.php` (shared UI rendering).
- `app/views/components/`: Reusable PHP UI components rendered via `UiHelper::render($name, $props)`.
- `app/views/dashboard/`: SPA shell (`index.php`), `partials/` (`sidebar.php`, `topbar.php`, `modals.php`), and `panels/panel_*.php`.
- `public/assets/css/`: `tokens.css` (design tokens SSOT) -> `style.css` -> `dashboard.css` -> `studio_theme.css`.
- `public/assets/js/`:
  - `modules/core_utils.js` (`PolyMeeUtils`: `escapeHtml`, `formatMoney`, `getCsrfToken`, `apiPost`)
  - `modules/smart_ctv_matching.js` (Smart CTV Matching & bulk actions)
  - `modules/post_event_report.js` (Post-Event Report preview, inline edit, Word/PDF export)
  - `dashboard.js`, `reports_analytics.js`, `studio_motion.js`
- `tests/`: Standalone CLI PHP test scripts (`test_mockup_panels.php`, `test_flow.php`, `test_multi_session.php`, `test_google_auth.php`, `test_header_audit.php`, `test_viewport_compact.php`).

## 2. Core Conventions & Security Rules
- **Routing**: `App.php` resolves `/foo/bar` to `FooController::bar()`. Always guard HTTP method (`POST` for mutations) and call `$this->verifyCsrfOrFail()` (supports `$_POST['csrf_token']`, `X-CSRF-Token` header, and JSON body `csrf_token`).
- **RBAC SSOT**: Never duplicate role checks ad-hoc. Always call `RolePermissionHelper::getPermissions($this->currentUser)` and check capability flags (`canCreateEvent`, `canCreateShift`, `canManageCtvProfiles`, `canVerifyLecturer`, `canApproveAccounting`, `canViewAllAccounting`, `canRegisterShift`, `canSubmitProof`).
- **Database**: Always use `Database::getInstance()->getConnection()` with PDO prepared statements (`:param` bindings). Never interpolate variables into SQL.
- **XSS Prevention**: Escape all PHP output with `UiHelper::e()` or `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`. Escape all JS-interpolated HTML with `PolyMeeUtils.escapeHtml()` / `escapeHtmlSafe()`.

## 3. Design Tokens SSOT (`public/assets/css/tokens.css`)
- **Palette**: `--color-canvas` (`#F3F2EE`), `--color-surface` (`#FFFFFF`), `--color-text` (`#111827`), `--color-primary` (`#EA580C`), `--color-obsidian` (`#111111`), `--color-border` (`rgba(17,17,17,0.08)`).
- **Controls & Radii**: `--control-height` (`36px`), `--control-height-sm` (`32px`), `--radius-sm` (`8px`), `--radius-md` (`12px`), `--radius-lg` (`16px`), `--radius-pill` (`999px`).
- **Rule**: Prefer `--color-*` / `--radius-*` / `--control-height*` over raw hex values. Legacy `--fpt-*` and `--studio-*` variables remain mapped as aliases.

## 4. Shared Component Catalog (`app/views/components/`)
Render via `UiHelper::render('<name>', $props)`. All text props are escaped via `UiHelper::e()`.

| Component | Responsibility | File Path | Key Props |
|---|---|---|---|
| `status_badge` | Unified status pill using `UiHelper::statusMeta()` | `app/views/components/status_badge.php` | `status`, `label`, `icon`, `id`, `class` |
| `kpi_card` | KPI summary tile (`saas` clean or `pro` tinted icon) | `app/views/components/kpi_card.php` | `variant`, `label`, `value`, `sub`, `id`, `sub_id`, `icon`, `icon_bg`, `icon_color`, `tooltip`, `col_class` |
| `button` | Standardized pill button (`.ws-action-btn` / `.ws-btn-sm`) | `app/views/components/button.php` | `label`, `variant`, `size`, `type`, `icon`, `disabled`, `loading`, `id`, `class`, `attrs` |
| `empty_state` | Dashed empty placeholder with optional CTA | `app/views/components/empty_state.php` | `title`, `description`, `icon`, `action_html` |
| `section_header` | Card/section title bar with icon, badge & actions | `app/views/components/section_header.php` | `title`, `icon`, `badge`, `badge_id`, `actions_html` |
| `search_filter_bar` | Search input + filter controls + action buttons | `app/views/components/search_filter_bar.php` | `search_id`, `search_placeholder`, `search_oninput`, `filters_html`, `actions_html` |
| `modal_shell` | Bootstrap 5 scrollable modal shell | `app/views/components/modal_shell.php` | `id`, `title`, `subtitle`, `icon`, `size`, `header_actions_html`, `body_html`, `footer_html` |

Example:
```php
UiHelper::render('kpi_card', [
    'variant' => 'pro', 'label' => 'Tổng CTV', 'value' => '0 / 0',
    'id' => 'wsKpi2Ctv', 'icon' => 'bi-people', 'icon_bg' => '#FFF7ED', 'icon_color' => '#EA580C'
]);
```

## 5. Adding a New Page / Service / Endpoint
- **New Dashboard Panel**: Add `app/views/dashboard/panels/panel_<name>.php` using shared components (`UiHelper::render`), require it inside `#spaBodyContent` in `app/views/dashboard/index.php`, and register its route key in `PAGE_CONFIG` inside `public/assets/js/dashboard.js`.
- **New Service**: Place business logic & transactions in `app/services/<Name>Service.php`; keep controllers thin (HTTP + CSRF + RBAC + input validation + service call + JSON/view response).
- **New JS Module**: Add `public/assets/js/modules/<name>.js` with explicit `init` / `render` / `destroy` lifecycle, attach `window.<Module>` if needed by inline HTML, and include the `<script>` tag before `dashboard.js`.

## 6. Verification Commands (Run After Every Edit)
```bash
php -l <edited-php-files>
node --check <edited-js-files>
php tests/test_mockup_panels.php
php tests/test_flow.php
php tests/test_multi_session.php
php tests/test_google_auth.php
php tests/test_header_audit.php
php tests/test_viewport_compact.php
```
