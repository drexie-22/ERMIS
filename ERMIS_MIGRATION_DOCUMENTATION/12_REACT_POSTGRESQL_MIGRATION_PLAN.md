# 12. React + PostgreSQL Migration Plan

## Migration Overview

This document provides a step-by-step migration plan for rebuilding ERMIS using **Next.js, React, TypeScript, Tailwind CSS, Node.js, PostgreSQL, node-postgres (pg), Auth.js, GitHub, Replit Agent, and Vercel**.

### Migration Goal

Preserve all existing business rules and functionality from the PHP/ERMIS system while migrating to a modern React + PostgreSQL stack. The migration must not change original business rules or omit existing functionality.

### Migration Philosophy

- **Direct PostgreSQL connectivity** via `pg` (node-postgres) - no ORM abstraction layer
- **Auth.js** for authentication (providers: email/password, GitHub, Google)
- **Custom server-side authorization** - explicit role checks in API routes
- **PostgreSQL Row Level Security** where appropriate for data isolation
- **S3-compatible file storage** (e.g., AWS S3, DigitalOcean Spaces, Cloudflare R2) for file uploads
- **Environment variable and connection string security** - connection strings stored in Vercel/Replit env vars, never committed to source
- **Separate PostgreSQL hosting** - provisioned via Neon, ElephantDB, or self-hosted on Render/Railway, separate from Vercel edge network

### Migration Phases

#### Phase 1: Foundation (Weeks 1-2)
- [ ] Provision PostgreSQL database (Neon, ElephantDB, or self-hosted)
- [ ] Set up database with all ERMIS tables
- [ ] Configure connection string in Vercel/Replit environment variables
- [ ] Implement Auth.js configuration with email/password provider
- [ ] Set up GitHub OAuth provider if desired
- [ ] Initialize Node.js project with `pg`, `express`, `react`, `next` dependencies
- [ ] Configure Vercel project for deployment
- [ ] Set up environment variable secrets (DB connection, JWT secret, etc.)
- [ ] Verify database connectivity with simple query test

#### Phase 2: Core Modules (Weeks 3-6)
- [ ] Build React pages for all student portal pages:
  - [ ] `dashboard.php` → `/dashboard`
  - [ ] `profile.php` → `/profile`
  - [ ] `subjects.php` → `/subjects`
  - [ ] `grades.php` → `/grades`

### Key Migration Principles

#### 1. Preserve Business Rules

All business rules from `07_BUSINESS_RULES.md` must be exactly replicated:
- Permanent Student ID format: `YYYY-XXXXX`
- Grade computation: `(prelim + midterm + initial) / 3`
- Enrollment status flow with proper role-based authorization
- Requirement types per student type (regular vs transferee)
- Academic history protection from modification
- Student status synchronization requirements
- Grade deadline checking and auto-status updates

#### 2. Data Integrity

- Migrate all existing database records to new PostgreSQL host
- No data loss during migration
- Preserve all historical records
- Map all enum values correctly (statuses, student types, verification statuses)
- Preserve `student_list.id` as primary key reference

#### 3. Role-Based Access Control

- Replicate exact role checks from `02_USER_ROLES_AND_PERMISSIONS.md`
- Type 1 (Registrar): Full access via API route middleware
- Type 2 (Enrollment Coordinator): Enrollment review, requirements, reports
- Type 3 (Evaluator): Explicit authorization checks in API routes
- Type 4 (Faculty): Grade encoding for assigned subjects via `pg` queries only
- Type 5 (Student): Portal access, own data only via RLS or explicit checks

#### 4. API Design

React components communicate with backend via:
- **`pg` package** - parameterized `SELECT`, `INSERT`, `UPDATE`, `DELETE` queries
- **Auth.js** - `getSession()` for authentication state
- **Custom API routes** - `/api/*` endpoints that wrap `pg` calls
- **No GraphQL** - RESTful API with focused endpoints

#### 5. State Management

### Migration Risks and Mitigations

| Risk | Mitigation |
|------|-----------|
| Data loss during migration | Backup original MySQL database, migrate in phases, verify each phase |
| SQL injection in `pg` queries | Use parameterized queries exclusively, never string concatenation |
| Role-based access bugs | Thorough testing of all role combinations, test cases from `02_USER_ROLES_AND_PERMISSIONS.md` |
| Workflow deviations | Document all business rules from `07_BUSINESS_RULES.md`, create test cases |
| Performance degradation | Connection pooling, query optimization, index optimization |
| Staff resistance | User acceptance testing, training, keep legacy PHP system parallel during transition |
| S3 storage costs | Set lifecycle rules, optimize image sizes, monitor usage |

### Success Criteria Checklist

#### Functional Completeness
- [ ] All 20+ modules functional with `pg` database queries
- [ ] All enrollment workflows functional with `pg` queries
- [ ] All grade encoding/verification workflows functional with `pg` queries
- [ ] All requirement types and submissions functional with `pg` queries
- [ ] All reports generatable with `pg` data queries
- [ ] All printing/export functionality functional

#### Technical Requirements
- [ ] PostgreSQL database accessible via `pg` connection string
- [ ] Auth.js working (login, logout, password reset)
- [ ] Role-based access working via API route middleware
- [ ] S3 file storage working (upload, download, delete)
- [ ] TypeScript types correct (no type errors)
- [ ] Tailwind CSS design matching specification
- [ ] Next.js app running on Vercel

#### Business Compliance
- [ ] No business rules changed from original
- [ ] No functionality omitted
- [ ] All previously identified issues (10_EXISTING_ISSUES.md) either preserved or properly addressed
- [ ] Student ID format preserved: `YYYY-XXXXX`
- [ ] GWA computation identical to original (using `pg` queries)
- [ ] Enrollment status flow identical to original (via `pg` queries)

### Rollback Plan

If migration fails at any point:
1. **Immediate**: Switch DNS/routing back to PHP application
2. **Data restoration**: Restore from MySQL backup
3. **Analysis**: Document what failed and why
4. **Retry**: Plan revised migration approach based on lessons learned

### Post-Migration Monitoring (First 30 Days)

- Monitor PostgreSQL query performance via `pg_stat_activity`
- Track authentication success/failure rates via Auth.js
- Monitor S3 storage usage and file counts
- Collect user feedback (staff and students)
- Fix any bugs or UX issues
- Optimize `pg` queries and indexes

### Migration Comparison: Supabase vs Direct PostgreSQL

| Aspect | Supabase Approach | Direct PostgreSQL (pg) Approach |
|--------|------------------|--------------------------------|
| Connection | Supabase JS client | `pg` package, direct connection string |
| Auth | Supabase Auth built-in | Auth.js with multiple providers |
| Storage | Supabase Storage built-in | S3-compatible storage (AWS, DO, Cloudflare) |
| RLS | Built-in, easy setup | Custom PostgreSQL RLS or app-level checks |
| Edge Functions | Built-in | Vercel Serverless Functions or Node.js API routes |
| Vendor Lock-in | Higher (Supabase ecosystem) | Lower (standard PostgreSQL, portable) |
| Cost | Included in Supabase tier | Separate costs for PostgreSQL host + S3 + Vercel |
| Scaling | Supabase-managed | Self-managed or managed PostgreSQL service |
| Auth features | Built-in (email, OAuth, MFA) | Auth.js provides similar, more flexible |

### Next Steps for Replit Agent

1. Provision PostgreSQL database (Neon, ElephantDB, or self-hosted)
2. Set up Node.js project with `pg`, `express`, `react`, `next` dependencies
3. Implement Auth.js configuration with email/password and GitHub providers
4. Implement API routes wrapping `pg` parameterized queries
5. Build React + TypeScript pages matching the PHP UI
6. Replicate all business rules from `07_BUSINESS_RULES.md` using `pg` queries
7. Implement role-based access via API route middleware checking Auth.js session
8. Test all workflows against original PHP behavior using `pg` queries
9. Deploy to Vercel and perform cutover

- **Zustand** or **Redux** for complex form state (enrollment, grades)
- **Auth.js** - `useSession()` for authentication state
- **React Query** or **SWR** for data fetching and caching from `pg` queries

#### 6. Styling

- **Tailwind CSS** with design matching original AdminLTE
- Color palette: matching original AdminLTE colors
- Component library matching existing PHP UI elements
- Responsive design: mobile-first approach

#### 7. Performance

- Parameterized `pg` queries (prevent SQL injection, enable query caching)
- Server Components where possible (Next.js 13+)
- Connection pooling via `pg` pool
- Image optimization via S3
- Code splitting for page-level loading
- Target: Lighthouse score > 90 for key pages
  - [ ] `announcements.php` → `/announcements`
  - [ ] `requirements.php` → `/requirements`
  - [ ] `settings.php` → `/settings`
  - [ ] `enrollment.php` → `/enrollment`
- [ ] Migrate enrollment request CRUD operations using `pg` queries
- [ ] Migrate requirement types and submissions using `pg` queries
- [ ] Implement grade encoding forms with `pg` queries
- [ ] Set up React state management (Zustand or Redux)
- [ ] Connect all pages to PostgreSQL via `pg` package (parameterized queries)
- [ ] Implement Auth.js session management for auth state
- [ ] Set up API routes (`/api/*`) that proxy database queries

#### Phase 3: Advanced Workflows (Weeks 7-10)
- [ ] Migrate enrollment review/approval workflow
- [ ] Migrate grade verification workflow
- [ ] Implement student progression logic
- [ ] Set up S3-compatible file storage and API routes
- [ ] Implement file upload/download with signed URLs

#### Phase 4: Reports and Printing (Weeks 11-12)
- [ ] Build React components for all report types
- [ ] Set up Excel export using `exceljs` library with `pg` data queries
- [ ] Implement print views (CSS print, `window.print()`)
- [ ] Migrate remaining modules (faculty, subjects, etc.)
- [ ] Set up Tailwind CSS design system

#### Phase 5: Testing and Cutover (Weeks 13-14)
- [ ] End-to-end testing of all workflows
- [ ] Data validation and migration verification
- [ ] User acceptance testing
- [ ] Cutover from PHP to React
- [ ] Decommission legacy PHP application
# 12. React + Supabase Migration Plan

## Migration Overview

This document provides a step-by-step migration plan for rebuilding ERMIS using **Next.js, React, TypeScript, Tailwind CSS, Supabase PostgreSQL, Supabase Auth, Supabase Storage, and Vercel**.

### Migration Goal
Preserve all existing business rules and functionality from the PHP/ERMIS system while migrating to a modern React + Supabase stack. The migration must not change original business rules or omit existing functionality.

### Migration Phases

#### Phase 1: Foundation (Weeks 1-2)
- [ ] Set up Supabase project with PostgreSQL database
- [ ] Enable Supabase Auth (email/password, Google OAuth)
- [ ] Create storage buckets: `logos`, `covers`, `avatars`, `documents`
- [ ] Migrate core database tables: `users`, `student_list`, `acad_info`, `subject_list`, `course_list`
- [ ] Set up Row-Level Security (RLS) policies for initial roles
- [ ] Implement Supabase Auth login/registration pages (Next.js API routes)
- [ ] Verify authentication flow works correctly

#### Phase 2: Core Modules (Weeks 3-6)
- [ ] Build React pages for all student portal pages:
  - [ ] `dashboard.php` → `/dashboard`
  - [ ] `profile.php` → `/profile`
  - [ ] `subjects.php` → `/subjects`
  - [ ] `grades.php` → `/grades`
  - [ ] `announcements.php` → `/announcements`
  - [ ] `requirements.php` → `/requirements`
  - [ ] `settings.php` → `/settings`
  - [ ] `enrollment.php` → `/enrollment`
- [ ] Migrate enrollment request CRUD operations
- [ ] Migrate requirement types and submissions
- [ ] Implement grade encoding forms
- [ ] Set up React state management (Zustand or Redux)
- [ ] Connect all pages to Supabase via React Query or SWR
```

#### Phase 3: Advanced Workflows (Weeks 7-10)
- [ ] Migrate enrollment review/approval workflow
- [ ] Migrate grade verification workflow
- [ ] Implement student progression logic
- [ ] Set up Storage buckets and file uploads
```

#### Phase 4: Reports and Printing (Weeks 11-12)
- [ ] Build React components for all report types
- [ ] Set up Excel export using `exceljs` library
- [ ] Implement print views (CSS print, `window.print()`)
- [ ] Migrate remaining modules (faculty, subjects, etc.)
- [ ] Set up Tailwind CSS design system
```

#### Phase 5: Testing and Cutover (Weeks 13-14)
- [ ] End-to-end testing of all workflows
- [ ] Data validation and migration verification
- [ ] User acceptance testing
- [ ] Cutover from PHP to React
- [ ] Decommission legacy PHP application
```