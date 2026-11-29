# Section Naming Logic Update - Implementation Plan

## Overview
Update the section assignment and section naming logic across the entire RMIS system to automatically generate the student's final section label based on Course/Program + Year Level + Section.

## Current State Analysis

### Database Schema
- `section_list`: id, course_id, year_id, section_name
- `student_list`: section_id (FK to section_list.id)
- `faculty_subject`: section_id (FK to section_list.id)

### Current Section Naming (from migration_sections.sql)
- BSCS (course_id=11): '1', '2', '3', '4' (just year numbers)
- BSHM (course_id=14): 'HM1A', 'HM1B', 'HM1C', 'HM2A', etc.
- BSCrim (course_id=13): 'Alpha', 'Bravo', 'Charlie', 'Delta', 'Echo', 'Foxtrot', 'Golf'

### Target Section Naming
- BSCS: **BSCS-1**, **BSCS-2**, **BSCS-3**, **BSCS-4** (year level only)
- BSHM: **HM1-A**, **HM1-B**, **HM1-C**, **HM2-A**, etc. (year + letter with hyphen)
- BSCrim: **BSCRIM-1-ALPHA**, **BSCRIM-1-BRAVO**, etc. (course + year + section name)

## Implementation Strategy

### Phase 1: Database Migration
1. Create a migration script to update existing section names to the new format
2. Normalize old values (e.g., HM1A → HM1-A, BSCS1 → BSCS-1)
3. Update section_list table with new section_name values

### Phase 2: Backend Logic Update
1. Add helper methods to Master.php for section name generation
2. Update save_student() to auto-generate section based on course + year + section
3. Update save_section() to use new naming format
4. Add AJAX endpoint for loading sections by course and year

### Phase 3: Frontend Form Updates
1. Update enrollment forms to show simplified section selection
2. Add JavaScript to auto-generate final section name
3. Update section dropdowns to load based on course + year selection
4. Show preview of final section name

### Phase 4: Display Logic Update
1. Update all student list displays to show formatted section names
2. Update reports to use new section format
3. Update filtering and search to work with new format
4. Update faculty assignment displays

## Detailed Implementation

### 1. Database Migration Script

File: `database/migrate_section_naming.sql`

```sql
-- Update BSCS sections: '1' → 'BSCS-1', '2' → 'BSCS-2', etc.
UPDATE section_list sl
JOIN course_list cl ON sl.course_id = cl.id
JOIN year_level yl ON sl.year_id = yl.id
SET sl.section_name = CONCAT('BSCS-', yl.year)
WHERE cl.description LIKE '%Computer Science%'
  AND sl.section_name IN ('1', '2', '3', '4');

-- Update BSHM sections: 'HM1A' → 'HM1-A', 'HM1B' → 'HM1-B', etc.
UPDATE section_list sl
JOIN course_list cl ON sl.course_id = cl.id
JOIN year_level yl ON sl.year_id = yl.id
SET sl.section_name = CONCAT('HM', yl.year, '-', RIGHT(sl.section_name, 1))
WHERE cl.description LIKE '%Hospitality%'
  AND sl.section_name REGEXP '^HM[1-4][A-C]$';

-- Update Criminology sections: 'Alpha' → 'BSCRIM-1-ALPHA', etc.
UPDATE section_list sl
JOIN course_list cl ON sl.course_id = cl.id
JOIN year_level yl ON sl.year_id = yl.id
SET sl.section_name = CONCAT('BSCRIM-', yl.year, '-', UPPER(sl.section_name))
WHERE cl.description LIKE '%Criminology%'
  AND sl.section_name IN ('Alpha', 'Bravo', 'Charlie', 'Delta', 'Echo', 'Foxtrot', 'Golf');
```

### 2. Backend Helper Methods

File: `classes/Master.php`

Add new methods:

```php
/**
 * Generate the final section name based on course, year level, and section letter
 */
function generate_section_name($course_id, $year_id, $section_letter = '') {
    $course_qry = $this->conn->query("SELECT * FROM course_list WHERE id = '{$course_id}' LIMIT 1");
    $course = $course_qry->fetch_assoc();
    
    $year_qry = $this->conn->query("SELECT * FROM year_level WHERE id = '{$year_id}' LIMIT 1");
    $year = $year_qry->fetch_assoc();
    
    $year_num = $year['year'];
    $course_code = $this->get_course_code($course['description']);
    
    switch($course_code) {
        case 'BSCS':
            return "BSCS-{$year_num}";
        case 'BSHM':
            return "HM{$year_num}-{$section_letter}";
        case 'BSCRIM':
            return "BSCRIM-{$year_num}-" . strtoupper($section_letter);
        default:
            return "{$course_code}-{$year_num}-" . strtoupper($section_letter);
    }
}

/**
 * Get course code from course description
 */
function get_course_code($description) {
    $description = strtoupper($description);
    
    if(strpos($description, 'COMPUTER SCIENCE') !== false) return 'BSCS';
    if(strpos($description, 'HOSPITALITY') !== false) return 'BSHM';
    if(strpos($description, 'CRIMINOLOGY') !== false) return 'BSCRIM';
    if(strpos($description, 'EDUCATION') !== false) return 'BSED';
    if(strpos($description, 'BUSINESS') !== false) return 'BSBA';
    if(strpos($description, 'ACCOUNTANCY') !== false) return 'BSA';
    if(strpos($description, 'INFORMATION TECHNOLOGY') !== false) return 'BSIT';
    
    return substr($description, 0, 4);
}

/**
 * Get or create section ID based on course, year, and section letter
 */
function get_or_create_section($course_id, $year_id, $section_letter = '') {
    $section_name = $this->generate_section_name($course_id, $year_id, $section_letter);
    
    $qry = $this->conn->query("SELECT id FROM section_list WHERE course_id = '{$course_id}' AND year_id = '{$year_id}' AND section_name = '{$section_name}' LIMIT 1");
    
    if($qry && $qry->num_rows > 0) {
        return $qry->fetch_assoc()['id'];
    }
    
    $this->conn->query("INSERT INTO section_list (course_id, year_id, section_name) VALUES ('{$course_id}', '{$year_id}', '{$section_name}')");
    return $this->conn->insert_id;
}
```

### 3. AJAX Endpoint (classes/Ajax.php)

Add new method `get_sections_for_enrollment()` and helper `get_sections_for_course_year()`.

Add to switch statement:
```php
case 'get_sections_for_enrollment':
    echo $ajax->get_sections_for_enrollment();
    break;
```

### 4. Frontend JavaScript (assets/js/section_handler.js)

New class `SectionHandler` that:
- Loads sections when course/year changes via AJAX
- Auto-selects section for courses with single option (BSCS)
- Shows preview of final section name

### 5. Form Updates

**Enrollment Form:**
- Add `section_preview` div
- Include `section_handler.js`

**Student Management:**
- Update `save_student()` to use `get_or_create_section()`

### 6. Display Updates

Update all student list displays to show `section_list.section_name` directly.

## Files to Modify

### Backend
1. `classes/Master.php` - Add helper methods
2. `classes/Ajax.php` - Add AJAX endpoint
3. `database/migrate_section_naming.sql` - Migration script

### Frontend
4. `assets/js/section_handler.js` - New file
5. `enrollment.php` - Update form
6. `student_list.php` - Update form

### Display
7. All files displaying student lists with sections
8. Faculty assignment pages
9. Grade encoding pages
10. Reports pages

## Verification Testing

Test cases:
1. BSCS + 1st Year → **BSCS-1**
2. BSCS + 2nd Year → **BSCS-2**
3. Hospitality + 1st Year + A → **HM1-A**
4. Hospitality + 2nd Year + A → **HM2-A**
5. Change year level → section updates automatically
6. Save and refresh → section remains correct
7. Reports use same section names
8. Filters return correct students
9. No unrelated functionality broken

## Implementation Order

1. Create and run database migration script
2. Add helper methods to Master.php
3. Add AJAX endpoint to Ajax.php
4. Create section_handler.js
5. Update enrollment forms
6. Update student management forms
7. Update display logic in all modules
8. Test all functionality

## Risk Mitigation

1. **Backup database** before running migration
2. **Preserve old section IDs** - only update names
3. **Maintain foreign key relationships**
4. **Gradual rollout** - update one module at a time
