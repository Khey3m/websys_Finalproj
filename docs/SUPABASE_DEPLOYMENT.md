# Separate Supabase project and PHP container

The public demo uses the original PHP application with PostgreSQL support. MySQL remains supported for the existing local demo. Vercel's Container runtime runs the root Dockerfile; no community PHP function runtime is required.

## Database isolation

Create a NEW project named `portfolio-demos` in the user's FIBECO app organization, after resolving the organization ID from the authenticated Supabase account. Never reuse the production FIBECO project. Supabase access is required before this remote step can be executed; preparing this code does not create a hosted database.

Apply `database/postgres.sql`, then `database/demo-limits.sql`, as the new project's migration administrator. The application has a private `student_track` schema and a `student_track_app` role with no superuser, role-management, database-creation, or RLS-bypass privileges. Assign that role a generated login password separately and save it only in the host's environment secrets.

Application tables have RLS enabled and a policy only for the server role. They are not browser Data API tables. User ownership and CSRF checks run in PHP, as in the original application; this is not a migration to Supabase Auth. The database role's credential must never be embedded in HTML, JavaScript, an APK, or a source archive.

## Hosting environment

| Variable | Setting |
| --- | --- |
| `STUDENT_TRACK_DB_DRIVER` | `pgsql` |
| `STUDENT_TRACK_DB_HOST` | The new project's actual Session pooler hostname |
| `STUDENT_TRACK_DB_PORT` | `5432` |
| `STUDENT_TRACK_DB_NAME` | `postgres` for Supabase |
| `STUDENT_TRACK_DB_USER` | `student_track_app.PROJECT_REF` for the shared pooler |
| `STUDENT_TRACK_DB_PASSWORD` | Generated application-role secret |
| `STUDENT_TRACK_DB_SSLMODE` | `require`, or `verify-full` with the matching root certificate |
| `STUDENT_TRACK_DB_SSLROOTCERT` | Certificate file path when using a supplied CA |
| `STUDENT_TRACK_TRUST_PROXY` | `1` only behind the trusted hosting proxy |
| `STUDENT_TRACK_DEMO` | `1` |
| `STUDENT_TRACK_PUBLIC_DEMO` | `1` |

Use the **Session pooler**, because the PDO connections set a per-connection schema search path and use prepared statements. Copy its hostname from the newly created project rather than guessing a region-derived hostname.

Run `tools/setup-demo.php` through CLI only, with `STUDENT_TRACK_SKIP_SCHEMA_SETUP=1` and `STUDENT_TRACK_DEMO_SEED_PROJECT_REF` equal to the verified NEW project reference. Its seed guard checks the dedicated database name or matching Supabase host/pooler username. Existing users cause the seed to preserve all records rather than reset them.

## Container persistence

PostgreSQL stores student records, hashed PHP session identifiers and session payloads, and private document bytes. Multiple PHP instances therefore share sessions and documents, and container replacement does not discard uploads. Uploaded documents remain behind the owner-checked PHP download route. No public filesystem upload path exists.

The public demo uses shared fictional reviewer accounts. Public account creation and account-setting changes are blocked. SQL triggers cap the dataset at 100 students and 20 MiB of documents; each document is limited to 5 MiB. Session garbage collection removes expired database sessions.

The Apache configuration serves only the intended PHP routes and static assets. Configuration, helper code, SQL, and private paths are denied. Container and source archives exclude local databases, private uploads, Git metadata, and environment files.

## Verification executed locally

- All PHP syntax checks passed.
- 13 HTTP checks passed against the existing MySQL demo.
- The same 13 HTTP checks passed against a separate local PostgreSQL database using the restricted application role.
- 8 additional real-HTTP checks passed across two PHP instances and a process restart: session reuse, document persistence, owner isolation, shared deletion, account guards, and cross-instance sign-out.
- Transactional SQL probes confirmed that a non-server role reads zero rows from all four private tables, even with temporary SELECT/schema grants, and that the application role has no elevated server privileges. The temporary probe role/grants were rolled back.
- GitHub Actions includes both database backends and builds/runs the actual PHP/Apache container. Consult the current run before claiming remote-container acceptance.

Remote Supabase provisioning, hosted TLS/session behavior, and the final Vercel URL must be recorded after authenticated deployment succeeds.

References: [Vercel Container runtime](https://vercel.com/docs/functions/runtimes/container), [Supabase PostgreSQL connection modes](https://supabase.com/docs/guides/database/connecting-to-postgres).
