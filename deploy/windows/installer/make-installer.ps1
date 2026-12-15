<#
.SYNOPSIS
  Builds the one-click MR-POS installer on the DEVELOPER'S PC.
  The result is a folder (and optionally a .zip) to copy to a USB stick. On the client's laptop the
  owner double-clicks INSTALL-MR-POS.cmd in it and everything is installed, with no internet needed.

  What goes in (all from this PC, the same versions that are tested here):
    payload\apache   C:\xampp\apache   (program files only: no logs, no SSL keys)
    payload\php      C:\xampp\php      (PHP 8.5 with its php.ini)
    payload\mariadb  C:\mariadb-11.4   (program files only: never the data folder or passwords)
    payload\app      the program at the current git commit, packages without developer tools, screens built
    payload\vc_redist.x64.exe   Microsoft Visual C++ runtime (downloaded now, if the internet is there)

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File deploy\windows\installer\make-installer.ps1
  powershell -ExecutionPolicy Bypass -File deploy\windows\installer\make-installer.ps1 -Out E:\MR-POS-Installer -Zip
#>
param(
    [string]$Out = 'D:\MR-POS-Installer',
    [switch]$Zip,
    [string]$Php = 'C:\xampp\php\php.exe',
    [string]$Composer = 'C:\composer\composer.phar',
    [string]$XamppDir = 'C:\xampp',
    [string]$MariaDir = 'C:\mariadb-11.4'
)

$ErrorActionPreference = 'Stop'
$Repo = (Resolve-Path (Join-Path $PSScriptRoot '..\..\..')).Path
$Pay = Join-Path $Out 'payload'
$App = Join-Path $Pay 'app'

function Say($m, $c = 'Cyan') { Write-Host $m -ForegroundColor $c }
function Check($what) { if ($LASTEXITCODE -ne 0) { throw "$what failed (exit code $LASTEXITCODE)." } }
function Copy-Tree($from, $to, [string[]]$exclDirs = @(), [string[]]$exclFiles = @()) {
    $a = @($from, $to, '/E', '/NFL', '/NDL', '/NJH', '/NJS', '/NP', '/R:1', '/W:1')
    if ($exclDirs.Count) { $a += '/XD'; $a += $exclDirs }
    if ($exclFiles.Count) { $a += '/XF'; $a += $exclFiles }
    & robocopy @a | Out-Null
    if ($LASTEXITCODE -ge 8) { throw "Copying $from failed (robocopy $LASTEXITCODE)." }
    $global:LASTEXITCODE = 0
}

foreach ($p in $Php, $Composer, "$XamppDir\apache\bin\httpd.exe", "$MariaDir\bin\mariadbd.exe") {
    if (-not (Test-Path $p)) { throw "Not found: $p" }
}

Set-Location $Repo
$commit = (& git rev-parse --short HEAD).Trim(); Check 'git'
$branch = (& git rev-parse --abbrev-ref HEAD).Trim()
$version = [regex]::Match((& git show HEAD:config/mrpos.php | Out-String), "'version' => '([^']+)'").Groups[1].Value
if (& git status --porcelain) { Say 'Note: there are uncommitted changes. Only COMMITTED work goes into the installer.' Yellow }

# A fresh output folder. Only ever delete a folder this script made before.
if (Test-Path $Out) {
    if (-not (Test-Path (Join-Path $Out 'INSTALL-MR-POS.cmd'))) { throw "$Out exists and is not an MR-POS installer folder. Choose another -Out." }
    Say "Removing the previous installer in $Out"
    Remove-Item $Out -Recurse -Force
}
New-Item -ItemType Directory -Force -Path $App | Out-Null

Say "1/6 The program at commit $commit ($branch)"
$tar = Join-Path $env:TEMP "mrpos-$commit.tar"
& git archive --format=tar -o $tar HEAD; Check 'git archive'
& tar -xf $tar -C $App; Check 'tar'
Remove-Item $tar

Say '2/6 PHP packages without developer tools (a few minutes)'
Copy-Tree (Join-Path $Repo 'vendor') (Join-Path $App 'vendor')
& $Php $Composer install --no-dev --optimize-autoloader --no-interaction --no-progress --working-dir=$App; Check 'composer install'

Say '3/6 Building the screens'
$ErrorActionPreference = 'Continue'
& npm run build 2>&1 | Out-Null
$ErrorActionPreference = 'Stop'
Check 'npm run build'
Copy-Tree (Join-Path $Repo 'public\build') (Join-Path $App 'public\build')
if (-not (Test-Path (Join-Path $App 'public\build\manifest.json'))) { throw 'The built screens are missing (public\build\manifest.json).' }

Say '4/6 Apache, PHP and MariaDB program files'
Copy-Tree "$XamppDir\apache" (Join-Path $Pay 'apache') @("$XamppDir\apache\logs", "$XamppDir\apache\conf\ssl.key", "$XamppDir\apache\conf\ssl.crt", "$XamppDir\apache\conf\ssl.csr") @('*.pdb', '*.log', 'httpd.pid')
Copy-Tree "$XamppDir\php" (Join-Path $Pay 'php') @("$XamppDir\php\dev", "$XamppDir\php\logs", "$XamppDir\php\tmp") @('*.pdb', '*.log')
Copy-Tree $MariaDir (Join-Path $Pay 'mariadb') @("$MariaDir\data", "$MariaDir\include") @('*.pdb', '.root-pw.txt', 'my.ini')
New-Item -ItemType Directory -Force -Path (Join-Path $Pay 'apache\logs') | Out-Null

Say '5/6 Microsoft Visual C++ runtime'
$vcExe = Join-Path $Pay 'vc_redist.x64.exe'
& curl.exe -sS -L --max-time 300 -o $vcExe 'https://aka.ms/vs/17/release/vc_redist.x64.exe'   # curl: PowerShell 5.1's own download often fails on TLS
$sig = if (Test-Path $vcExe) { Get-AuthenticodeSignature $vcExe } else { $null }
if (-not $sig -or $sig.Status -ne 'Valid' -or $sig.SignerCertificate.Subject -notlike 'CN=Microsoft Corporation*') {
    Remove-Item $vcExe -ErrorAction SilentlyContinue
    Say 'Could not download the runtime (no internet?). The installer still works on laptops that already have it.' Yellow
}
$global:LASTEXITCODE = 0

Say '6/6 The installer itself'
Copy-Item (Join-Path $PSScriptRoot 'INSTALL-MR-POS.cmd') $Out
Copy-Item (Join-Path $PSScriptRoot 'install.ps1') $Out
@"
MR-POS $version installer, built $(Get-Date -Format 'yyyy-MM-dd HH:mm') from commit $commit ($branch).

Install or update: double-click INSTALL-MR-POS.cmd and answer Yes.
New laptop: you type the first administrator's name, login name and password once, then the shop's name and logo
(a window opens; the theme colour is taken from the logo, or pick your own). Everything else is automatic.
The installer is the same for every shop: no shop's name, logo or colour is built in.

UPDATE A SHOP THAT ALREADY HAS MR-POS (its data, settings and passwords stay):
  1. In MR-POS press Backups -> Backup Now. Then close the MR-POS window.
  2. Double-click INSTALL-MR-POS.cmd and answer Yes.
  3. It must say "This is an UPDATE". It backs up the data first, then replaces only the program files.
  4. Open MR-POS: the bottom of the page shows version $version.
  Never delete C:\MR-POS or C:\mariadb-11.4 to update: the shop's data is in them.
"@ | Set-Content (Join-Path $Out 'README.txt')

$size = (Get-ChildItem $Out -Recurse -File | Measure-Object Length -Sum).Sum / 1MB
Say ("Installer ready: $Out ({0:N0} MB)" -f $size) Green

if ($Zip) {
    $zipPath = "$Out.zip"
    if (Test-Path $zipPath) { Remove-Item $zipPath }
    Say "Making $zipPath"
    Push-Location (Split-Path $Out)
    & tar -a -c -f $zipPath (Split-Path $Out -Leaf); Check 'zip'
    Pop-Location
    Say ("Zip ready: $zipPath ({0:N0} MB)" -f ((Get-Item $zipPath).Length / 1MB)) Green
}
