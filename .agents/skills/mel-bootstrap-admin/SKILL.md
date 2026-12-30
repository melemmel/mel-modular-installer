---
name: mel-bootstrap-admin
description: Build and theme UI views using the Mel Bootstrap Admin Dashboard layout, CSS theme tokens, light/dark color modes, and reusable Blade components in resources/views/components/mel/. Use whenever creating admin pages, forms, tables, modals, auth screens, or theming Bootstrap components in a Mel Modular Installer app.
---

# Mel Bootstrap Admin Dashboard UI System

The **Mel Bootstrap Admin Dashboard** provides a unified light/dark Bootstrap theme across every Bootstrap component, living in Laravel's default `resources/` directory.

## Key Files

- Theme stylesheet: `resources/css/mel-admin.css`
- TypeScript dashboard controller (sidebar toggle, light/dark theme persistence, Bootstrap tooltips/popovers/toasts): `resources/js/mel-admin.ts`
- Layout shells:
  - `<x-mel.layout title="Dashboard" active="dashboard">` (sidebar, top navbar, search, theme toggle, user menu, toast container)
  - `<x-mel.auth-layout title="Sign In">` (centered branded auth card for Login & Register)
- Reusable themed Blade components (`resources/views/components/mel/`):
  - `card`, `stat-card`, `alert`, `badge`, `button`, `input`, `select`, `textarea`, `switch`, `modal`, `table`, `breadcrumb`, `progress`, `spinner`, `toast`, `accordion`, `tabs`, `offcanvas`, `dropdown`, `list-group`, `pagination`, `placeholder`
- Full interactive component showcase page: `GET /admin/components` (`resources/views/mel-admin/components.blade.php`)

## Theming Rules (Bootstrap Token System)

- Color modes use Bootstrap's native `data-bs-theme="light"` and `data-bs-theme="dark"` attribute on `<html>`.
- Customize brand palette by overriding `--mel-*` and `--bs-*` tokens in `resources/css/mel-admin.css` (never hardcode hex colors inline in Blade templates).
- Keep frontend data fetching decoupled: call backend JSON endpoints (`/api/v1/...`) using the typed TypeScript clients in `resources/js/modules/{slug}/`.
- Follow Bootstrap accessibility practices: semantic landmarks (`<aside>`, `<header>`, `<main>`), `aria-label` on icon-only buttons, visible focus rings, and `role="alert"` / `aria-live="polite"` on dynamic feedback.
