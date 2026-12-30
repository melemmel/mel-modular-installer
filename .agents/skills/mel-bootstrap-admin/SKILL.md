---
name: mel-bootstrap-admin
description: Build and theme UI views using the white-labeled Bootstrap 5.3 Admin Dashboard layout (CoolAdmin 3.6 design system), CSS tokens, 6 accent presets, light/dark modes, and reusable Blade components in resources/views/components/admin/. Use whenever creating admin pages, forms, tables, modals, auth screens, or theming Bootstrap components.
---

# Bootstrap 5.3 Admin Dashboard UI System

This project includes a clean, white-labeled Bootstrap 5.3 Admin Dashboard inspired by CoolAdmin 3.6 (`Inter` font, `#1c2333` collapsible `260px`/`72px` sidebar, flat `64px` topbar with `⌘K` search, 6 accent color presets, light/dark modes, and density controls). All brand titles and copyrights read dynamically from `config('app.name')`.

## Key Files

- Theme stylesheet: `resources/css/admin.css`
- TypeScript shell controller (theme mode, 6 accent presets, density, sidebar collapse, `⌘K` search, toasts): `resources/js/admin.ts`
- Layout shells:
  - `<x-admin.layout title="Projects" active="dashboard">`
  - `<x-admin.auth-layout title="Sign in">`
- Reusable themed Blade components (`resources/views/components/admin/`):
  - `card`, `stat-card`, `alert`, `badge`, `button`, `input`, `select`, `textarea`, `switch`, `modal`, `table`, `breadcrumb`, `progress`, `spinner`, `toast`, `accordion`, `tabs`, `offcanvas`, `dropdown`, `list-group`, `pagination`
- Dashboard & Component Showcase views (`resources/views/admin/`):
  - `dashboard.blade.php` (`GET /dashboard`)
  - `components.blade.php` (`GET /admin/components`)

## Theming & Layout Rules

- Never hardcode a brand name; always read `config('app.name')`.
- Use `--m-*` CSS variables (`--m-bg`, `--m-surface`, `--m-border`, `--m-accent`, `--m-c1`..`--m-c4`, `--m-success`, `--m-warning`, `--m-danger`) so all 6 accent presets (`blue`, `purple`, `teal`, `rose`, `amber`, `graphite`) and light/dark modes (`data-bs-theme="light"|"dark"`) apply uniformly.
- Keep frontend data fetching decoupled by calling `/api/v1/...` endpoints through the typed TypeScript clients in `resources/js/modules/{slug}/`.
