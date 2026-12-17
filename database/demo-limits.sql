-- Resource limits for the public fictional demo, not an operational student registry.
CREATE OR REPLACE FUNCTION student_track.enforce_demo_limits() RETURNS trigger
LANGUAGE plpgsql SET search_path=pg_catalog,student_track AS $$
DECLARE used BIGINT;
BEGIN
    PERFORM pg_advisory_xact_lock(73195427);
    IF TG_TABLE_NAME='students' THEN
        SELECT count(*) INTO used FROM student_track.students;
        IF used>=100 THEN RAISE EXCEPTION 'Fictional demo student capacity reached.' USING ERRCODE='23514'; END IF;
    ELSE
        SELECT coalesce(sum(octet_length(content)),0) INTO used FROM student_track.documents;
        IF TG_OP='UPDATE' THEN used:=used-octet_length(OLD.content); END IF;
        IF used+octet_length(NEW.content)>20971520 THEN RAISE EXCEPTION 'Fictional demo document capacity reached.' USING ERRCODE='23514'; END IF;
    END IF;
    RETURN NEW;
END $$;
DO $$ BEGIN
    IF NOT EXISTS(SELECT 1 FROM pg_trigger WHERE tgname='student_track_student_limit' AND tgrelid='student_track.students'::regclass) THEN
        CREATE TRIGGER student_track_student_limit BEFORE INSERT ON student_track.students FOR EACH ROW EXECUTE FUNCTION student_track.enforce_demo_limits();
    END IF;
    IF NOT EXISTS(SELECT 1 FROM pg_trigger WHERE tgname='student_track_document_limit' AND tgrelid='student_track.documents'::regclass) THEN
        CREATE TRIGGER student_track_document_limit BEFORE INSERT OR UPDATE ON student_track.documents FOR EACH ROW EXECUTE FUNCTION student_track.enforce_demo_limits();
    END IF;
END $$;
