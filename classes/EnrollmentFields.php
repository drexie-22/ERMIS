<?php
/** Required fields shared by the public application and staff creation forms. */
class EnrollmentFields {
    public static function required($portal = false) {
        $fields = ['firstname','middlename','lastname','course','year','gender','dob',
            'civil_status','nationality','religion','email','fb_name','contact','birthplace',
            'shs_name','shs_address','shs_year','strand_name','college_name','college_address',
            'college_year','course_name','father_name','father_address','father_number',
            'mother_name','mother_address','mother_number','guardian_name','guardian_address',
            'guardian_relationship','guardian_number','preferred_contact'];
        return array_merge($fields, $portal
            ? ['student_type','academic_year','semester','username','new_password','confirm_password']
            : ['vocational_name','vocational_address','vocational_year']);
    }

    /**
     * Validate enrollment input.
     * @param array $input
     * @param bool $portal true for the public application form; false for staff forms
     * @return void
     * @throws InvalidArgumentException
     */
    public static function validate($input, $portal = false) {
        // N/A groups use the same standardized values as the save handlers.
        foreach (['father','mother','guardian','middle','vocational','college','course'] as $parent) {
            if (!empty($input[$parent.'_na'])) {
                foreach (['name','address','number'] as $part) $input[$parent.'_'.$part] = 'N/A';
                // Vocational and College groups also have a 'year' field
                if (in_array($parent, ['vocational', 'college'], true)) {
                    $input[$parent.'_year'] = 'N/A';
                }
            }
        }
        $guardianNA = !empty($input['guardian_na']);
        if ($guardianNA) $input['guardian_relationship'] = 'N/A';

        // All enrollment descriptive and contact fields are always required for the
        // public form (and for staff forms when required by the original form design).
        // The $portal flag only controls the *extra* account-related fields.
        $middleNA = !empty($input['middle_na']);

        foreach (self::required($portal) as $field) {
            // Skip middlename validation when middle_na is checked
            if ($field === 'middlename' && $middleNA) continue;
            if (!isset($input[$field]) || !is_scalar($input[$field]) || preg_match('/^[\s\p{Z}]*$/u', (string)$input[$field])) {
                throw new InvalidArgumentException(ucfirst(str_replace('_',' ', $field)).' is required.');
            }
        }

        if (!filter_var(trim($input['email']), FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid email address.');
        $dob=DateTimeImmutable::createFromFormat('!Y-m-d', (string)$input['dob']);
        if (!$dob || $dob->format('Y-m-d') !== $input['dob']) throw new InvalidArgumentException('Enter a valid date of birth.');

        // Contact number: exactly 11 digits starting with 09.
        // "N/A" is accepted for all roles (guardian_na checkbox or placeholder).
        if (!$guardianNA) {
            $gn = $input['guardian_number'];
            if (!is_string($gn) || strtoupper(trim($gn)) !== 'N/A' && !preg_match('/\A09[0-9]{9}\z/', trim($gn))) {
                throw new InvalidArgumentException('Guardian contact number must contain exactly 11 digits and start with 09.');
            }
        }

        foreach (['gender'=>['Male','Female'], 'civil_status'=>['Single','Married','Widowed','Common-in-law'], 'preferred_contact'=>['1','2','3']] as $field=>$allowed) {
            if (!in_array((string)$input[$field], $allowed, true)) throw new InvalidArgumentException('Select a valid '.str_replace('_',' ', $field).'.');
        }
        if ($portal && !in_array($input['student_type'], ['regular','transferee'], true)) throw new InvalidArgumentException('Select a valid student type.');
        if ($portal && !$guardianNA && !in_array($input['guardian_relationship'], ['Father','Mother','Grandfather','Grandmother','Brother','Sister','Uncle','Aunt','Other'], true)) throw new InvalidArgumentException('Select a valid guardian relationship.');
        if ($portal && !$guardianNA && $input['guardian_relationship'] === 'Other' && (!is_scalar($input['guardian_relationship_other'] ?? null) || preg_match('/^[\s\p{Z}]*$/u', $input['guardian_relationship_other']))) throw new InvalidArgumentException('Other guardian relationship is required.');
    }
}
