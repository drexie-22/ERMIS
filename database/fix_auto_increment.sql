-- Fix for missing AUTO_INCREMENT on id columns
-- This will allow new records to be inserted without specifying an id

-- Fix student_list table
ALTER TABLE `student_list` 
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT;

-- Fix academic_history table
ALTER TABLE `academic_history` 
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT;

-- Fix subjects_history table
ALTER TABLE `subjects_history` 
  MODIFY `id` int(32) NOT NULL AUTO_INCREMENT;

-- Fix year_level table (if needed)
ALTER TABLE `year_level` 
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT;