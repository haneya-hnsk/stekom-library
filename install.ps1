$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $projectRoot

if ($PSVersionTable.PSVersion -lt [version]'5.1.0') {
    throw 'Diperlukan Windows PowerShell 5.1 atau lebih baru.'
}

function Assert-CommandAvailable {
    param([string]$Name)

    if (-not (Get-Command $Name -ErrorAction SilentlyContinue)) {
        throw "Perintah '$Name' tidak ditemukan. Pasang persyaratan dari requirements.txt terlebih dahulu."
    }
}

function Invoke-CheckedCommand {
    param(
        [string]$Name,
        [string[]]$Arguments
    )

    & $Name @Arguments

    if ($LASTEXITCODE -ne 0) {
        throw "Perintah '$Name $($Arguments -join ' ')' gagal dengan kode $LASTEXITCODE."
    }
}

function Get-EnvValue {
    param(
        [string]$Content,
        [string]$Name
    )

    $pattern = '(?m)^\s*{0}\s*=\s*(.*?)\s*$' -f [regex]::Escape($Name)
    $match = [regex]::Match($Content, $pattern)

    if (-not $match.Success) {
        return ''
    }

    return $match.Groups[1].Value.Trim().Trim('"').Trim("'")
}

function Set-EnvValue {
    param(
        [string]$Content,
        [string]$Name,
        [string]$Value
    )

    $pattern = '(?m)^\s*{0}\s*=.*$' -f [regex]::Escape($Name)

    if ([regex]::IsMatch($Content, $pattern)) {
        return [regex]::Replace($Content, $pattern, "$Name=$Value")
    }

    return "$($Content.TrimEnd())$([Environment]::NewLine)$Name=$Value$([Environment]::NewLine)"
}

foreach ($command in @('php', 'composer', 'node', 'npm.cmd')) {
    Assert-CommandAvailable -Name $command
}

$phpVersionText = (& php -r 'echo PHP_VERSION;').Trim()

if ($LASTEXITCODE -ne 0 -or $phpVersionText -notmatch '^\d+\.\d+\.\d+') {
    throw 'Versi PHP tidak dapat diperiksa.'
}

if ([version]$phpVersionText -lt [version]'8.3.0') {
    throw "Diperlukan PHP 8.3 atau lebih baru; versi saat ini $phpVersionText."
}

$composerVersionText = (& composer --version --no-ansi 2>&1 | Out-String)
$composerVersionMatch = [regex]::Match($composerVersionText, 'Composer version\s+(\d+\.\d+\.\d+)')

if ($LASTEXITCODE -ne 0 -or -not $composerVersionMatch.Success) {
    throw 'Versi Composer tidak dapat diperiksa.'
}

$composerVersion = [version]$composerVersionMatch.Groups[1].Value

if ($composerVersion -lt [version]'2.2.0') {
    throw "Diperlukan Composer 2.2 atau lebih baru; versi saat ini $composerVersion."
}

$nodeVersionText = (& node --version).Trim()
$nodeVersionMatch = [regex]::Match($nodeVersionText, '^v?(\d+\.\d+\.\d+)')

if ($LASTEXITCODE -ne 0 -or -not $nodeVersionMatch.Success) {
    throw 'Versi Node.js tidak dapat diperiksa.'
}

$nodeVersion = [version]$nodeVersionMatch.Groups[1].Value

$supportedNodeVersion = $nodeVersion -ge [version]'22.12.0' `
    -or ($nodeVersion.Major -eq 20 -and $nodeVersion -ge [version]'20.19.0')

if (-not $supportedNodeVersion) {
    throw "Diperlukan Node.js 20.19+ atau 22.12+; versi saat ini $nodeVersion."
}

$phpModules = @(& php -m | ForEach-Object { $_.Trim().ToLowerInvariant() })

if ($LASTEXITCODE -ne 0) {
    throw 'Daftar ekstensi PHP tidak dapat diperiksa.'
}

$missingExtensions = @('pdo_sqlite', 'sqlite3') | Where-Object { $phpModules -notcontains $_ }

if ($missingExtensions.Count -gt 0) {
    throw "Aktifkan ekstensi PHP berikut terlebih dahulu: $($missingExtensions -join ', ')."
}

$envPath = Join-Path $projectRoot '.env'

if (-not (Test-Path $envPath)) {
    Copy-Item (Join-Path $projectRoot '.env.example') $envPath
    Write-Host 'File .env dibuat dari .env.example.'
}

$envContent = [System.IO.File]::ReadAllText($envPath)
$sessionDriver = Get-EnvValue -Content $envContent -Name 'SESSION_DRIVER'

if ([string]::IsNullOrWhiteSpace($sessionDriver) -or $sessionDriver -eq 'database') {
    $envContent = Set-EnvValue -Content $envContent -Name 'SESSION_DRIVER' -Value 'file'
    $utf8WithoutBom = [System.Text.UTF8Encoding]::new($false)
    [System.IO.File]::WriteAllText($envPath, $envContent, $utf8WithoutBom)
    Write-Host 'SESSION_DRIVER disetel ke file karena proyek belum memiliki tabel sessions.'
}

$databaseConnection = Get-EnvValue -Content $envContent -Name 'DB_CONNECTION'

if ([string]::IsNullOrWhiteSpace($databaseConnection) -or $databaseConnection -eq 'sqlite') {
    $sqliteDatabase = Get-EnvValue -Content $envContent -Name 'DB_DATABASE'

    if ([string]::IsNullOrWhiteSpace($sqliteDatabase)) {
        $sqlitePath = Join-Path $projectRoot 'database\database.sqlite'
    } elseif ([System.IO.Path]::IsPathRooted($sqliteDatabase)) {
        $sqlitePath = $sqliteDatabase
    } else {
        $sqlitePath = Join-Path $projectRoot $sqliteDatabase
    }

    if (-not (Test-Path $sqlitePath)) {
        $sqliteDirectory = Split-Path -Parent $sqlitePath

        if (-not (Test-Path $sqliteDirectory)) {
            New-Item -ItemType Directory -Path $sqliteDirectory -Force | Out-Null
        }

        New-Item -ItemType File -Path $sqlitePath | Out-Null
        Write-Host "Database SQLite dibuat: $sqlitePath"
    }
}

Invoke-CheckedCommand -Name 'composer' -Arguments @('install', '--no-interaction')

$envContent = [System.IO.File]::ReadAllText($envPath)

if ([string]::IsNullOrWhiteSpace((Get-EnvValue -Content $envContent -Name 'APP_KEY'))) {
    Invoke-CheckedCommand -Name 'php' -Arguments @('artisan', 'key:generate', '--no-interaction')
}

Invoke-CheckedCommand -Name 'php' -Arguments @('artisan', 'migrate', '--no-interaction')
Invoke-CheckedCommand -Name 'php' -Arguments @('artisan', 'db:seed', '--no-interaction')
Invoke-CheckedCommand -Name 'npm.cmd' -Arguments @('install')
Invoke-CheckedCommand -Name 'npm.cmd' -Arguments @('run', 'build')

Write-Host ''
Write-Host 'Instalasi selesai. Jalankan aplikasi dengan: composer run dev'
