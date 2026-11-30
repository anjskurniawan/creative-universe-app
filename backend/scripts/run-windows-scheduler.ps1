param([Parameter(Mandatory)][string]$PhpPath)

$ErrorActionPreference = 'Stop'
$backend = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $backend
$folder = Join-Path $backend 'storage\app\operations'
[IO.Directory]::CreateDirectory($folder) | Out-Null
$statusFile = Join-Path $folder 'scheduler-status.json'
$previous = if (Test-Path -LiteralPath $statusFile) {
    Get-Content -LiteralPath $statusFile -Raw | ConvertFrom-Json
}
$started = [DateTimeOffset]::UtcNow.ToString('o')
$output = & $PhpPath (Join-Path $backend 'artisan') schedule:run --no-ansi 2>&1 | Out-String
$result = $LASTEXITCODE
$completed = [DateTimeOffset]::UtcNow.ToString('o')
$status = [ordered]@{
    run_count = 1 + [int]$previous.run_count
    started_at = $started
    completed_at = $completed
    exit_code = $result
    last_success_at = if ($result -eq 0) { $completed } else { $previous.last_success_at }
}
$output | Set-Content -LiteralPath (Join-Path $folder 'scheduler-last-output.log') -Encoding utf8
$temp = $statusFile+'.'+[guid]::NewGuid().ToString()+'.tmp'
try {
    [IO.File]::WriteAllText($temp, ($status | ConvertTo-Json))
    if (Test-Path -LiteralPath $statusFile) {
        try {
            [IO.File]::Replace($temp, $statusFile, $temp+'.old')
        } finally {
            if (Test-Path -LiteralPath ($temp+'.old')) { Remove-Item -LiteralPath ($temp+'.old') }
        }
    } else {
        [IO.File]::Move($temp, $statusFile)
    }
} finally {
    if (Test-Path -LiteralPath $temp) { Remove-Item -LiteralPath $temp }
}
exit $result
