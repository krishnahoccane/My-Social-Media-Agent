# UI & UX Design System

> **Authoritative Reference:** The MusicDesk UI & UX Guide (`ui-ux-guide.md`) is the single authoritative design reference for this application and all future phases.

## Stack

- **Tailwind CSS v4** (`@tailwindcss/vite`, `@theme` tokens, `@layer components` in `resources/css/app.css`)
- **Alpine.js** + `@alpinejs/collapse` (`resources/js/app.js`)
- **Laravel Blade Components** (`resources/views/components/`)
- **Dark-only theme** (`color-scheme: dark`, `ink-950` `#07070b` canvas)

## Design Tokens

- **Neutrals (`ink`)**: `ink-950` (`#07070b`), `ink-900` (`#0b0b12`), `ink-850` (`#10101a`), `ink-800` (`#151521`), `ink-700` (`#1d1d2c`), `ink-600` (`#2a2a3d`), `ink-500` (`#4a4a63`), `ink-400` (`#7d7d98`), `ink-300` (`#a9a9c0`), `ink-200` (`#d2d2e0`), `ink-100` (`#ececf4`)
- **Brand**: `volt-300` (`#b9a8ff`), `volt-400` (`#9b84ff`), `volt-500` (`#7c5cff`), `volt-600` (`#6440f0`), `flare-400` (`#ff6be0`), `flare-500` (`#ff3fd2`)
- **Status**: `amber-glow` (`#ffb547`), `mint-400/500` (`#4ff0bd`/`#22d9a0`), `coral-400/500` (`#ff7a7a`/`#ff5757`), `sky-glow` (`#5cc8ff`)
- **Typography**: `Inter Tight` (`font-sans`), `Instrument Serif` italic (`.serif-accent`), `JetBrains Mono` (`font-mono`) via Bunny Fonts.

## White-Label Theme Overrides

`App\Services\Theme\WhiteLabelThemeService::themeCss()` emits a sanitized `<style>:root{...}</style>` block after the CSS bundle, deriving `volt-300/400/600` and `flare-400` dynamically via `color-mix(in oklab, ...)` from organization settings (`primary_color`, `accent_color`, `font_sans`, `font_serif`, `font_mono`, `logo_url`, `favicon_url`).

## Reusable Components

- `<x-icon>`, `<x-logo>`, `<x-modal>`, `<x-stat>`, `<x-chart.spark>`, `<x-chart.donut>`, `<x-toast>`, `<x-page-header>`, `<x-empty-state>`, `<x-notice>`, `<x-avatar>`, `<x-pagination>`.
- Status-to-badge mapping centralized in `App\Support\UiHelper::statusBadgeClass()`.
