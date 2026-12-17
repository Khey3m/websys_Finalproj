# Portfolio review — 17 December 2026

Separate portfolio/refinement checkout. The original project, existing databases, and real student records were not changed.

## Executed

- Clean schema and fictional seed on a separate MariaDB cluster.
- 13 HTTP tests passed with no skips: anonymous/other-user lookup rejection, session ID renewal, CSRF, ownership for deletion/documents, private route protection, correct export formats/isolation, CSV formula protection, persisted CRUD, document validation/upload/download/deletion, and POST sign-out.
- PHP syntax checks passed on all application/setup scripts.
- Chrome: dashboard, student list, registration, profile, settings at 320, 390, 800, and 1440 pixels.
- All 20 page/width combinations had no horizontal page overflow or detected JavaScript exceptions.
- Phone menu open and Escape passed.

Review found and fixed student-list grid and settings search overflow. A registration label edit briefly introduced a PHP syntax error; it was corrected before the final syntax/HTTP/browser run.

## Limits

The development router was exercised. Apache/other-host rules need verification on the selected host. This is not a comprehensive security audit or accessibility conformance report. No public deployment was created.

## Reproduce

Start the fictional demo. Run python tests/http-smoke.py. Tests create/remove only their own temporary records/documents and retain the seeded baseline. Stop using tools/Stop-PortfolioDemo.ps1.
