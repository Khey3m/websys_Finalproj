# Student Track

A PHP/MySQL academic student management application by Kheirt Michael Sumael. Users manage their own student records, enrollment statistics, private documents, and exports.

This branch also supports a Supabase PostgreSQL deployment with database-backed sessions and private documents. See [the separate-project deployment guide](docs/SUPABASE_DEPLOYMENT.md). The root Dockerfile serves the original PHP application on Vercel's Container runtime.

## Local fictional demo

Requires PHP 8.2+ with mysqli/fileinfo and MariaDB binaries. The Windows launcher uses an existing XAMPP installation at C:\\xampp; use -XamppRoot for another location.

```powershell
powershell -NoProfile -File tools/Start-PortfolioDemo.ps1
```

Open http://localhost:4182. Fictional accounts:
- reviewer / PortfolioDemo!42
- second-reviewer / PortfolioDemo!42

The users have different records to demonstrate ownership. Changes persist across restarts. Stop with tools/Stop-PortfolioDemo.ps1.

The launcher creates its own MariaDB data directory under .portfolio-demo/mysql on 127.0.0.1:53317. It does not reuse an existing XAMPP database directory/service. This local cluster uses a passwordless root account for fictional data and must remain loopback-only.

## What changed

- Reproducible schema, seed tool, environment configuration, and demo launchers.
- Sign-in/ownership checks on student lookup.
- Shared session handling, ID renewal on sign-in/password change, POST CSRF validation, and POST-only sign-out.
- Private document storage, owner checks, content validation, and random storage names.
- Corrected registration/profile field bindings.
- Real spreadsheet XML labels and CSV formula protection.
- Responsive navigation, registration labels, export buttons, and removal of inactive settings controls.

## Walkthrough

Sign in as reviewer. Add a fictional student, search, open/edit its profile, upload/download a supported fictional document, and export the records. Sign out and use second-reviewer to confirm that the first user's records do not appear.

## Verification

```powershell
python tests/http-smoke.py
```

**13 real-HTTP checks passed**, covering sessions, CSRF, record ownership, CRUD persistence, document upload/download/delete, private paths, and exports. PHP syntax checks passed. Chrome checks covered five screens at 320, 390, 800, and 1440 pixels with no page overflow or detected JavaScript exceptions.

See [review evidence](docs/PORTFOLIO_REVIEW.md).

## Separate deployment configuration

db.php reads process environment variables STUDENT_TRACK_DB_HOST, STUDENT_TRACK_DB_PORT, STUDENT_TRACK_DB_NAME, STUDENT_TRACK_DB_USER, and STUDENT_TRACK_DB_PASSWORD.

Apply database/schema.sql explicitly to a new database. tools/setup-demo.php is CLI-only and restricted to portfolio database names.

Use a dedicated restricted database account, HTTPS, and protected-path rules on the chosen host. router.php is for the PHP development server. Apache .htaccess protects configuration/private/development paths; verify equivalent rules on the actual host.

This branch has not been publicly deployed or independently security-audited.
