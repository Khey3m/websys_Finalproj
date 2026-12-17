param([string]$XamppRoot = 'C:\xampp')
$ErrorActionPreference = 'Stop'
$repo = [IO.Path]::GetFullPath((Split-Path -Parent $PSScriptRoot))
$demo = Join-Path $repo '.portfolio-demo'
$data = Join-Path $demo 'mysql'
$php = Join-Path $XamppRoot 'php/php.exe'
$mysql = Join-Path $XamppRoot 'mysql/bin'
foreach ($binary in @($php, (Join-Path $mysql 'mysql_install_db.exe'), (Join-Path $mysql 'mysqld.exe'))) { if (!(Test-Path -LiteralPath $binary)) { throw 'XAMPP PHP/MariaDB binaries missing. Supply -XamppRoot.' } }
New-Item -ItemType Directory -Force -Path $demo | Out-Null
$marker = Join-Path $demo 'owner.txt'
if (!(Test-Path -LiteralPath $marker)) {
    if (Test-Path -LiteralPath $data) { throw 'Unmarked data directory; refusing to adopt it.' }
    Set-Content -LiteralPath $marker -Value 'Student Track portfolio demo v1' -Encoding ascii
}
if ((Get-Content -LiteralPath $marker -Raw).Trim() -ne 'Student Track portfolio demo v1') { throw 'Unknown owner marker.' }
if (Get-NetTCPConnection -LocalPort 53317,4182 -State Listen -ErrorAction SilentlyContinue) { throw 'A demo port is occupied. Stop the previous demo before restarting.' }
if (!(Test-Path -LiteralPath (Join-Path $data 'mysql'))) {
    & (Join-Path $mysql 'mysql_install_db.exe') ('--datadir=' + $data) > (Join-Path $demo 'init.log')
    if ($LASTEXITCODE -ne 0) { throw 'Isolated MariaDB initialization failed.' }
}
$dbArgs = @('--no-defaults', ('--basedir="' + (Join-Path $XamppRoot 'mysql') + '"'), ('--datadir="' + $data + '"'), '--port=53317', '--bind-address=127.0.0.1', '--skip-name-resolve', ('--pid-file="' + (Join-Path $demo 'mysql.pid') + '"'), ('--log-error="' + (Join-Path $demo 'mysql-error.log') + '"'))
$databaseProcess = Start-Process -FilePath (Join-Path $mysql 'mysqld.exe') -ArgumentList $dbArgs -WindowStyle Hidden -PassThru
$ready = $false
for ($attempt=0; $attempt -lt 40; $attempt++) {
    & (Join-Path $mysql 'mysqladmin.exe') --no-defaults --protocol=tcp --host=127.0.0.1 --port=53317 --user=root ping *> $null
    if ($LASTEXITCODE -eq 0) { $ready=$true; break }
    if ($databaseProcess.HasExited) { throw 'Demo MariaDB exited. See .portfolio-demo/mysql-error.log.' }
    Start-Sleep -Milliseconds 300
}
if (!$ready) { throw 'Demo MariaDB did not become ready.' }
& (Join-Path $mysql 'mysql.exe') --no-defaults --protocol=tcp --host=127.0.0.1 --port=53317 --user=root --execute 'CREATE DATABASE IF NOT EXISTS student_track_portfolio CHARACTER SET utf8mb4;'
if ($LASTEXITCODE -ne 0) { throw 'Demo database creation failed.' }
$settings = @('STUDENT_TRACK_DB_HOST','STUDENT_TRACK_DB_PORT','STUDENT_TRACK_DB_NAME','STUDENT_TRACK_DB_USER','STUDENT_TRACK_DB_PASSWORD','STUDENT_TRACK_DEMO')
$previous = @{}; foreach ($setting in $settings) { $previous[$setting] = [Environment]::GetEnvironmentVariable($setting,'Process') }
try {
    $env:STUDENT_TRACK_DB_HOST='127.0.0.1'; $env:STUDENT_TRACK_DB_PORT='53317'; $env:STUDENT_TRACK_DB_NAME='student_track_portfolio'; $env:STUDENT_TRACK_DB_USER='root'; $env:STUDENT_TRACK_DB_PASSWORD=''; $env:STUDENT_TRACK_DEMO='1'
    & $php (Join-Path $repo 'tools/setup-demo.php')
    if ($LASTEXITCODE -ne 0) { throw 'Demo schema/seed setup failed.' }
    $server = Start-Process -FilePath $php -ArgumentList '-S','127.0.0.1:4182','-t',('"' + $repo + '"'),('"' + (Join-Path $repo 'router.php') + '"') -WorkingDirectory $repo -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $demo 'php.log') -RedirectStandardError (Join-Path $demo 'php-error.log')
    Set-Content -LiteralPath (Join-Path $demo 'php.pid') -Value $server.Id
    Write-Output 'Student Track fictional demo: http://127.0.0.1:4182'
    Write-Output 'Reviewer: reviewer / PortfolioDemo!42. All demo data is fictional and persists across restarts.'
}
finally { foreach ($setting in $settings) { [Environment]::SetEnvironmentVariable($setting,$previous[$setting],'Process') } }
