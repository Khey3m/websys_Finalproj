param([string]$XamppRoot = 'C:\xampp')
$ErrorActionPreference = 'Stop'
$repo = [IO.Path]::GetFullPath((Split-Path -Parent $PSScriptRoot))
$demo = Join-Path $repo '.portfolio-demo'
if (!(Test-Path -LiteralPath (Join-Path $demo 'owner.txt')) -or (Get-Content -LiteralPath (Join-Path $demo 'owner.txt') -Raw).Trim() -ne 'Student Track portfolio demo v1') { throw 'No owned portfolio demo.' }
$pidPath = Join-Path $demo 'php.pid'
if (Test-Path -LiteralPath $pidPath) {
    $serverId = [int](Get-Content -LiteralPath $pidPath)
    $server = Get-CimInstance Win32_Process -Filter "ProcessId=$serverId" -ErrorAction SilentlyContinue
    if ($server -and $server.ExecutablePath -eq (Join-Path $XamppRoot 'php/php.exe') -and $server.CommandLine.Contains($repo)) { Stop-Process -Id $serverId }
}
$databasePid = Join-Path $demo 'mysql.pid'
if (Test-Path -LiteralPath $databasePid) {
    $serverId = [int](Get-Content -LiteralPath $databasePid)
    $server = Get-CimInstance Win32_Process -Filter "ProcessId=$serverId" -ErrorAction SilentlyContinue
    if ($server -and $server.CommandLine.Contains((Join-Path $demo 'mysql'))) {
        & (Join-Path $XamppRoot 'mysql/bin/mysqladmin.exe') --no-defaults --protocol=tcp --host=127.0.0.1 --port=53317 --user=root shutdown
        if ($LASTEXITCODE -ne 0) { throw 'Demo database did not stop cleanly.' }
    }
}
Write-Output 'Demo stopped. Persistent fictional data retained.'
