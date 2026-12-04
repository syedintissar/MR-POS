<#
.SYNOPSIS
  "Your shop": the shop's name, logo and theme colour. The installer runs it on a new installation; run it again at any time to
  change them (the same can be done in MR-POS under Settings -> Shop).

  A window asks for the shop name and the logo. The colours of the logo are offered as one-click swatches (the main one is
  chosen for you), or any other colour can be picked. Nothing here belongs to one shop: every shop sets its own.
  Everything is saved with "php artisan pos:brand", which writes it to the audit trail.

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File C:\MR-POS\deploy\windows\shop-branding.ps1
.EXAMPLE
  powershell -ExecutionPolicy Bypass -File C:\MR-POS\deploy\windows\shop-branding.ps1 -ShopName "Star Computers" -LogoPath D:\logo.png -ThemeColor auto -Unattended

  Exit code: 0 saved, 3 skipped, 1 failed.
#>
param(
    [string]$AppDir = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path,
    [string]$PhpExe = 'C:\xampp\php\php.exe',
    [string]$ShopName,
    [string]$LogoPath,
    [string]$ThemeColor,       # #rrggbb, or "auto" to take it from the logo
    [switch]$Unattended        # no window: save what was given on the command line
)

$ErrorActionPreference = 'Stop'

function Invoke-Artisan([string[]]$ArgList) {
    Push-Location $AppDir
    try {
        $ErrorActionPreference = 'Continue'      # PHP writes notices to stderr
        $out = & $PhpExe artisan @ArgList 2>&1 | ForEach-Object { "$_" }
        return @{ Code = $LASTEXITCODE; Out = ($out -join "`n").Trim() }
    } finally {
        Pop-Location
    }
}

function Save-Brand([string]$Name, [string]$Logo, [string]$Color) {
    $a = @('pos:brand', '--no-interaction')
    if ($Name) { $a += '--name=' + ($Name -replace '"', '') }     # Windows PowerShell 5.1 cannot pass a " inside an argument safely
    if ($Logo) { $a += "--logo=$Logo" }
    if ($Color) { $a += "--color=$Color" }
    return Invoke-Artisan $a
}

if (-not (Test-Path $PhpExe)) { Write-Host "PHP was not found at $PhpExe" -ForegroundColor Red; exit 1 }
if (-not (Test-Path (Join-Path $AppDir 'artisan'))) { Write-Host "MR-POS was not found in $AppDir" -ForegroundColor Red; exit 1 }

# ---- without a window (the installer's -Unattended, or a script) ----
if ($Unattended) {
    if (-not $ShopName -and -not $LogoPath -and -not $ThemeColor) { Write-Host 'Nothing to set.'; exit 3 }
    $color = if ($ThemeColor) { $ThemeColor } elseif ($LogoPath) { 'auto' } else { '' }
    $r = Save-Brand $ShopName $LogoPath $color
    Write-Host $r.Out
    exit $(if ($r.Code -eq 0) { 0 } else { 1 })
}

# ---- the window ----
Add-Type -AssemblyName System.Windows.Forms
Add-Type -AssemblyName System.Drawing
[System.Windows.Forms.Application]::EnableVisualStyles()

# what is set now (a new installation: no name yet, no logo, the default colour)
$current = @{ name = ''; logo = $null; color = '#1d4ed8' }
$r = Invoke-Artisan @('pos:brand', '--json')
if ($r.Code -eq 0) {
    try {
        $j = ($r.Out -split "`r?`n" | Where-Object { $_.Trim().StartsWith('{') } | Select-Object -Last 1) | ConvertFrom-Json
        $current.name = "$($j.name)"; $current.logo = $j.logo; $current.color = "$($j.color)"
    } catch { }
}
if ($current.name -eq 'My Shop') { $current.name = '' }   # the blank default: let the owner type it

$script:logoFile = $null      # a NEW logo chosen in this window (null: keep the current one)
$script:chosen = $current.color
$script:saved = $false
$script:logoStream = $null

$font = New-Object System.Drawing.Font('Segoe UI', 10)
$form = New-Object System.Windows.Forms.Form
$form.Text = 'MR-POS: your shop'
$form.ClientSize = New-Object System.Drawing.Size(600, 476)
$form.StartPosition = 'CenterScreen'
$form.FormBorderStyle = 'FixedDialog'
$form.MaximizeBox = $false
$form.MinimizeBox = $false
$form.TopMost = $true
$form.Font = $font
$tip = New-Object System.Windows.Forms.ToolTip

function New-Label([string]$Text, [int]$X, [int]$Y, [int]$W, [int]$H) {
    $l = New-Object System.Windows.Forms.Label
    $l.Text = $Text; $l.Location = New-Object System.Drawing.Point($X, $Y); $l.Size = New-Object System.Drawing.Size($W, $H)
    $form.Controls.Add($l)
    return $l
}
function New-Button([string]$Text, [int]$X, [int]$Y, [int]$W) {
    $b = New-Object System.Windows.Forms.Button
    $b.Text = $Text; $b.Location = New-Object System.Drawing.Point($X, $Y); $b.Size = New-Object System.Drawing.Size($W, 32)
    $form.Controls.Add($b)
    return $b
}

$null = New-Label 'Your shop name and logo appear on every screen and on every receipt and invoice. You can change them later in MR-POS under Settings > Shop.' 20 12 560 42
$null = New-Label 'Shop name' 20 62 200 22
$txtName = New-Object System.Windows.Forms.TextBox
$txtName.Location = New-Object System.Drawing.Point(20, 85); $txtName.Size = New-Object System.Drawing.Size(560, 28); $txtName.MaxLength = 150
$txtName.Text = $current.name
$form.Controls.Add($txtName)

$null = New-Label 'Logo (PNG, JPG or WebP)' 20 126 300 22
$pic = New-Object System.Windows.Forms.PictureBox
$pic.Location = New-Object System.Drawing.Point(20, 150); $pic.Size = New-Object System.Drawing.Size(110, 110)
$pic.SizeMode = 'Zoom'; $pic.BorderStyle = 'FixedSingle'; $pic.BackColor = [System.Drawing.Color]::White
$form.Controls.Add($pic)
$btnLogo = New-Button 'Choose logo...' 145 150 150
$lblLogo = New-Label $(if ($current.logo) { 'Current logo is kept unless you choose another.' } else { 'No logo yet: a round badge with the shop''s initials is used.' }) 145 190 435 66
$lblLogo.ForeColor = [System.Drawing.Color]::DimGray

$null = New-Label 'Theme colour (buttons, links and the menu)' 20 272 400 22
$flow = New-Object System.Windows.Forms.FlowLayoutPanel
$flow.Location = New-Object System.Drawing.Point(20, 296); $flow.Size = New-Object System.Drawing.Size(560, 48)
$form.Controls.Add($flow)
$btnOther = New-Button 'Other colour...' 20 350 150
$preview = New-Label '' 186 350 220 32
$preview.TextAlign = 'MiddleCenter'; $preview.ForeColor = [System.Drawing.Color]::White
$preview.Font = New-Object System.Drawing.Font('Segoe UI', 10, [System.Drawing.FontStyle]::Bold)
$lblHint = New-Label 'Choose a logo to see its colours here.' 20 390 560 38
$lblHint.ForeColor = [System.Drawing.Color]::DimGray

$btnSave = New-Button 'Save' 370 432 100
$btnSkip = New-Button 'Skip' 480 432 100
$form.AcceptButton = $btnSave
$form.CancelButton = $btnSkip

function Set-Colour([string]$Hex) {
    $script:chosen = $Hex.ToLower()
    $preview.BackColor = [System.Drawing.ColorTranslator]::FromHtml($Hex)
    $preview.Text = "Sample button  $($script:chosen)"
    foreach ($c in $flow.Controls) {
        $c.FlatAppearance.BorderSize = $(if ($c.Tag -eq $script:chosen) { 4 } else { 1 })
    }
}

function Show-Swatches([string[]]$Colors) {
    $flow.Controls.Clear()
    foreach ($hex in $Colors) {
        $b = New-Object System.Windows.Forms.Button
        $b.Size = New-Object System.Drawing.Size(42, 42)
        $b.FlatStyle = 'Flat'
        $b.FlatAppearance.BorderColor = [System.Drawing.Color]::Black
        $b.BackColor = [System.Drawing.ColorTranslator]::FromHtml($hex)
        $b.Tag = $hex.ToLower()
        $tip.SetToolTip($b, $hex)
        $b.Add_Click({ Set-Colour $this.Tag })
        $flow.Controls.Add($b)
    }
}

function Show-Logo([string]$File) {
    try {
        $bytes = [IO.File]::ReadAllBytes($File)
        $script:logoStream = New-Object IO.MemoryStream(, $bytes)     # the picture box reads from it while it is shown
        $pic.Image = [System.Drawing.Image]::FromStream($script:logoStream)
    } catch {
        $pic.Image = $null      # e.g. WebP: Windows cannot preview it here, but MR-POS can use it
    }
}

function Read-LogoColours([string]$File, [bool]$PickFirst) {
    $form.Cursor = [System.Windows.Forms.Cursors]::WaitCursor
    $r = Invoke-Artisan @('pos:brand', "--suggest=$File")
    $form.Cursor = [System.Windows.Forms.Cursors]::Default
    $colors = @($r.Out -split "`r?`n" | ForEach-Object { $_.Trim() } | Where-Object { $_ -match '^#[0-9a-fA-F]{6}$' })
    Show-Swatches $colors
    if ($colors.Count -gt 0) {
        if ($PickFirst) { Set-Colour $colors[0] } else { Set-Colour $script:chosen }
        $lblHint.Text = 'These colours are taken from your logo; the main one is chosen. Click another, or pick any colour with "Other colour...". A light colour is darkened a little so button text stays readable.'
    } else {
        Set-Colour $script:chosen
        $lblHint.Text = 'No colour was found in the logo: pick one with "Other colour...".'
    }
}

$btnLogo.Add_Click({
    $dlg = New-Object System.Windows.Forms.OpenFileDialog
    $dlg.Title = 'Choose the shop logo'
    $dlg.Filter = 'Pictures (*.png;*.jpg;*.jpeg;*.webp)|*.png;*.jpg;*.jpeg;*.webp'
    if ($dlg.ShowDialog($form) -eq [System.Windows.Forms.DialogResult]::OK) {
        if ((Get-Item $dlg.FileName).Length -gt 5MB) {
            [System.Windows.Forms.MessageBox]::Show($form, 'That picture is larger than 5 MB. Choose a smaller logo file.', 'Logo', 'OK', 'Warning') | Out-Null
            return
        }
        $script:logoFile = $dlg.FileName
        $lblLogo.Text = $dlg.FileName
        Show-Logo $dlg.FileName
        Read-LogoColours $dlg.FileName $true
    }
})

$btnOther.Add_Click({
    $dlg = New-Object System.Windows.Forms.ColorDialog
    $dlg.FullOpen = $true
    $dlg.Color = [System.Drawing.ColorTranslator]::FromHtml($script:chosen)
    if ($dlg.ShowDialog($form) -eq [System.Windows.Forms.DialogResult]::OK) {
        Set-Colour ('#{0:x2}{1:x2}{2:x2}' -f $dlg.Color.R, $dlg.Color.G, $dlg.Color.B)
    }
})

$btnSave.Add_Click({
    $name = $txtName.Text.Trim()
    if (-not $name) {
        [System.Windows.Forms.MessageBox]::Show($form, 'Type the shop name.', 'Your shop', 'OK', 'Warning') | Out-Null
        $txtName.Focus() | Out-Null
        return
    }
    $form.Cursor = [System.Windows.Forms.Cursors]::WaitCursor
    $r = Save-Brand $name $script:logoFile $script:chosen
    $form.Cursor = [System.Windows.Forms.Cursors]::Default
    if ($r.Code -ne 0) {
        [System.Windows.Forms.MessageBox]::Show($form, "The shop details could not be saved:`n`n$($r.Out)", 'Your shop', 'OK', 'Error') | Out-Null
        return
    }
    $script:saved = $true
    $form.Close()
})
$btnSkip.Add_Click({ $form.Close() })

# start: the current colour, and the colours of the current logo if there is one
Set-Colour $current.color
if ($current.logo -and (Test-Path $current.logo)) {
    Show-Logo $current.logo
    Read-LogoColours $current.logo $false
}
$form.Add_Shown({ $form.Activate(); $txtName.Focus() | Out-Null })
[void]$form.ShowDialog()
if ($script:logoStream) { $script:logoStream.Dispose() }

if ($script:saved) {
    Write-Host 'Shop name, logo and colour saved.' -ForegroundColor Green
    exit 0
}
Write-Host 'Skipped: nothing was changed.' -ForegroundColor Yellow
exit 3
