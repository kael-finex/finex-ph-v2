# FINEX Corporate Branding Guidelines

Related: [[FINEX Design System]], [[Sidebar Behavior Specification]], [[Global Layout Architecture]], [[Home]]

## 1. Official Brand Assets
All temporary SVG and text placeholders have been replaced with the official **FINEX.PH Lending Solutions Corp.** corporate assets in `public/images/branding/`:

| Asset | Path | Dimensions | Format | Usage |
|---|---|---:|---|---|
| Full Corporate Logo | `public/images/branding/finex-logo-full.webp` | 953 × 237 px | Lossless WebP | Expanded sidebar, mobile drawer, Welcome page, Auth layouts |
| Icon-Only Emblem | `public/images/branding/finex-logo-icon.webp` | 160 × 237 px | Lossless WebP | Collapsed `76px` navigation rail, compact brand marks |
| PWA Icon 192 | `public/images/branding/finex-icon-192.png` | 192 × 192 px | PNG | `public/site.webmanifest` |
| PWA Icon 512 | `public/images/branding/finex-icon-512.png` | 512 × 512 px | PNG | `public/site.webmanifest` |
| Multi-Res Favicon | `public/favicon.ico` | 16 / 32 / 48 px | ICO | Browser tab icon |
| PNG Favicons | `public/favicon-16x16.png`, `public/favicon-32x32.png` | 16 / 32 px | PNG | Modern browser tab icons |
| Apple Touch Icon | `public/apple-touch-icon.png` | 180 × 180 px | PNG | iOS / Safari home screen icon |

## 2. Centralized React Component
- Component: `resources/js/components/app-logo.tsx` (`AppLogo`)
- Variants: `icon` | `full` | `responsive`
- Sizes: `sm` | `md` | `lg`
- Dark-mode presentation: `variant="full"` uses a subtle light surface container (`dark:bg-white/95 dark:px-2.5 dark:py-1 dark:rounded-lg`) so the dark forest-green corporate wordmark preserves contrast without modifying the official logo gradient.

## 3. Browser Titles
- Default: `FINEX.PH | Integrated Lending Management System`
- Contextual: `<Page Title> | FINEX.PH` (configured in `resources/views/app.blade.php` and `resources/js/app.tsx`).
