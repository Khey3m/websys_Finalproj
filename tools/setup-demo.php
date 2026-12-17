<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/db.php';
$project = getenv('STUDENT_TRACK_DEMO_SEED_PROJECT_REF') ?: '';
$host = getenv('STUDENT_TRACK_DB_HOST') ?: '';
$projectMatches = preg_match('/^[a-z]{20}$/', $project)
    && ($host === "db.$project.supabase.co" || (str_ends_with($host,'.pooler.supabase.com') && str_ends_with(getenv('STUDENT_TRACK_DB_USER') ?: '',".$project")));
if (!str_starts_with(getenv('STUDENT_TRACK_DB_NAME'), 'student_track_portfolio')
    && !(getenv('STUDENT_TRACK_DB_DRIVER') === 'pgsql' && $projectMatches)) throw new RuntimeException('Use an isolated portfolio database.');
$schema = getenv('STUDENT_TRACK_DB_DRIVER') === 'pgsql' ? 'postgres.sql' : 'schema.sql';
if (getenv('STUDENT_TRACK_SKIP_SCHEMA_SETUP') !== '1') $conn->multi_query(file_get_contents(dirname(__DIR__) . '/database/' . $schema));
do { if ($result = $conn->store_result()) $result->free(); } while ($conn->more_results() && $conn->next_result());
if ((int)$conn->query('SELECT COUNT(*) FROM users')->fetch_row()[0] > 0) { echo "Existing records preserved. No reset performed.\n"; exit; }
$conn->begin_transaction();
$password = password_hash('PortfolioDemo!42', PASSWORD_DEFAULT);
$user = $conn->prepare('INSERT INTO users(username,email,password) VALUES(?,?,?)');
foreach ([['reviewer','reviewer@example.test'],['second-reviewer','second@example.test']] as [$name,$email]) {
    $user->bind_param('sss', $name, $email, $password); $user->execute();
}
$insert = $conn->prepare('INSERT INTO students(user_id,student_no,fullname,email,birthdate,age,sex,civil_status,nationality,address,contact_no,course,year,status,bio) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
$records = [
    [1,'DEMO-001','Ana Rivera (fictional)','ana@example.test','2005-03-12',21,'Female','Single','Filipino','Fictional campus address','09000000001','BS Information Technology','3rd Year','Enrolled','Fictional record for demonstration.'],
    [1,'DEMO-002','Ben Santos (fictional)','ben@example.test','2004-08-14',22,'Male','Single','Filipino','Fictional campus address','09000000002','BS Computer Science','4th Year','In-Progress','Fictional record for demonstration.'],
    [1,'DEMO-003','Cam Reyes (fictional)','cam@example.test','2006-02-18',20,'Other','Single','Filipino','Fictional campus address','09000000003','BS Information Technology','2nd Year','Dropped','Fictional record for demonstration.'],
    [2,'PRIVATE-DEMO','Other User Record (fictional)','other@example.test','2005-01-01',21,'Other','Single','Filipino','Fictional campus address','09000000004','BS Information Technology','3rd Year','Enrolled','Belongs only to the second reviewer.']
];
foreach ($records as $record) { $insert->bind_param('issssisssssssss', ...$record); $insert->execute(); }
$conn->commit();
echo "Created two fictional reviewers and four fictional student records.\n";
