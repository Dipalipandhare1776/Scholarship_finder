# ScholarMatch

ScholarMatch is a student scholarship eligibility checker built with Core PHP and MySQL.

## Local setup (XAMPP)

1. Copy the `ScholarMatch` folder into your XAMPP `htdocs` folder.
2. Start Apache and MySQL in XAMPP.
3. In phpMyAdmin, create/select a database named `scholar_match`.
4. Check `backend/db.php`. This project is configured for MySQL port `3307`, username `root`, and an empty password, based on the current local setup. Change these values if your XAMPP configuration differs.
5. If the tables do not exist, select `scholar_match`, open the SQL tab, and run the contents of `database/schema.sql`.
6. Open `http://localhost:8080/ScholarMatch/`.

## Test the authentication flow

- Registration: `http://localhost:8080/ScholarMatch/register.php`
- Login: `http://localhost:8080/ScholarMatch/login.php`
- Database test: `http://localhost:8080/ScholarMatch/test_connection.php`

Register a test account, log in, check the dashboard, then log out.

## Important

- Passwords are stored using PHP `password_hash()` and checked using `password_verify()`.
- Do not upload real student personal information or production passwords to a public GitHub repository.
- Scholarship records are not included yet. They will be imported later from a checked CSV file.
- `frontend/` is reserved for later frontend assets/pages; the current PHP pages are in the project root.
