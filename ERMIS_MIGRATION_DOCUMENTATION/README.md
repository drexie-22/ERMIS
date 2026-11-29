# ERMIS Migration Documentation

## Purpose

This documentation set provides a complete technical and functional reference for rebuilding the **Enhanced Registrar Management Information System (ERMIS)** for Saint John Bosco College of Northern Luzon (SJBCNL) using **Next.js, React, TypeScript, Tailwind CSS, Node.js, PostgreSQL, node-postgres (pg), Auth.js, GitHub, Replit Agent, and Vercel**.

The source system is a legacy PHP/MySQL application located at `c:\xampp\htdocs\rmis\`. This is an **inspection-only** documentation — no source files or database records were modified during the creation of these documents.

## How to Use This Documentation

### For Replit Agent (or any AI development agent)

Read the files in this order:

| Order | File | Purpose |
|-------|------|---------|
| 1 | `00_PROJECT_OVERVIEW.md` | Understand what the system does, who uses it, and its scope |
| 2 | `01_PROJECT_STRUCTURE.md` | Map PHP files to future React components/pages |
| 3 | `02_USER_ROLES_AND_PERMISSIONS.md` | Implement role-based access control (RBAC) |
| 4 | `05_DATABASE_SCHEMA.md` | Understand every table, column, and data type |
| 5 | `06_DATABASE_RELATIONSHIPS.md` | Understand table relationships (Mermaid ER diagram included) |
| 6 | `07_BUSINESS_RULES.md` | Implement critical business rules without deviation |
| 7 | `04_STUDENT_LIFECYCLE.md` | Understand end-to-end student flows |
| 8 | `03_MODULE_WORKFLOWS.md` | Detailed step-by-step workflows for each module |
| 9 | `08_STUDENT_PORTAL.md` | Student-facing portal requirements |
| 10 | `09_REPORTS_AND_PRINTING.md` | Report generation and printing requirements |
| 11 | `10_EXISTING_ISSUES.md` | Known bugs and technical debt to be aware of |
| 12 | `11_TECHNICAL_ARCHITECTURE.md` | Current architecture and migration considerations |
| 12 | `12_REACT_POSTGRESQL_MIGRATION_PLAN.md` | Step-by-step migration recommendations |
| — | `README.md` | This file — how to use the documentation |

### Key Principles for Rebuilding

1. **Preserve all business rules** — Do not simplify or omit workflows even if they seem redundant. The business rules in `07_BUSINESS_RULES.md` are the source of truth.
2. **Do not fix bugs during migration** — Document them in `10_EXISTING_ISSUES.md` but replicate existing behavior unless explicitly instructed otherwise.
3. **Preserve data relationships** — The PostgreSQL schema must mirror the MySQL relationships documented in `06_DATABASE_RELATIONSHIPS.md`.
4. **Preserve role-based access** — Every module's authorized roles are documented in `02_USER_ROLES_AND_PERMISSIONS.md`.
5. **Preserve the student lifecycle** — Follow the exact flow documented in `04_STUDENT_LIFECYCLE.md`.

### Source System Facts

- **Application**: ERMIS (Enhanced Registrar Management Information System)
- **Institution**: Saint John Bosco College of Northern Luzon (SJBCNL)
- **Platform**: PHP 7.4+, PostgreSQL, Node.js
- **Database**: `sis_db` (migrated from MySQL to PostgreSQL)
- **Web Server**: Node.js + Express / Next.js
- **Frontend**: AdminLTE 3, Bootstrap 4, jQuery, Font Awesome, DataTables, Select2, SweetAlert2
- **Authentication**: Auth.js (email/password, GitHub, Google), MD5 password hashing (legacy, to be migrated)
- **File Storage**: S3-compatible (AWS S3, DigitalOcean Spaces, Cloudflare R2)
- **Reports**: Excel (exceljs), HTML print views
- **Deployment**: Vercel

### Confidentiality Notice

Do NOT include database connection strings, API keys, access tokens, or actual student personal information in any documentation. Use mock examples when necessary.
# ERMIS Migration Documentation

## Purpose

This documentation set provides a complete technical and functional reference for rebuilding the **Enhanced Registrar Management Information System (ERMIS)** for Saint John Bosco College of Northern Luzon (SJBCNL) using **Next.js, React, TypeScript, Tailwind CSS, Supabase PostgreSQL, Supabase Auth, Supabase Storage, and Vercel**.

The source system is a legacy PHP/MySQL application located at `c:\xampp\htdocs\rmis\`. This is an **inspection-only** documentation — no source files or database records were modified during the creation of these documents.

## How to Use This Documentation

### For Replit Agent (or any AI development agent)

Read the files in this order:

| Order | File | Purpose |
|-------|------|---------|
| 1 | `00_PROJECT_OVERVIEW.md` | Understand what the system does, who uses it, and its scope |
| 2 | `01_PROJECT_STRUCTURE.md` | Map PHP files to future React components/pages |
| 3 | `02_USER_ROLES_AND_PERMISSIONS.md` | Implement role-based access control (RBAC) |
| 4 | `05_DATABASE_SCHEMA.md` | Understand every table, column, and data type |
| 5 | `06_DATABASE_RELATIONSHIPS.md` | Understand table relationships (Mermaid ER diagram included) |
| 6 | `07_BUSINESS_RULES.md` | Implement critical business rules without deviation |
| 7 | `04_STUDENT_LIFECYCLE.md` | Understand end-to-end student flows |
| 8 | `03_MODULE_WORKFLOWS.md` | Detailed step-by-step workflows for each module |
| 9 | `08_STUDENT_PORTAL.md` | Student-facing portal requirements |
| 10 | `09_REPORTS_AND_PRINTING.md` | Report generation and printing requirements |
| 11 | `10_EXISTING_ISSUES.md` | Known bugs and technical debt to be aware of |
| 12 | `11_TECHNICAL_ARCHITECTURE.md` | Current architecture and migration considerations |
| 13 | `12_REACT_SUPABASE_MIGRATION_PLAN.md` | Step-by-step migration recommendations |

### Key Principles for Rebuilding

1. **Preserve all business rules** — Do not simplify or omit workflows even if they seem redundant. The business rules in `07_BUSINESS_RULES.md` are the source of truth.
2. **Do not fix bugs during migration** — Document them in `10_EXISTING_ISSUES.md` but replicate existing behavior unless explicitly instructed otherwise.
3. **Preserve data relationships** — The PostgreSQL schema must mirror the MySQL relationships documented in `06_DATABASE_RELATIONSHIPS.md`.
4. **Preserve role-based access** — Every module's authorized roles are documented in `02_USER_ROLES_AND_PERMISSIONS.md`.
5. **Preserve the student lifecycle** — Follow the exact flow documented in `04_STUDENT_LIFECYCLE.md`.

## Documentation File Index

| # | File | Description |
|---|------|-------------|
| 00 | `00_PROJECT_OVERVIEW.md` | System overview, scope, and purpose |
| 01 | `01_PROJECT_STRUCTURE.md` | Directory structure, entry points, shared files |
| 02 | `02_USER_ROLES_AND_PERMISSIONS.md` | Roles, permissions, dashboards, navigation |
| 03 | `03_MODULE_WORKFLOWS.md` | Complete workflows for all 20+ modules |
| 04 | `04_STUDENT_LIFECYCLE.md` | End-to-end student lifecycle from registration to promotion |
| 05 | `05_DATABASE_SCHEMA.md` | All tables, columns, data types, indexes |
| 06 | `06_DATABASE_RELATIONSHIPS.md` | ER diagram (Mermaid), relationships, foreign keys |
| 07 | `07_BUSINESS_RULES.md` | All business rules with implementation notes |
| 08 | `08_STUDENT_PORTAL.md` | Student portal authentication, forms, dashboards |
| 09 | `09_REPORTS_AND_PRINTING.md` | Report names, filters, exports, printing |
| 10 | `10_EXISTING_ISSUES.md` | Known bugs, inconsistencies, technical debt |
| 11 | `11_TECHNICAL_ARCHITECTURE.md` | Current architecture, security, patterns |
| 12 | `12_REACT_SUPABASE_MIGRATION_PLAN.md` | Migration roadmap and considerations |
| — | `README.md` | This file — how to use the documentation |

## Source System Facts

- **Application**: ERMIS (Enhanced Registrar Management Information System)
- **Institution**: Saint John Bosco College of Northern Luzon (SJBCNL)
- **Platform**: PHP 7.4+, MariaDB 10.4+
- **Database**: `sis_db`
- **Web Server**: Apache (XAMPP)
- **Frontend**: AdminLTE 3, Bootstrap 4, jQuery, Font Awesome, DataTables, Select2, SweetAlert2
- **Authentication**: MD5 password hashing, PHP sessions
- **File Storage**: Local filesystem (`uploads/` directory)
- **Reports**: Excel (PHPExcel/PhpSpreadsheet), HTML print views

## Confidentiality Notice

Do NOT include database passwords, API keys, access tokens, or actual student personal information in any documentation. Use mock examples when necessary.