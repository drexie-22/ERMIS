# 09. Reports and Printing

## Report Names

### Enrollment Report
- **URL**: `admin/index.php?page=report/enrollment_report`
- **File**: `admin/report/enrollment_report.php`
- **Data source**: `enrollment_requests`, `student_list`, `subject_list`, `course_list`
- **Filters**: Academic year, semester, course
- **Export**: Excel (PHPExcel/PhpSpreadsheet)
- **Templates**: `Sample-Template-Enrolment-Report.xlsx`

### Promotional Report
- **URL**: `admin/index.php?page=report/promotional_report`
- **File**: `admin/report/promotional_report.php`
- **Data source**: `student_progression`, `student_list`, `academic_history`
- **Filters**: Academic year, course
- **Export**: Excel (PHPExcel/PhpSpreadsheet)
- **Templates**: `Sample-Template-Promotional-Report.xlsx`

### Student Profile Report
- **URL**: `admin/index.php?page=report/student_profile`
- **File**: `admin/report/student_profile.php`
- **Data source**: `student_list`, `academic_history`, `subjects_history`
- **Filters**: Student selection, academic year
- **Export**: Excel (`excel_profile.php`)

### Rendered Time Summary
- **URL**: `admin/index.php?page=reports/by_employee`
- **Data source**: `report_list`

### Time Alloted Per Project
- **URL**: `admin/index.php?page=reports/date_wise`
- **Data source**: `report_list`

## Filters

### Academic Year Selection
- Selected from `acad_info` table
- Displayed in most report pages
- Academic year format: `YYYY-YYYY` (e.g., `2025-2026`)
- Stored in `acad_info.school_year`

### Semester Selection
- Values: `First Semester`, `Second Semester`, `Third Semester`, `Summer`
- Used to filter period-specific data
- Stored in `acad_info.semester` and `academic_history.semester`

### Course Selection
- From `course_list` table
- Filters subjects and enrollment data
- Used in enrollment reports and subject reports

### Student Selection
- Individual student ID
- Used in student profile and grade reports
- Filters data to a single student

## Academic-Year Selection

Most reports use the current active academic year from `acad_info`:
```sql
SELECT * FROM acad_info ORDER BY id DESC LIMIT 1
```

Some reports allow selecting a specific academic year for historical reporting.

## Semester Selection

Reports can filter by semester:
- `First Semester`
- `Second Semester`
- `Third Semester`
- `Summer`

## Academic-Year and Semester Selection

### Academic-Year Selection

Most reports use the current active academic year from `acad_info`:
```sql
SELECT * FROM acad_info ORDER BY id DESC LIMIT 1
```

Some reports allow selecting a specific academic year for historical reporting.

## Semester Selection

Reports can filter by semester:
- `First Semester`
- `Second Semester`
- `Third Semester`
- `Summer`

The semester format is normalized from the `semester` column which may store `1st Semester`, `2nd Semester`, `3rd Semester` (aliases).

## Student Data Sources

### Student List (`student_list`)
- Core student records
- Personal information, contact info, addresses
- Course, year level, student type

### Academic History (`academic_history`)
- Per-period academic records
- Course, year, semester, status, end_status
- Used for academic status and promotion tracking

### Enrollment Requests (`enrollment_requests`)
- Enrollment applications
- Student type (regular/transferee)
- Academic year, semester, course, year
- Status tracking through workflow


## Calculations

### GWA (General Weighted Average)
Computed using `AcademicGwa` class:
```php
$accumulator['weighted'] += (float)$finalGrade * (float)$units;
$accumulator['units'] += (float)$units;
$gwa = $accumulator['weighted'] / $accumulator['units'];
```
- Only approved final grades (`final_approval_status = 'approved'`) are included
- Division by zero returns null
- Format: `number_format($value, 2, '.', '')`

### Final Grade Computation
```php
(final_grade_1) = (prelim_grade + midterm_grade + initial_grade) / 3
```
- All three grades must be numeric (50-100 or 1-5 scale)
- If any grade is null/empty, final grade computation may result in empty

### Grade Submission Deadline Status
Auto-computed:
- **Upcoming**: Current time < start_date
- **Open**: start_date <= current time <= deadline
- **Closed**: Current time > deadline
- Auto-updated by migration SQL for expired deadlines
### Subjects History (`subjects_history`)
- Grade records per student per period
- Prelim/midterm/final grades
- Verification and approval status

### Subject for Report (`subject_for_report`)
- Subject enrollment snapshots per student per period
- Used for reporting and grade computation

The semester format is normalized from the `semester` column which may store `1st Semester`, `2nd Semester`, `3rd Semester` (aliases).

## Export Formats

### Excel Export
- **Tool**: PHPExcel/PhpSpreadsheet
- **Templates**: Pre-formatted Excel files
  - `Format-of-Student-Profile.xlsx`
  - `Sample-Template-Enrolment-Report.xlsx`
  - `Sample-Template-Promotional-Report.xlsx`
- **Data mapping**: Report data queried from database, written to Excel templates

### HTML Print Views
- **Method**: `window.print()` in browser
- **CSS**: Print-specific CSS hides non-print elements
- **Classes**: `admin/students/view_student.php` includes print view
- **Content**: Student records, academic history, subject history

### PDF Generation
- Not explicitly implemented as PDF output
- HTML print views serve as the primary "print" functionality
- Export to Excel is the primary data export format

## Printing Layouts

### Student Profile Print
- **File**: `admin/students/view_student.php`
- **Content**: Student personal info, academic history, subject history
- **Activation**: Click "Print" button → opens print window
- **Hiding**: Non-print elements have `class="no-print"`

### Report Print
- **Method**: Browser print dialog
- **Content**: Report data as displayed on screen
- **Customization**: Print-specific CSS may adjust layout

## Known Report Issues

### Issue: Excel Templates May Not Match Data
- PHPExcel/PhpSpreadsheet template columns may not align with database query columns
- May require template adjustment or data column reordering

### Issue: Report Filters May Not Work as Expected
- Some report pages have filter dropdowns that depend on specific table structures
- Academic year/semester filters may need manual SQL parameter adjustment

### Issue: Promotional Report Eligibility Logic
- Promotion eligibility depends on `student_progression` table and grade completion
- Some students may be incorrectly classified as ineligible due to historical data anomalies