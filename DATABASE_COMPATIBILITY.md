# Database Compatibility (MySQL 8+ & MariaDB 10.11+)

## Supported Engines

| Engine | Minimum Version | Laravel Driver | Status |
|---|---|---|---|
| MySQL | 8.0+ | `mysql` | Supported |
| MariaDB | 10.11+ | `mariadb` (or `mysql`) | Supported |
| SQLite | 3.35+ (tests) | `sqlite` | Supported for PHPUnit |

---

## Compatibility Audit & Conventions

1. **No Engine-Specific Enum Columns**: All status, role, platform, and category columns use `VARCHAR` (`string(..., 24|32|48|64)`) paired with PHP 8.3 Backed Enums in Eloquent casts.
2. **JSON Columns**: Standard Laravel `$table->json(...)` is used across both MySQL 8 (native `JSON`) and MariaDB 10.11+ (`LONGTEXT` with `json_valid` check). No MySQL-only `JSON_TABLE` or `->>` raw SQL operators are used.
3. **Index Naming & Key Lengths**: Composite indexes have explicit names under 64 characters (e.g., `gdrive_folders_org_brand_type_idx`, `ai_providers_org_driver_active_idx`). Indexed `VARCHAR` columns are at most 255 characters (`utf8mb4` max key length stays well under 3072 bytes).
4. **Foreign Keys & Soft Deletes**: All cross-table relationships use standard `foreignId()->constrained()` with explicit `cascadeOnDelete()` or `nullOnDelete()`.
5. **Runtime Compatibility**: `DatabaseConnectionTester` inspects `SELECT VERSION()` to enforce MySQL `>= 8.0.0` or MariaDB `>= 10.11.0` during installation.
