$ErrorActionPreference = 'Stop'

$projectRoot = Split-Path -Parent $PSScriptRoot
$dumpPath = Join-Path $PSScriptRoot 'capacitaciones-datos.sql'
if (-not (Test-Path -LiteralPath $dumpPath)) {
    throw 'No encontré migration\capacitaciones-datos.sql. Ejecuta primero export-db.ps1.'
}

$mysqlPath = 'C:\wamp64\bin\mysql\mysql8.4.7\bin\mysql.exe'
if (-not (Test-Path -LiteralPath $mysqlPath)) {
    $mysqlCommand = Get-Command mysql -ErrorAction SilentlyContinue
    if ($mysqlCommand) { $mysqlPath = $mysqlCommand.Source }
}
if (-not (Test-Path -LiteralPath $mysqlPath)) {
    throw 'No encontré el cliente mysql de MySQL 8.4. Instala MySQL Shell/Client o ajusta la ruta en este script.'
}

$hostName = Read-Host 'Host público de TiDB Cloud (sin puerto)'
$database = Read-Host 'Nombre de la base de datos'
$username = Read-Host 'Usuario de TiDB Cloud'
$caPath = Read-Host 'Ruta del certificado CA de TiDB Cloud'
if (-not (Test-Path -LiteralPath $caPath)) {
    throw 'No encontré el certificado CA indicado.'
}

$securePassword = Read-Host 'Contraseña de TiDB Cloud' -AsSecureString
$passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
$password = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)

try {
    $startInfo = [System.Diagnostics.ProcessStartInfo]::new()
    $startInfo.FileName = $mysqlPath
    $startInfo.UseShellExecute = $false
    $startInfo.RedirectStandardInput = $true
    $startInfo.RedirectStandardOutput = $true
    $startInfo.RedirectStandardError = $true
    $arguments = @(
        "--host=$hostName",
        '--port=4000',
        "--user=$username",
        "--database=$database",
        "--ssl-ca=$caPath",
        '--ssl-mode=VERIFY_IDENTITY',
        '--default-character-set=utf8mb4'
    )
    $startInfo.Arguments = ($arguments | ForEach-Object { '"' + ([string]$_).Replace('"', '\"') + '"' }) -join ' '
    $previousMysqlPassword = $env:MYSQL_PWD
    $env:MYSQL_PWD = $password

    try {
        $process = [System.Diagnostics.Process]::Start($startInfo)
        $outputTask = $process.StandardOutput.ReadToEndAsync()
        $errorTask = $process.StandardError.ReadToEndAsync()
        $dumpStream = [System.IO.File]::OpenRead($dumpPath)
        try {
            $process.StandardInput.WriteLine('SET FOREIGN_KEY_CHECKS=0;')
            $process.StandardInput.Flush()
            $dumpStream.CopyTo($process.StandardInput.BaseStream)
            $process.StandardInput.WriteLine('SET FOREIGN_KEY_CHECKS=1;')
            $process.StandardInput.Flush()
        }
        finally {
            $dumpStream.Dispose()
            $process.StandardInput.Close()
        }
        $process.WaitForExit()
        $outputText = $outputTask.GetAwaiter().GetResult()
        $errorText = $errorTask.GetAwaiter().GetResult()

        if ($process.ExitCode -ne 0) {
            throw "La importación no terminó correctamente. $errorText"
        }
        Write-Output 'Importación terminada. Reinicia el servicio web para que vuelva a leer la base.'
    }
    finally {
        $env:MYSQL_PWD = $previousMysqlPassword
    }
}
finally {
    $password = $null
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
}
