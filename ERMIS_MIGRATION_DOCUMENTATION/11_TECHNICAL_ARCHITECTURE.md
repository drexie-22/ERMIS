# 11. Technical Architecture

## Architecture Overview

ERMIS is a legacy PHP web application following the Model-View-Controller (MVC) pattern, though with irregular implementation. The application is server-rendered HTML with AJAX for dynamic updates, using jQuery and AdminLTE 3 as the frontend framework.

## Technology Stack

### Backend
- **Language**: PHP 7.4+
### Backend

### Key PHP Classes (Core Business Logic)

### Frontend

- **Framework**: Next.js 13+ (App Router) / React 18
- **Language**: TypeScript
- **Styling**: Tailwind CSS (matching AdminLTE color palette)
- **Library**: jQuery (legacy), optionally removed in new pages
- **Data Tables**: jQuery DataTables (legacy), optionally replaced with React Table / TanStack Table
### Backend

### Authentication

- **Auth.js** - provides session management, email/password, GitHub, Google providers
- **Custom server-side authorization** - explicit role checks in API routes (`req.session.user.role`)
### File Storage

- **S3-compatible storage** (AWS S3, DigitalOcean Spaces, Cloudflare R2)
- **Presigned URLs** for secure file uploads and downloads
### Migration: mysqli-to-PostgreSQL

#### Data Type Mapping
| MySQL/MariaDB Type | PostgreSQL Type |
|-------------------|----------------|
| `int(30)` | `BIGINT` |
| `varchar(250)` | `VARCHAR(250)` |
| `text` | `TEXT` |
| `tinyint(1)` | `BOOLEAN` |
| `enum('a','b','c')` | `ENUM` or `TEXT` with CHECK constraint |
| `datetime` | `TIMESTAMP` |
| `decimal` | `NUMERIC` or `DECIMAL` |
| `json` | `JSONB` |

#### Schema Differences
1. **No AUTOINCREMENT in PostgreSQL**: Use `GENERATED ALWAYS AS IDENTITY`
2. **ENUM types**: PostgreSQL ENUM is stricter than MySQL; migration may use `TEXT` + CHECK constraint
3. **NULL handling**: PostgreSQL is stricter about NOT NULL constraints
4. **Stored procedures**: PostgreSQL uses `CREATE PROCEDURE`; MySQL migration may use functions

#### Migration Cautions
1. **Foreign keys**: PostgreSQL enforces FK constraints more strictly; migration must handle `ON DELETE CASCADE` carefully
2. **Triggers**: MySQL triggers may need conversion to PostgreSQL `CREATE TRIGGER` syntax
3. **Stored procedures**: Syntax differences between MySQL and PostgreSQL
4. **ENUM values**: Order and values must match exactly or use `TEXT` + CHECK

#### Migration Steps
1. Provision PostgreSQL database (Neon, ElephantDB, or self-hosted)
2. Set up Auth.js with email/password and GitHub providers
3. Migrate user records: `id`, `firstname`, `lastname`, `username`, `email`, `type`, `status`
4. Map `type` field to user roles in PostgreSQL
5. Implement Row-Level Security policies per role
6. Update login forms to use Auth.js SDK
7. Keep legacy PHP auth running during transition if needed
- **No Supabase Storage** - using standard S3-compatible services with `pg` for metadata metadata
- **File metadata stored in PostgreSQL** via `pg` queries
- **PostgreSQL Row Level Security** - optional alternative to app-level checks
- **No Supabase Auth** - using Auth.js standalone for flexibility and vendor independence
- **Language**: Node.js (migration target) / PHP 7.4+ (legacy)
- **Database**: PostgreSQL (migrated from MariaDB `sis_db` via `pg` package)
- **Web Server**: Node.js + Express / Next.js App Router
- **Extension**: `pg` (node-postgres) - parameterized queries, connection pooling
- **Notifications**: SweetAlert2, Toastr (legacy)
- **File Upload**: Node.js + `formidable` or `multer` + S3 SDK
- **Modals**: Custom `uni_modal()` function (legacy) or React Modal
- **Confirmations**: Custom `_conf()` function (legacy) or React confirm
| Class | Lines | Primary Responsibility |
|-------|-------|----------------------|
| `Master.php` | ~3974 | Central controller: enrollment, grades, academics, users, deadlines (legacy) |
| `Users.php` | ~1100 | User management: save, delete, toggle, reset password (legacy) |
| `Login.php` | ~850 | Authentication: staff/student login, registration, enrollment (legacy) |
| `Ajax.php` | ~1100 | AJAX endpoint handler: dashboard stats, notifications, enrollment actions (legacy) |
| `SystemSettings.php` | ~600 | System settings, userdata, flashdata, notifications (legacy) |
| `DBConnection.php` | ~120 | Database connection, query execution, upload validation (legacy - migrating to `pg`) |
| `EnrollmentWorkflow.php` | ~60 | Enrollment status constants and rules (legacy) |
| `AcademicHistory.php` | ~350 | Academic history read-only queries (legacy) |
| `StudentId.php` | ~30 | Student ID generation with MySQL GET_LOCK (legacy - migrating to pg atomic sequence) |
| `PrerequisiteService.php` | ~350 | Subject prerequisite checking (legacy, migrating to TypeScript) |
| `StudentRequirements.php` | ~300 | Student requirement types and submissions (legacy) |
|
### Frontend
- **Language**: PHP 7.4+ (legacy), Node.js (migration target)
- **Database**: PostgreSQL (migrated from MariaDB `sis_db`)
- **Web Server**: Node.js + Express / Next.js
- **Extension**: `pg` (node-postgres)
- **Database**: MariaDB 10.4+ (database name: `sis_db`)
- **Web Server**: Apache (XAMPP distribution)
- **Extension**: PHP mysqli (MySQL Improved)

### Key PHP Classes (Core Business Logic)
| Class | Lines | Primary Responsibility |
|-------|-------|----------------------|
| `Master.php` | ~3974 | Central controller: enrollment, grades, academics, users, deadlines |
| `Users.php` | ~1100 | User management: save, delete, toggle, reset password |
| `Login.php` | ~850 | Authentication: staff/student login, registration, enrollment |
| `Ajax.php` | ~1100 | AJAX endpoint handler: dashboard stats, notifications, enrollment actions |
| `SystemSettings.php` | ~600 | System settings, userdata, flashdata, notifications |
| `DBConnection.php` | ~120 | Database connection, query execution, upload validation |
| `EnrollmentWorkflow.php` | ~60 | Enrollment status constants and rules |
| `AcademicHistory.php` | ~350 | Academic history read-only queries |
| `StudentId.php` | ~30 | Student ID generation with MySQL GET_LOCK |
| `PrerequisiteService.php` | ~350 | Subject prerequisite checking |
| `StudentRequirements.php` | ~300 | Student requirement types and submissions |

### Frontend
- **Framework**: AdminLTE 3 (Bootstrap 4 based)
- **Library**: jQuery 3.x
- **Data Tables**: jQuery DataTables with Bootstrap 4 styling
- **Notifications**: SweetAlert2, Toastr
- **File Upload**: Native PHP `$_FILES` with GD image resizing
- **Modals**: Custom `uni_modal()` function using AJAX
- **Confirmations**: `_conf()` function with optional password confirmation

### File Storage
- **Location**: `uploads/` directory relative to application root
- **Types**: Logos (`logo-*.png`), covers (`cover-*.png`), avatars (`avatar-*.png`), documents
- **Validation**: `mime_content_type()` check for `image/png`/`image/jpeg`, GD extension check
- **Image Processing**: GD `imagecreatetruecolor()`, `imagecopyresampled()` for 200x200 resize

### Session Management
- **Mechanism**: PHP `$_SESSION`
- **Timeout**: Inactivity-based (heartbeat updates `last_activity` every 60 seconds)
- **Presence tracking**: `users.last_activity` column updated via AJAX heartbeat

## Directory Structure (Key Paths)

```
c:\xampp\htdocs\rmis\
├── classes/          # PHP business logic (30+ classes)
├── admin/            # Staff application (20+ modules)
├── student/          # Student portal (8 pages)
├── inc/              # Shared includes (header, footer, navigation, auth)
├── database/         # SQL schema and migration files
├── plugins/          # Frontend plugins (jQuery, Bootstrap, DataTables, etc.)
├── dist/             # Compiled assets (AdminLTE CSS/JS)
├── config.php        # Bootstrap: session, DB connection, timezone, heartbeat
├── index.php         # Application entry point (redirects to admin/login.php)
├── initialize.php    # Constants: base_url, base_app, DB configs
└── config.local.example.php  # Example local config override
```

## Data Flow

### 1. Page Request
1. User navigates to `admin/index.php?page=enrollment`
2. `admin/index.php` front controller loads `inc/navigation.php` and `inc/header.php`
3. Module file included (e.g., `admin/enrollment/index.php`)
4. Content rendered within `inc/footer.php` which includes all JS

### 2. AJAX Request
1. UI calls `$.ajax({url: _base_url_ + 'classes/Ajax.php?f=get_dashboard_stats', ...})`
2. `Ajax.php` `get_dashboard_stats()` method queries database
3. JSON response returned to success callback
4. UI updates dynamically (no page reload)

### 3. Form Submission

## Security Architecture

### Authentication
- **Password storage**: MD5 hash (legacy, weak by modern standards)
- **Login flow**: POST username/password → `classes/Login.php?f=login` → query `users` table
- **Role assignment**: `users.type` (1=Registrar, 2=EC, 3=Evaluator, 4=Faculty, 5=Student)
- **Session**: `$_SESSION['userdata']` stores user data after login
- **Password confirmation**: Required for delete operations (120-second window, 5-attempt limit)

### Authorization
- **Front controller**: `admin/index.php` lines 7-55 check role before loading module
- **AJAX endpoints**: Each class method checks role before processing
- **Module-level**: `?page=faculty` blocked for type 2, `?page=section` blocked for type 3
- **Database-level**: Limited FK constraints; most enforced in application code

### Input Validation
- **Server-side**: Each class validates input before processing
- **Client-side**: jQuery validation on forms (but server-side is authoritative)
- **SQL prevention**: Mixed use of prepared statements and `mysqli_real_escape_string`
- **File upload**: `DBConnection::upload_error()` checks type, GD extension, directory writability

### Known Security Issues

## PHP-to-React Feature Mapping

| ERMIS Feature | React/Supabase Equivalent |
|-------------|--------------------------|
| User authentication (login/logout) | Supabase Auth (email/password, Google OAuth) |
| Role-based access control | Supabase Row-Level Security (RLS) policies |
| Student management (CRUD) | Supabase `students` table + React forms |
| Enrollment workflow | Supabase `enrollment_requests` + React state management |
| Grade encoding | Supabase `subjects_history` + React forms |
| Grade verification | Supabase `subjects_history` status updates |
| Academic year management | Supabase `acad_info` + React forms |
| Requirements management | Supabase `requirement_types` + `student_requirements` |
| Reports and Excel export | Supabase queries + React Table + file download |
| File uploads | Supabase Storage |
| Notifications | Supabase Realtime / Pub/Sub |
```
- MD5 password hashing (should be bcrypt/argon2)
- No CSRF token validation on forms
- No API rate limiting
- Session fixation (no `session_regenerate_id()` after login)
- Mixed SQL implementation (prepared statements + escaping)
- Insufficient file upload validation
```
1. UI submits form via `$.ajax({url: _base_url_ + 'classes/Master.php?f=save_acad_info', data: formData, processData: false, contentType: false, ...})`

## mysqli-to-PostgreSQL Migration Considerations

### Data Type Mapping
| MySQL/MariaDB Type | Supabase PostgreSQL Type |
|-------------------|------------------------|
| `int(30)` | `INTEGER` |
| `varchar(250)` | `VARCHAR(250)` |
| `text` | `TEXT` |
| `tinyint(1)` | `BOOLEAN` |
| `enum('a','b','c')` | `ENUM` or CHECK constraint |
| `datetime` | `TIMESTAMP` |
| `decimal` | `NUMERIC` or `DECIMAL` |
| `json` | `JSONB` |

### Schema Differences
1. **No AUTOINCREMENT in PostgreSQL**: Use `GENERATED ALWAYS AS IDENTITY`
2. **ENUM types**: PostgreSQL ENUM is stricter than MySQL; migration may use TEXT + CHECK
3. **NULL handling**: PostgreSQL is stricter about NOT NULL constraints
4. **Stored procedures**: PostgreSQL uses `CREATE PROCEDURE`; MySQL migration may use functions

### Migration Cautions
1. **Foreign keys**: PostgreSQL enforces FK constraints more strictly; migration must handle `ON DELETE CASCADE` carefully
2. **Triggers**: MySQL triggers may need conversion to PostgreSQL `CREATE TRIGGER` syntax
3. **Stored procedures**: Syntax differences between MySQL and PostgreSQL
4. **ENUM values**: Order and values must match exactly or use TEXT + CHECK

### Migration Steps

## Authentication Migration

### Supabase Auth Features
- Email/password authentication
- Google OAuth integration
- Email confirmation
- Password recovery/reset
- Multi-factor authentication (optional)

### Migration Steps
1. Create Supabase project
2. Set up Auth with email/password
3. Migrate user records: `id`, `firstname`, `lastname`, `username`, `email`, `type`, `status`
4. Map `type` field to user roles in Supabase
5. Implement Row-Level Security policies per role
6. Update login forms to use Supabase Auth SDK
7. Keep legacy PHP auth running during transition if needed
```
1. Create Supabase project
2. Set up Auth with email/password
3. Migrate user records: `id`, `firstname`, `lastname`, `username`, `email`, `type`, `status`

## Role and Permission Migration

### Supabase Row-Level Security (RLS)

```sql
-- Example: Registrar can access all tables
CREATE POLICY "registrar_full_access" ON students FOR ALL
 TO registrar USING (true);

-- Example: Students can only view own data
CREATE POLICY "students_own_data" ON students FOR SELECT
 TO student USING (auth.uid() = user_id);
```

### Role Mapping
| ERMIS Type | Supabase Role | RLS Policies |
|-----------|-------------|-------------|
| 1 Registrar | `registrar` | Full access to all tables |
| 2 Enrollment Coordinator | `enrollment_coordinator` | Limited CRUD on enrollment, students |
| 3 Evaluator | `evaluator` | View-only on evaluator-related data |
| 4 Faculty | `faculty` | View own subjects, encode grades |
| 5 Student | `student` | View own data, submit enrollment |
```
4. Map `type` field to user roles in Supabase

## Database Schema Conversion

### Key Tables Conversion

**`users` table**:
```sql
-- MySQL
CREATE TABLE users (
  id INT PRIMARY KEY,
  firstname VARCHAR(250) NOT NULL,
  lastname VARCHAR(250) NOT NULL,
  username VARCHAR(255) NOT NULL,
  password VARCHAR(255) NOT NULL,  -- MD5 hash, to be bcrypt'd
  type TINYINT NOT NULL DEFAULT 0,
  status TINYINT NOT NULL DEFAULT 1,
  -- ...
);

-- PostgreSQL equivalent
CREATE TABLE users (
  id SERIAL PRIMARY KEY,
  firstname VARCHAR(250) NOT NULL,
  lastname VARCHAR(250) NOT NULL,
  username VARCHAR(255) NOT NULL,
  password VARCHAR(255) NOT NULL,  -- Will be bcrypt hash
  type SMALLINT NOT NULL DEFAULT 0,
  status SMALLINT NOT NULL DEFAULT 1,
  -- ...
);

## File Storage Migration

### Supabase Storage Buckets
| Bucket Name | Purpose | Allowed MIME Types |
|-----------|---------|-------------------|
| `logos` | System logos | `image/png`, `image/jpeg` |
| `covers` | System cover images | `image/png`, `image/jpeg` |
| `avatars` | User avatars | `image/png`, `image/jpeg` |
| `documents` | Student requirement files | `application/pdf`, `image/*`, `application/msword` |

### Migration Steps
1. Create Supabase project with Storage
2. Create buckets: `logos`, `covers`, `avatars`, `documents`
3. Migrate existing files from `uploads/` to Supabase Storage
4. Update PHP code to use Supabase Storage SDK instead of local file functions
5. Update database `file_path` columns to reference Supabase Storage URLs
6. Keep local `uploads/` directory readable during transition
```
```

**`student_list` table**:
```sql
-- MySQL
CREATE TABLE student_list (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR NOT NULL,
  firstname VARCHAR VARCHAR NOT NULL,
  -- ...
  student_type ENUM('regular', 'transferee') NOT NULL DEFAULT 'regular',
  delete_flag INT NOT NULL DEFAULT 0,
  -- ...
);

-- PostgreSQL

## Security Considerations

### Supabase Security Features
- **RLS policies**: Per-role data access
- **JWT validation**: All authenticated requests validated via Supabase JWT
- **Storage policies**: Per-bucket file access controls
- **Password hashing**: Supabase Auth uses bcrypt by default

### Migration Security Checklist
- [ ] Migrate passwords with bcrypt hashing (not MD5)
- [ ] Set up RLS policies for all tables
- [ ] Configure Storage bucket policies
- [ ] Test all role-based access scenarios
- [ ] Validate file upload/download workflows
- [ ] Test enrollment workflow end-to-end
- [ ] Test grade encoding/verification workflow
- [ ] Test report generation and export
```
CREATE TABLE student_list (

## Potential Compatibility Problems

### 1. AJAX Endpoint Migration
Current ERMIS relies heavily on PHP AJAX endpoints (`?f=action`). React will need:
- New API routes (Express.js, FastAPI, or Supabase Edge Functions)
- OR use Supabase REST API + Realtime
- OR maintain legacy PHP endpoints alongside React app

### 2. Session Migration
- PHP sessions → Supabase Auth JWT
- No native session sharing between PHP and React
- Must implement auth token validation in React app

### 3. Excel Export Migration
- PHPExcel/PhpSpreadsheet → React Table + file download
- May need to recreate Excel generation in Node.js (e.g., `exceljs` library)
- Or keep PHP backend for Excel export and React for UI

### 4. Report Generation
- Current: PHP generates Excel reports
- React: Would need chart libraries (Chart.js, ApexCharts) or keep PHP backend
- Consider: React component for data display + PHP endpoint for Excel export

### 5. Grade Verification Workflow
- Current: PHP classes with complex state management
- React: State management with Redux/Zustand + Supabase realtime for status updates
- Complex workflow (pending → submitted → verified → approved) needs careful state design

### 6. Enrollment Workflow Migration
- Current: PHP-driven with multiple statuses and evaluator flow
- React: Complex form state + Supabase mutations
- Must preserve: status flow, evaluator authorization, subject selection logic

### 7. Student ID Generation
- Current: MySQL `GET_LOCK()` for atomic sequence
- React/Supabase: Use Supabase UUID or auto-increment in PostgreSQL
- Must ensure uniqueness across academic years

### 8. Prerequisite Service Migration
- Current: `PrerequisiteService.php` with complex logic
- React: Same logic in TypeScript, or keep as backend service
- Decision: Extract as Node.js service or replicate in TypeScript

## Recommended Migration Approach

### Phase 1: Foundation (Weeks 1-2)
- [ ] Set up Supabase project with Auth and Database
- [ ] Migrate core tables (users, student_list, acad_info)
- [ ] Implement Supabase Auth login/registration
- [ ] Set up RLS policies for initial roles

### Phase 2: Core Modules (Weeks 3-6)
- [ ] Build React pages for: dashboard, profile, subjects, grades
- [ ] Migrate enrollment request CRUD
- [ ] Migrate requirement types and submissions
- [ ] Implement grade encoding forms

### Phase 3: Advanced Workflows (Weeks 7-10)
- [ ] Migrate enrollment review/approval workflow
- [ ] Migrate grade verification workflow
- [ ] Implement student progression logic
- [ ] Set up Storage buckets and file uploads

### Phase 4: Reports and Printing (Weeks 11-12)
- [ ] Build React components for reports
- [ ] Set up Excel export (exceljs library)
- [ ] Implement print views
- [ ] Migrate remaining modules (faculty, subjects, etc.)

### Phase 5: Testing and Cutover (Weeks 13-14)
- [ ] End-to-end testing of all workflows
- [ ] Data validation and migration verification
- [ ] User acceptance testing
- [ ] Cutover from PHP to React
- [ ] Decommission legacy PHP application

### Success Criteria
- All 20+ modules functional in React
- Role-based access working correctly
- Data integrity preserved (no lost or corrupted records)
- Student and staff acceptance of new UI
- No critical bugs in production
- Performance comparable to or better than PHP application
```
  id SERIAL PRIMARY KEY,
  student_id VARCHAR NOT NULL,
  firstname VARCHAR NOT NULL,
  -- ...
  student_type TEXT NOT NULL DEFAULT 'regular',  -- or ENUM
  delete_flag BOOLEAN NOT NULL DEFAULT FALSE,  -- or INT NOT NULL DEFAULT 0
  -- ...
);
```

**`acad_info` table** (singleton):
```sql
-- MySQL
CREATE TABLE acad_info (
  id INT PRIMARY KEY,
  school_year VARCHAR NOT NULL,
  semester VARCHAR NOT NULL
);

-- PostgreSQL (with upsert pattern)
CREATE TABLE acad_info (
  id SERIAL PRIMARY KEY,
  school_year VARCHAR NOT NULL,
  semester VARCHAR NOT NULL
);
```

**`enrollment_requests` table**:
- Complex enum status values need migration
- FK to `student_list` and `users`

**`subjects_history` table**:
- Grade data with verification status
- FK to `student_list` and `subject_list`
```
5. Implement Row-Level Security policies per role
6. Update login forms to use Supabase Auth SDK
7. Keep legacy PHP auth running during transition if needed
```
2. `Master.php` `save_acad_info()` method processes form data
3. AJAX `FormData` upload handles file uploads via `SystemSettings.php`
4. JSON success/error response returned
5. Page may reload or show success message
```
- **Destroy**: `classes/invalidate_session.php` unsets session data