@echo off
setlocal EnableDelayedExpansion
set COOKIE_STUDENT=C:\xampp\tmp_sc.txt
set COOKIE_ADMIN=C:\xampp\tmp_ac.txt
set POST_STUDENT=C:\xampp\htdocs\rmis\tmp_post.txt
set POST_ADMIN=C:\xampp\htdocs\rmis\tmp_admin.txt

echo === TEST 1: Unauthenticated access to student dashboard ===
curl -s -o NUL -w "HTTP %%{http_code} redirect=%%{redirect_url}" http://localhost/rmis/student/index.php
echo.

echo === TEST 2: Student (logged in) access admin panel ===
curl -s -b %COOKIE_STUDENT% -o NUL -w "HTTP %%{http_code} redirect=%%{redirect_url}" http://localhost/rmis/admin/index.php
echo.

echo === TEST 3: Admin login then access admin panel ===
curl -s -c %COOKIE_ADMIN% -X POST --data-binary @%POST_ADMIN% http://localhost/rmis/classes/Login.php?f=login > NUL
curl -s -b %COOKIE_ADMIN% -o NUL -w "Admin panel HTTP %%{http_code}" http://localhost/rmis/admin/index.php
echo.

echo === TEST 4: Student accessing all student pages ===
for %%p in (dashboard profile evaluation grades enrollment academic_records notifications deadlines) do (
  curl -s -b %COOKIE_STUDENT% -o NUL -w "%%p=%%{http_code} " http://localhost/rmis/student/index.php?page=%%p
)
echo.
