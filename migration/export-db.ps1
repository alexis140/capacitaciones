$ErrorActionPreference = 'Stop'

$projectRoot = Split-Path -Parent $PSScriptRoot
$envPath = Join-Path $projectRoot 'backend\.env'
$exportPath = Join-Path $PSScriptRoot 'capacitaciones-datos.sql'
$partialPath = "$exportPath.partial"

if (-not (Test-Path -LiteralPath $envPath)) {
    throw 'No se encontró backend\.env.'
}

$values = @{}
foreach ($line in Get-Content -LiteralPath $envPath) {
    if ($line -match '^\s*([A-Z_]+)=(.*)$') {
        $value = $matches[2].Trim()
        if ($value.Length -ge 2 -and $value[0] -eq '"' -and $value[$value.Length - 1] -eq '"') {
            $value = $value.Substring(1, $value.Length - 2)
        }
        $values[$matches[1]] = $value
    }
}

foreach ($required in @('DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME')) {
    if (-not $values.ContainsKey($required) -or [string]::IsNullOrWhiteSpace($values[$required])) {
        throw "Falta configurar $required en backend\.env."
    }
}

$dumpCandidates = @(
    'C:\wamp64\bin\mysql\mysql8.4.7\bin\mysqldump.exe',
    'C:\wamp64\bin\mariadb\mariadb11.4.9\bin\mysqldump.exe'
)
$dumpPath = $dumpCandidates | Where-Object { Test-Path -LiteralPath $_ } | Select-Object -First 1
if (-not $dumpPath) {
    $dumpCommand = Get-Command mysqldump -ErrorAction SilentlyContinue
    if ($dumpCommand) { $dumpPath = $dumpCommand.Source }
}
if (-not $dumpPath) {
    throw 'No encontré mysqldump de MySQL 8.4 ni MariaDB en esta computadora.'
}

New-Item -ItemType Directory -Force -Path $PSScriptRoot | Out-Null
Remove-Item -LiteralPath $partialPath -Force -ErrorAction SilentlyContinue
$errorPath = "$partialPath.err"
Remove-Item -LiteralPath $errorPath -Force -ErrorAction SilentlyContinue

$arguments = @(
    "--host=$($values['DB_HOST'])",
    "--port=$($values['DB_PORT'])",
    "--user=$($values['DB_USERNAME'])",
    '--default-character-set=utf8mb4',
    '--no-create-info',
    '--skip-add-locks',
    '--skip-triggers',
    '--skip-comments',
    '--single-transaction',
    '--no-tablespaces',
    '--column-statistics=0',
    '--set-gtid-purged=OFF',
    '--complete-insert',
    "--ignore-table=$($values['DB_DATABASE']).migrations",
    $values['DB_DATABASE']
)
$argumentText = ($arguments | ForEach-Object { '"' + ([string]$_).Replace('"', '\"') + '"' }) -join ' '
$previousMysqlPassword = $env:MYSQL_PWD
$env:MYSQL_PWD = $values['DB_PASSWORD']
try {
    $process = Start-Process -FilePath $dumpPath -ArgumentList $argumentText -RedirectStandardOutput $partialPath -RedirectStandardError $errorPath -NoNewWindow -Wait -PassThru
}
finally {
    $env:MYSQL_PWD = $previousMysqlPassword
}
$errorText = if (Test-Path -LiteralPath $errorPath) { Get-Content -LiteralPath $errorPath -Raw } else { '' }
Remove-Item -LiteralPath $errorPath -Force -ErrorAction SilentlyContinue

if ($process.ExitCode -ne 0) {
    Remove-Item -LiteralPath $partialPath -Force -ErrorAction SilentlyContinue
    throw "La exportación no terminó correctamente. $errorText"
}

Move-Item -LiteralPath $partialPath -Destination $exportPath -Force
$file = Get-Item -LiteralPath $exportPath
Write-Output ("Respaldo de datos creado: migration\capacitaciones-datos.sql ({0:N0} bytes)." -f $file.Length)
Write-Output 'El archivo está excluido de Git y Docker porque contiene datos personales.'
