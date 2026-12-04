<#
.SYNOPSIS
  MR-POS one-click installer (runs on the client's laptop). Started by INSTALL-MR-POS.cmd; asks Windows for
  administrator rights by itself. No internet needed: everything comes from the payload folder next to it.

  New laptop : installs the Visual C++ runtime, Apache + PHP (C:\xampp), MariaDB 11.4 as a Windows service
               (C:\mariadb-11.4, port 3308, this PC only), the program (C:\MR-POS), makes the database and its
               accounts with random passwords, writes .env, creates the tables, asks for the first administrator,
               asks for the shop (its name, logo and theme colour, taken from the logo), registers the automatic
               backups and puts the MR-POS icon on the Desktop. Nothing in it belongs to one shop.
  Update     : (C:\MR-POS\.env already exists) backs up the data first, replaces the program files (never .env or
               storage), applies the database changes. Passwords, settings, the shop's name, logo and colour, and data
               stay as they are.

  A log is written to C:\Users\Public\Documents\MR-POS-install-log.txt
  The switches below exist for testing in a scratch folder; a normal install uses none of them.
#>
param(
    [string]$XamppDir = 'C:\xampp',
    [string]$MariaDir = 'C:\mariadb-11.4',
    [string]$AppDir = 'C:\MR-POS',
    [int]$DbPort = 3308,
    [int]$WebPort = 8088,
    [string]$ServiceName = 'MariaDB114',
    [string]$BackupRoot = 'auto',
    [string]$AdminName, [string]$AdminUser, [string]$AdminPassword,
    [string]$ShopName, [string]$LogoPath, [string]$ThemeColor,      # the shop without the window (ThemeColor: #rrggbb or auto)
    [switch]$NoService, [switch]$NoScheduler, [switch]$NoShortcut, [switch]$NoLaunch, [switch]$Unattended, [switch]$SkipAdminCheck
)

$ErrorActionPreference = 'Stop'

# ---- administrator rights (Windows asks "Do you want to allow ...?": answer Yes) ----
$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin -and -not $SkipAdminCheck) {
    try {
        Start-Process powershell.exe -Verb RunAs -ArgumentList @('-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', "`"$PSCommandPath`"")
    } catch {
        Write-Host 'The installer needs administrator rights. Double-click INSTALL-MR-POS.cmd again and answer Yes.' -ForegroundColor Red
        Read-Host 'Press Enter to close'
    }
    exit
}

$Pay = Join-Path $PSScriptRoot 'payload'
$PhpExe = Join-Path $XamppDir 'php\php.exe'
$Log = Join-Path $env:PUBLIC 'Documents\MR-POS-install-log.txt'
try { Start-Transcript -Path $Log -Append | Out-Null } catch { }
$Host.UI.RawUI.WindowTitle = 'MR-POS installer'

function Say($m, $c = 'Gray') { Write-Host $m -ForegroundColor $c }
function Title($m) { Write-Host "`n== $m" -ForegroundColor Cyan }
function Fail($m) {
    Write-Host "`nSTOPPED: $m" -ForegroundColor Red
    Write-Host "Nothing that was already installed is lost. Fix the problem and double-click INSTALL-MR-POS.cmd again. Log: $Log" -ForegroundColor Yellow
    try { Stop-Transcript | Out-Null } catch { }
    if (-not $Unattended) { Read-Host 'Press Enter to close' }
    exit 1
}
function Run([string]$what, [scriptblock]$do) {
    Say "-> $what"
    $ErrorActionPreference = 'Continue'      # native programs write notices to stderr
    & $do
    $code = $LASTEXITCODE
    $ErrorActionPreference = 'Stop'
    if ($code -ne 0) { Fail "$what did not work (code $code). See the messages above." }
}
function Text([scriptblock]$do) { $ErrorActionPreference = 'Continue'; (& $do 2>&1 | ForEach-Object { "$_" }) -join "`n" }
function Listening($p) { [bool](Get-NetTCPConnection -State Listen -LocalPort $p -ErrorAction SilentlyContinue) }
function Copy-Tree($from, $to, [string[]]$extra = @()) {
    & robocopy $from $to /E /NFL /NDL /NJH /NJS /NP /R:2 /W:2 @extra | Out-Null
    if ($LASTEXITCODE -ge 8) { Fail "Copying to $to failed (robocopy $LASTEXITCODE). Is a file open or the disk full?" }
    $global:LASTEXITCODE = 0
}
function New-Password {
    $chars = [char[]]'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789'
    $bytes = New-Object byte[] 24
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    -join ($bytes | ForEach-Object { $chars[$_ % $chars.Length] })
}
function Set-EnvValue($file, $key, $value) {
    $v = if ("$value" -match '[\s#"]') { '"' + ($value -replace '"', '\"') + '"' } else { "$value" }
    $text = [IO.File]::ReadAllText($file)
    $re = [regex]"(?m)^[ \t]*#?[ \t]*$([regex]::Escape($key))=.*$"
    $line = "$key=$v"
    $text = if ($re.IsMatch($text)) { $re.Replace($text, { param($m) $line }.GetNewClosure(), 1) } else { $text.TrimEnd() + "`r`n$line`r`n" }
    [IO.File]::WriteAllText($file, $text)
}
function Allow-Users($dir) { & icacls $dir /grant '*S-1-5-32-545:(OI)(CI)M' /T /C /Q | Out-Null; $global:LASTEXITCODE = 0 }   # Users: modify
function Admins-Only($file) { & icacls $file /inheritance:r /grant:r '*S-1-5-32-544:F' '*S-1-5-18:F' /Q | Out-Null; $global:LASTEXITCODE = 0 }

# Any unexpected error ends here, so the window stays open with the message instead of closing.
trap { Fail $_.Exception.Message }

Say '=== MR-POS installer ===' Green
if (-not [Environment]::Is64BitOperatingSystem) { Fail 'This laptop runs 32-bit Windows. MR-POS needs 64-bit Windows 10 or 11.' }
foreach ($p in 'app\artisan', 'php\php.exe', 'apache\bin\httpd.exe', 'mariadb\bin\mariadbd.exe') {
    if (-not (Test-Path (Join-Path $Pay $p))) { Fail "The installer folder is incomplete ($p missing). Copy the whole MR-POS-Installer folder again." }
}
$drive = Get-PSDrive ($AppDir.Substring(0, 1))
if ($drive.Free -lt 2GB) { Fail ("Drive $($drive.Name): has only {0:N1} GB free; at least 2 GB are needed." -f ($drive.Free / 1GB)) }
if ((Test-Path $AppDir) -and -not (Test-Path "$AppDir\artisan") -and (Get-ChildItem $AppDir -Force | Select-Object -First 1)) {
    Fail "$AppDir already exists and is not MR-POS. Move it away, then run the installer again."
}
$Update = Test-Path "$AppDir\.env"
Say $(if ($Update) { "MR-POS is already installed in $AppDir. This is an UPDATE: your data, settings and passwords stay." } else { 'New installation.' }) Yellow

# ---- 1. Microsoft Visual C++ runtime (PHP, Apache and MariaDB need it) ----
Title '1/9 Visual C++ runtime'
$vc = Get-ItemProperty 'HKLM:\SOFTWARE\Microsoft\VisualStudio\14.0\VC\Runtimes\x64' -ErrorAction SilentlyContinue
if ($vc -and $vc.Installed -eq 1 -and $vc.Major -eq 14 -and $vc.Minor -ge 40) {
    Say "Already installed ($($vc.Version))."
} elseif (Test-Path "$Pay\vc_redist.x64.exe") {
    Say '-> Installing (about a minute)'
    $p = Start-Process "$Pay\vc_redist.x64.exe" -ArgumentList '/install', '/quiet', '/norestart' -Wait -PassThru
    if ($p.ExitCode -notin 0, 1638, 3010) { Fail "The Visual C++ runtime did not install (code $($p.ExitCode))." }
} else {
    Fail 'The Visual C++ runtime is missing and not in the installer. Install it from https://aka.ms/vs/17/release/vc_redist.x64.exe and run the installer again.'
}

# ---- 2. PHP and Apache (C:\xampp) ----
Title '2/9 PHP and Apache'
if (Test-Path $PhpExe) {
    $ver = (Text { & $PhpExe -r 'echo PHP_VERSION_ID;' }).Trim()
    if ($ver -notmatch '^\d+$' -or [int]$ver -lt 80300) {
        $old = "$XamppDir\php_old_$(Get-Date -Format yyyyMMddHHmmss)"
        Say "The PHP in $XamppDir\php is too old; it is kept as $old."
        Rename-Item "$XamppDir\php" $old
    } else { Say "PHP already installed (version id $ver)." }
}
if (-not (Test-Path $PhpExe)) { Say '-> Copying PHP 8.5'; Copy-Tree "$Pay\php" "$XamppDir\php" }
if (-not (Test-Path "$XamppDir\apache\bin\httpd.exe")) { Say '-> Copying Apache'; Copy-Tree "$Pay\apache" "$XamppDir\apache" } else { Say 'Apache already installed.' }
New-Item -ItemType Directory -Force -Path "$XamppDir\apache\logs" | Out-Null
& "$Pay\app\deploy\windows\configure-php.ps1" -PhpDir "$XamppDir\php" | Out-Null
$mods = Text { & $PhpExe -m }
$missing = 'bcmath', 'curl', 'fileinfo', 'gd', 'intl', 'mbstring', 'openssl', 'pdo_mysql', 'sodium', 'zip' | Where-Object { $mods -notmatch "(?mi)^$_\s*$" }
if ($missing) { Fail "PHP is missing these parts: $($missing -join ', '). Output of php -m:`n$mods" }
Say 'PHP is ready.'

# ---- 3. MariaDB 11.4 ----
Title '3/9 Database (MariaDB 11.4)'
$Mariadbd = "$MariaDir\bin\mariadbd.exe"
$Ini = "$MariaDir\my.ini"
$PwFile = "$MariaDir\.root-pw.txt"
$MariaFwd = $MariaDir -replace '\\', '/'
if (-not (Test-Path $Mariadbd)) { Say '-> Copying MariaDB'; Copy-Tree "$Pay\mariadb" $MariaDir }
if (-not (Test-Path $Ini)) {
    (Get-Content "$Pay\app\deploy\windows\my.ini" -Raw).Replace('C:/mariadb-11.4', $MariaFwd).Replace('port=3308', "port=$DbPort") | Set-Content $Ini -Encoding ascii
}
$RootPw = $null
if (-not (Test-Path "$MariaDir\data\mysql")) {
    if (Listening $DbPort) { Fail "Port $DbPort is already used by another program, so the database cannot start there." }
    $RootPw = New-Password
    Run 'Preparing the database files' { & "$MariaDir\bin\mariadb-install-db.exe" "--datadir=$MariaFwd/data" "--password=$RootPw" }
    Set-Content -Path $PwFile -Value $RootPw -NoNewline
    Admins-Only $PwFile
} elseif (-not $Update -and (Test-Path $PwFile)) {
    $RootPw = (Get-Content $PwFile -Raw).Trim()
}
if (-not (Listening $DbPort)) {
    if ($NoService) {
        Start-Process $Mariadbd -ArgumentList "--defaults-file=$Ini", '--standalone' -WindowStyle Hidden
    } else {
        if (-not (Get-Service $ServiceName -ErrorAction SilentlyContinue)) {
            Run 'Making the database start with Windows' { & $Mariadbd --install $ServiceName "--defaults-file=$Ini" }
            & sc.exe config $ServiceName start= delayed-auto | Out-Null
        }
        Start-Service $ServiceName
    }
    $t = 0; while (-not (Listening $DbPort) -and $t -lt 40) { Start-Sleep 1; $t++ }
    if (-not (Listening $DbPort)) { Fail "The database did not start. Its messages are in $MariaDir\data\mariadb-error.log" }
}
Say "The database is running on port $DbPort (this PC only)."

# ---- 4. The program ----
Title '4/9 The program'
if ($Update) {
    Set-Location $AppDir
    Get-CimInstance Win32_Process -Filter "Name='httpd.exe'" | Where-Object { $_.CommandLine -like "*$AppDir\storage\app\apache*" } |
        ForEach-Object { Say 'Stopping the running MR-POS web server'; & taskkill /PID $_.ProcessId /T /F | Out-Null }
    Run 'Backing up your data before the update' { & $PhpExe artisan pos:backup:run --tier=safety }
    Say '-> Replacing the program files (not .env, not storage)'
    & robocopy "$Pay\app" $AppDir /MIR /NFL /NDL /NJH /NJS /NP /R:2 /W:2 /XD "$Pay\app\storage" "$AppDir\storage" /XF .env | Out-Null
    if ($LASTEXITCODE -ge 8) { Fail "Copying the program failed (robocopy $LASTEXITCODE)." }
} else {
    Say "-> Copying the program to $AppDir"
    Copy-Tree "$Pay\app" $AppDir
}
Allow-Users "$AppDir\storage"
Allow-Users "$AppDir\bootstrap\cache"
Set-Location $AppDir

# ---- 5. Database accounts and the settings file (.env), new installs only ----
Title '5/9 Settings'
if ($Update) {
    Say 'Kept your .env and passwords.'
} else {
    if (-not $RootPw) { Fail "A database already exists in $MariaDir but its password file (.root-pw.txt) is missing. Use the manual guide docs\CLIENT_LAPTOP_SETUP.md (steps 6 and 7)." }
    $AppPw = New-Password; $BkPw = New-Password
    $sql = (Get-Content "$AppDir\deploy\windows\create-database.sql" -Raw).Replace('CHANGE_APP_PASSWORD', $AppPw).Replace('CHANGE_BACKUP_PASSWORD', $BkPw)
    # on a second run the accounts already exist: set their passwords to the new ones as well
    foreach ($u in "'mrpos_app'@'localhost'", "'mrpos_app'@'127.0.0.1'") { $sql += "`nALTER USER $u IDENTIFIED BY '$AppPw';" }
    foreach ($u in "'mrpos_backup'@'localhost'", "'mrpos_backup'@'127.0.0.1'") { $sql += "`nALTER USER $u IDENTIFIED BY '$BkPw';" }
    $sql += "`nFLUSH PRIVILEGES;`n"
    $env:MYSQL_PWD = $RootPw
    $ErrorActionPreference = 'Continue'
    $out = ($sql | & "$MariaDir\bin\mariadb.exe" --user=root --host=127.0.0.1 "--port=$DbPort" 2>&1 | ForEach-Object { "$_" }) -join "`n"
    $code = $LASTEXITCODE
    $ErrorActionPreference = 'Stop'
    Remove-Item Env:MYSQL_PWD
    if ($code -ne 0) { Fail "Creating the database accounts failed: $out" }
    Say 'Database and accounts created (random passwords).'

    $envFile = "$AppDir\.env"
    Copy-Item "$AppDir\.env.example" $envFile
    Set-EnvValue $envFile 'APP_URL' "http://localhost:$WebPort"
    Set-EnvValue $envFile 'DB_PORT' $DbPort
    Set-EnvValue $envFile 'DB_PASSWORD' $AppPw
    Set-EnvValue $envFile 'BACKUP_DB_PASSWORD' $BkPw
    Set-EnvValue $envFile 'BACKUP_MYSQLDUMP_PATH' "$MariaDir\bin\mariadb-dump.exe"
    Set-EnvValue $envFile 'BACKUP_MYSQL_PATH' "$MariaDir\bin\mariadb.exe"
    $br = $BackupRoot
    if ($br -eq 'auto') {
        $d = Get-CimInstance Win32_LogicalDisk -Filter "DeviceID='D:'" -ErrorAction SilentlyContinue
        $br = if ($d -and $d.DriveType -eq 3) { 'D:\MRPOS-Backups' } else { '' }
    }
    if ($br) {
        New-Item -ItemType Directory -Force -Path $br | Out-Null
        Allow-Users $br
        Set-EnvValue $envFile 'BACKUP_ROOT' $br
        Say "Backups will be saved in $br"
    } else {
        Say "No second drive (D:) found: backups stay in $AppDir\storage\app\backups. Add a USB drive as a second copy later (Backups page)." Yellow
    }
    Run 'Creating the security key' { & $PhpExe artisan key:generate --force }
}

# ---- 6. Tables and the first administrator ----
Title '6/9 Tables and administrator'
& $PhpExe artisan optimize:clear 2>&1 | Out-Null
$global:LASTEXITCODE = 0
if ($Update) {
    if ((Text { & $PhpExe artisan migrate:status }) -match 'Pending') { Run 'Applying the database changes' { & $PhpExe artisan migrate --force } } else { Say 'The database is up to date.' }
} elseif ($AdminUser) {
    Run 'Creating the tables and the administrator' { & $PhpExe artisan pos:install "--name=$AdminName" "--username=$AdminUser" "--password=$AdminPassword" --no-interaction }
} else {
    Say "`nNow type the FIRST ADMINISTRATOR: full name, login name, and a password of at least 8 characters." Yellow
    Say 'Write the login name and password down. There is no default password and no way to read it back.' Yellow
    $ok = $false
    for ($try = 1; $try -le 3 -and -not $ok; $try++) {
        $ErrorActionPreference = 'Continue'
        & $PhpExe artisan pos:install
        $ok = ($LASTEXITCODE -eq 0)
        $ErrorActionPreference = 'Stop'
        if (-not $ok -and $try -lt 3) { Say 'That did not work (see the message above). Try again.' Yellow }
    }
    if (-not $ok) { Fail 'The administrator was not created.' }
}
Run 'Preparing the screens' { & $PhpExe artisan view:cache }
New-Item -ItemType Directory -Force -Path "$AppDir\storage\app" | Out-Null
Set-Content -Path "$AppDir\storage\app\.launcher-installed" -Value (Get-Date -Format s)

# ---- 7. The shop: name, logo and theme colour (nothing is built in for one shop) ----
Title '7/9 Your shop: name, logo and colour'
$brandScript = "$AppDir\deploy\windows\shop-branding.ps1"
try {
    if ($ShopName -or $LogoPath -or $ThemeColor) {
        & $brandScript -AppDir $AppDir -PhpExe $PhpExe -ShopName $ShopName -LogoPath $LogoPath -ThemeColor $ThemeColor -Unattended
        if ($LASTEXITCODE -ne 0) { Say 'The shop details were not saved (see above). Set them in MR-POS: Settings -> Shop.' Yellow }
    } elseif ($Update) {
        Say 'Kept your shop name, logo and colour. (To change them: Settings -> Shop, or run deploy\windows\shop-branding.ps1.)'
    } elseif ($Unattended) {
        Say 'Not asked (unattended install). Set them in MR-POS: Settings -> Shop.' Yellow
    } else {
        Say 'A window opens: type the shop name, choose the logo, and pick the colour (the colours of the logo are offered).' Yellow
        & $brandScript -AppDir $AppDir -PhpExe $PhpExe
        if ($LASTEXITCODE -eq 0) { Say 'Saved.' } else { Say 'Skipped. Set them later in MR-POS: Settings -> Shop.' Yellow }
    }
} catch {
    Say "The shop details were not saved ($($_.Exception.Message)). Set them in MR-POS: Settings -> Shop." Yellow
}
$global:LASTEXITCODE = 0

# ---- 8. Automatic backups and the desktop icon ----
Title '8/9 Automatic backups and the MR-POS icon'
if (-not $NoScheduler) { & "$AppDir\deploy\windows\install-scheduler.ps1" -ProjectPath $AppDir -PhpPath $PhpExe -RunAsSystem }
if (-not $NoShortcut) { & "$AppDir\deploy\windows\create-desktop-shortcut.ps1" -AllUsers }

# ---- 9. Final check ----
Title '9/9 Final check'
$ErrorActionPreference = 'Continue'
& $PhpExe artisan pos:doctor
$doctorOk = ($LASTEXITCODE -eq 0)
$ErrorActionPreference = 'Stop'

Write-Host ''
if ($doctorOk) { Say '=== MR-POS is installed. ===' Green } else { Say '=== MR-POS is installed, but the check above lists a problem: send it to the developer. ===' Yellow }
Say "  Start it   : double-click the MR-POS icon on the Desktop (opens http://localhost:$WebPort)"
Say '  Stop it    : close the MR-POS window'
Say "  Passwords  : made automatically. Database root: $PwFile (administrators only). Program: $AppDir\.env"
Say '  Next       : log in, fill in Settings, then Backups -> Backup Now and print the Recovery Kit. Keep it away from this laptop.'
Say "  Log        : $Log"
try { Stop-Transcript | Out-Null } catch { }

if (-not $NoLaunch -and -not $Unattended) {
    Read-Host "`nPress Enter to open MR-POS now"
    $lnk = Join-Path ([Environment]::GetFolderPath('CommonDesktopDirectory')) 'MR-POS.lnk'
    if (Test-Path $lnk) { Start-Process explorer.exe "`"$lnk`"" }   # explorer starts it as the normal (not administrator) user
}
