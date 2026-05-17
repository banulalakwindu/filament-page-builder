# Changelog

All notable changes to `banulakwin/filament-page-builder` will be documented in this file.

## 1.0.0 — 2026-05-17

### Added
- Filament plugin `FilamentPageBuilderPlugin` for panel registration.
- `PageBuilderContentResource` with list, edit, and view pages.
- Page selector filter with auto-apply and section grouping.
- Type-aware field editing: `text`, `textarea`, `url`, `color`, `image`, `richtext`.
- `group` and `repeater` fields with schema-driven nested forms.
- `CommonImageUpload` and `CommonRichEditor` reusable components.
- Infolist with type-aware value display (image preview, color swatch, rich text, structured content).
- Global search with page, section, and field type details.
- Dependency on `banulakwin/laravel-page-builder` ^1.0.
- PHPUnit test suite with Orchestra Testbench.
- GitHub Actions CI workflow (tests, Pint, PHPStan).
- Laravel Pint code style configuration.
- PHPStan static analysis (level max).
