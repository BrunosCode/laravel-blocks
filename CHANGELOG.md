# Changelog

All notable changes to `laravel-blocks` will be documented in this file.

## v0.1.0 — First release - 2026-12-29

- One laravel-data class per block type, stored as flat JSON and read back as an instance of that class.
- `HasBlocks`: sortable blocks on any model.
- Translations per locale with `#[Translatable]`, with fallback for each field.
- Related models with `#[FromRelation]`, loaded with one query per relation, and `blocks:check-relations`.
- Schema versions with `version()` and `migrate()`, and `blocks:upgrade`.
- Validation on save, for every locale that changed.
- Discovery of the block classes, `blocks:cache` and `make:block`.
- `laravel-blocks-development` skill for Laravel Boost.

Requires PHP 8.3+, Laravel 12 or 13 and laravel-data 4.23+. The API may change before `1.0`.
