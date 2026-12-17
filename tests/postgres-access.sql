\set ON_ERROR_STOP on
-- Transactional probe: role and temporary read grants disappear on rollback.
BEGIN;
CREATE ROLE student_track_cloud_probe NOLOGIN NOINHERIT NOBYPASSRLS;
GRANT USAGE ON SCHEMA student_track TO student_track_cloud_probe;
GRANT SELECT ON ALL TABLES IN SCHEMA student_track TO student_track_cloud_probe;
SET LOCAL ROLE student_track_cloud_probe;
DO $$ DECLARE item TEXT; amount BIGINT; BEGIN
    FOREACH item IN ARRAY ARRAY['users','students','sessions','documents'] LOOP
        EXECUTE format('SELECT count(*) FROM student_track.%I',item) INTO amount;
        IF amount<>0 THEN RAISE EXCEPTION 'Non-server role read private demo data'; END IF;
    END LOOP;
END $$;
RESET ROLE;
DO $$ BEGIN
    IF (SELECT rolbypassrls OR rolsuper OR rolcreatedb OR rolcreaterole FROM pg_roles WHERE rolname='student_track_app') THEN
        RAISE EXCEPTION 'Application role has excess database privileges';
    END IF;
END $$;
ROLLBACK;
\echo 'Private-schema RLS and application role checks passed.'
