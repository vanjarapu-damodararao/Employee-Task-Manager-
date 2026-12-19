# Employee Task Manager

## Install

**Local XAMPP**
1. Extract the folder to `C:\xampp\htdocs\employee-task-manager`.
2. Start Apache and MySQL. Import `database.sql` in phpMyAdmin.
3. Check the database name and login in `config/database.php`. Re-import `database.sql` on an existing install to apply schema updates.
4. Run the seeder from Command Prompt:  
   `C:\xampp\php\php.exe C:\xampp\htdocs\employee-task-manager\seed.php`
5. Open `http://localhost/employee-task-manager/login.php`.

**Web server**
Upload the folder, import `database.sql`, set the database details in `config/database.php`, and set `BASE_URL` in `includes/auth.php` to the app's URL path. Run `php /path/to/employee-task-manager/seed.php` in the server terminal, then open `/login.php`. The seeder only runs from the command line; remove it after setup.

## Test logins

- Admin: `admin@example.com` / `Admin@123`
- Employee 1: `employee1@example.com` / `Employee@123`
- Employee 2: `employee2@example.com` / `Employee@123`

Change these sample passwords before using the app beyond local testing.
