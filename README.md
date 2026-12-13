php artisan serve --host=127.0.0.1 --port=8001
php artisan queue:listen --tries=1
npm run dev -- --port 5172

php artisan test --compact tests/Feature/InternalWorkflowRoleTest.php tests/Feature/UserDatabaseImportTest.php tests/Feature/AttendanceLoginTest.php
