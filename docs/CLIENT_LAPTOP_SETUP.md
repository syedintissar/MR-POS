# Installing MR-POS on a Fresh Laptop

## The easy way: the one-click installer

**On the developer's PC (once per release):**

```cmd
cd /d D:\MR-POS
powershell -ExecutionPolicy Bypass -File deploy\windows\installer\make-installer.ps1
```

It builds the folder `D:\MR-POS-Installer` (about 550 MB) holding Apache, PHP 8.5, MariaDB 11.4, the Visual C++ runtime and the program at the current commit, with its packages and screens ready. Copy the whole folder to a USB stick. (`-Zip` also makes `D:\MR-POS-Installer.zip`.)

**On the client's laptop (64-bit Windows 10 or 11, no internet needed):**

1. Copy the `MR-POS-Installer` folder from the USB stick to the laptop, for example to the Desktop.
2. Open it and double-click **INSTALL-MR-POS.cmd**. Answer **Yes** when Windows asks for permission.
3. Wait (5 to 10 minutes). When it asks, type the **first administrator**: full name, login name and a password of at least 8 characters. Write them down.
4. **Your shop.** A window opens: type the **shop name** and press **Choose logo…** to pick the shop's logo (PNG, JPG or WebP). The main colours of the logo appear as round swatches and the main one is chosen as the **theme colour** (buttons, links, the menu); click another swatch or **Other colour…** to change it, then **Save**. A light colour is darkened just enough to keep button text readable. Without a logo, a round badge with the shop's initials is used. **Skip** leaves it for later (*Settings → Shop* in the program, or run `deploy\windows\shop-branding.ps1` again). The installer is the same for every shop: no shop's name, logo or colour is built in.
5. At the end press **Enter**: the POS opens in the browser. From now on, open it with the **MR-POS** icon on the Desktop and stop it by closing its window.

What it does by itself: installs the Visual C++ runtime; puts PHP and Apache in `C:\xampp`, MariaDB in `C:\mariadb-11.4` (a Windows service on port 3308, reachable from this laptop only) and the program in `C:\MR-POS`; creates the database and its two accounts with **random passwords** (root password in `C:\mariadb-11.4\.root-pw.txt`, readable by administrators only; the program's in `C:\MR-POS\.env`); saves backups to `D:\MRPOS-Backups` when the laptop has a D: drive; registers the automatic backups; puts the MR-POS icon on every user's Desktop; and runs the final check (`pos:doctor`). A log is kept in `C:\Users\Public\Documents\MR-POS-install-log.txt`.

If it stops with a red message, fix what it says and double-click **INSTALL-MR-POS.cmd** again: it continues and never deletes data.

**Updating later:** build a new installer on the developer's PC, close the MR-POS window on the laptop, and run the new **INSTALL-MR-POS.cmd**. It sees that MR-POS is installed, **backs up the data first**, replaces the program files (never `.env`, uploads or backups) and applies the database changes. Passwords, settings, roles, the shop's name, logo and colour, and data stay. Step by step:

1. On the laptop, make a backup in the program (**Backups → Backup Now**) and copy it to a USB stick. The installer makes its own backup too.
2. Close the MR-POS window.
3. Copy the new `MR-POS-Installer` folder to the laptop and double-click **INSTALL-MR-POS.cmd** in it. Answer **Yes**.
4. It must say **"MR-POS is already installed in C:\MR-POS. This is an UPDATE"**. If it says *New installation*, close it and call the developer: the program is in another folder.
5. When it finishes, open MR-POS. The version at the bottom of the page is the new one, and the products, sales and customers are all there.

Never delete `C:\MR-POS` or `C:\mariadb-11.4` to update: the shop's data is in them.

**Without the window** (for a scripted install): `install.ps1 -ShopName "Star Computers" -LogoPath D:\logo.png -ThemeColor auto` (`-ThemeColor` is `#rrggbb` or `auto` for the logo's main colour). The same can be set at any time with `php artisan pos:brand --name="…" --logo=… --color=auto`.

Then do steps 10 and 11 below (first look, restart test).

---

## Manual installation (if the installer cannot be used)

For a Windows 10 or 11 laptop with **nothing installed**. At the end:
- the program is in `C:\MR-POS`;
- the database starts by itself when the laptop is switched on;
- backups go to `D:\MRPOS-Backups`;
- the POS is opened with the **MR-POS icon** on the Desktop (or, if you choose option B in step 8, it runs all the time).

Before you start:
- The **internet is needed only during this installation**. Afterwards the shop works with no internet.
- Almost every step is a command. Open the Start menu, type `cmd`, right-click **Command Prompt** and choose **Run as administrator**. Use that one window for the whole guide.
- Copy one block at a time, paste it, press Enter, and wait until it finishes.
- You choose **three passwords** along the way: the database root password, the application's database password and the backup account's password. Use letters and digits only (no `&`, `%`, `"` or spaces). Write them down and keep them away from the laptop.
- The same PHP, Apache and MariaDB versions run on the developer's PC, and the desktop icon was tested there. The full sequence has not been run end to end on a blank laptop, so do it once before the client is waiting and tell the developer if a step differs.
- Have the login of a GitHub account that may read the (private) repository ready.

Time: about 45 minutes, most of it downloads.

---

## 1. Install Git, Node.js, XAMPP and the Visual C++ runtime

```cmd
winget install --id Git.Git -e --accept-source-agreements --accept-package-agreements
winget install --id OpenJS.NodeJS.LTS -e --accept-package-agreements
winget install --id Microsoft.VCRedist.2015+.x64 -e --accept-package-agreements
winget install --id ApacheFriends.Xampp.8.2 -e --accept-package-agreements
```

If `winget` is not recognised, open the Microsoft Store, install **App Installer**, and try again.

XAMPP installs to `C:\xampp`. Only its Apache web server is used. Do **not** start XAMPP's own MySQL.

**Now close the Command Prompt and open a new one as administrator**, so that `git` and `npm` are found. Check:

```cmd
git --version
node -v
npm -v
```

## 2. Replace XAMPP's PHP with PHP 8.5

XAMPP brings PHP 8.2; MR-POS needs 8.3 or newer. This swaps in PHP 8.5.10 (the thread-safe build Apache needs) and keeps the old one as `php_old`.

```cmd
ren C:\xampp\php php_old
mkdir C:\xampp\php
curl -L -o "%TEMP%\php85.zip" https://windows.php.net/downloads/releases/archives/php-8.5.10-Win32-vs17-x64.zip
tar -xf "%TEMP%\php85.zip" -C C:\xampp\php
C:\xampp\php\php.exe -v
```

The last line must say `PHP 8.5.10`. If the download fails, use this address in the `curl` line instead: `https://downloads.php.net/~windows/releases/archives/php-8.5.10-Win32-vs17-x64.zip`

## 3. Get the program from GitHub

The repository is private, so a GitHub sign-in window opens: sign in with an account that may read it.

```cmd
git clone https://github.com/syedintissar/MR-POS.git C:\MR-POS
cd /d C:\MR-POS
dir deploy\windows\MR-POS.ps1
```

If `dir` says **File Not Found**, the desktop icon has not been merged into `main` on GitHub yet (pull request #5). Either merge it on GitHub first and run `git pull`, or switch to its branch:

```cmd
git switch phase-10-desktop-launcher
```

From here on, every command is run inside `C:\MR-POS`.

## 4. Prepare PHP and Composer

```cmd
powershell -ExecutionPolicy Bypass -File deploy\windows\configure-php.ps1
curl -L -o C:\xampp\php\composer.phar https://getcomposer.org/download/latest-stable/composer.phar
C:\xampp\php\php.exe -m
```

The list printed by the last command must include `bcmath`, `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `sodium` and `zip`.

## 5. Install the database (MariaDB 11.4)

```cmd
curl -L -o "%TEMP%\mariadb.zip" https://archive.mariadb.org/mariadb-11.4.13/winx64-packages/mariadb-11.4.13-winx64.zip
tar -xf "%TEMP%\mariadb.zip" -C C:\
ren C:\mariadb-11.4.13-winx64 mariadb-11.4
copy deploy\windows\my.ini C:\mariadb-11.4\my.ini
```

Create the data folder with **your root password** in place of `ROOTPASS`, then make the database a Windows service that starts with the laptop:

```cmd
C:\mariadb-11.4\bin\mariadb-install-db.exe --datadir=C:/mariadb-11.4/data --password=ROOTPASS
powershell -ExecutionPolicy Bypass -File deploy\windows\install-mariadb-service.ps1
```

It must end with `Service MariaDB114 is Running`.

## 6. Create the databases and the two accounts

```cmd
copy deploy\windows\create-database.sql C:\mariadb-11.4\setup.sql
notepad C:\mariadb-11.4\setup.sql
```

In Notepad replace `CHANGE_APP_PASSWORD` (two places) and `CHANGE_BACKUP_PASSWORD` (two places) with your two passwords, save and close. Then run it (it asks for the root password from step 5) and delete the file, because it holds the passwords:

```cmd
C:\mariadb-11.4\bin\mariadb.exe --user=root -p --host=127.0.0.1 --port=3308 < C:\mariadb-11.4\setup.sql
del C:\mariadb-11.4\setup.sql
```

## 7. The settings file (`.env`)

```cmd
copy .env.example .env
mkdir D:\MRPOS-Backups
notepad .env
```

In Notepad change these four lines (the last one starts with `# ` in the file: remove the `# `), then save and close:

```ini
APP_URL=http://localhost:8088
DB_PASSWORD=your application password from step 6
BACKUP_DB_PASSWORD=your backup password from step 6
BACKUP_ROOT=D:\MRPOS-Backups
```

If you will choose option B in step 8, use `APP_URL=http://mr-pos.local` instead.

No `D:` drive on the laptop? Use a USB drive's letter instead, or leave `BACKUP_ROOT` as it was (backups then stay in `C:\MR-POS\storage\app\backups`, which does not protect against a disk failure).

## 8. Choose how the POS starts

|  | **A. Desktop icon** (recommended) | B. Always on |
|---|---|---|
| Starts | when someone double-clicks **MR-POS** | with Windows, even when nobody is logged in |
| Stops | when its window is closed | only when the laptop shuts down |
| Address | `http://localhost:8088` | `http://mr-pos.local` |

Do **A or B**, not both. The database runs all the time in both cases (step 5).

### 8A. The desktop icon

Make the icon. Run this while logged in as the Windows user who will work on the laptop (if that is a different account from the one you are using now, log in as that user and run the line again in a normal Command Prompt):

```cmd
powershell -ExecutionPolicy Bypass -File deploy\windows\create-desktop-shortcut.ps1
```

A blue **POS** icon called **MR-POS** appears on the Desktop. **Double-click it.** A window opens. The first time it installs everything, which takes 5 to 15 minutes and needs the internet:

1. `Installing PHP packages (composer)`
2. `Installing front-end packages (npm)`, then `Building the screens (npm run build)`
3. `Creating the security key`
4. `First-time setup of the database`: type the **first administrator's** name, login name and password. There is no default password.
5. `Preparing the screens for a fast first page`
6. `Starting Apache on port 8088`. The browser opens the login page.

If a red message appears, the window waits for Enter. Fix what it says and double-click the icon again: it continues where it stopped.

**Every day after that:** double-click **MR-POS**, then work in the browser. Leave the window open (you can minimise it). To stop, close the window or press **Q** in it. Apache stops with it.

Check the setup while the window is open:

```cmd
C:\xampp\php\php.exe artisan pos:doctor
```

It must end with `All required checks passed.`

Optional: start MR-POS by itself when the user logs in to Windows:

```cmd
powershell -Command "Copy-Item ([Environment]::GetFolderPath('Desktop') + '\MR-POS.lnk') ([Environment]::GetFolderPath('Startup'))"
```

Optional: other computers on the shop network can use the POS at `http://<laptop-ip>:8088` while the window is open. Allow that once with `powershell -ExecutionPolicy Bypass -File deploy\windows\setup-firewall.ps1 -Port 8088`.

### 8B. Always on (Apache as a Windows service)

Install the program. `pos:install` asks for the name, login name and password of the **first administrator**; there is no default password.

```cmd
C:\xampp\php\php.exe C:\xampp\php\composer.phar install --no-dev --optimize-autoloader
C:\xampp\php\php.exe artisan key:generate
npm ci
npm run build
C:\xampp\php\php.exe artisan pos:install
C:\xampp\php\php.exe artisan pos:doctor
C:\xampp\php\php.exe artisan optimize
```

`pos:doctor` must end with `All required checks passed.` Then set up the address and the web server:

```cmd
type deploy\windows\httpd-vhosts.client.conf >> C:\xampp\apache\conf\extra\httpd-vhosts.conf
(echo.& echo 127.0.0.1 mr-pos.local)>> C:\Windows\System32\drivers\etc\hosts
C:\xampp\apache\bin\httpd.exe -t
```

The last line must say `Syntax OK`. Then make Apache a Windows service that starts with the laptop:

```cmd
C:\xampp\apache\bin\httpd.exe -k install
sc config Apache2.4 start= auto
net start Apache2.4
```

If Apache will not start, another program is using port 80 (often Skype or IIS). Find it with `netstat -ano | findstr :80` and stop it.

Open the POS automatically when Windows starts (run this while logged in as the user who will work on the laptop):

```cmd
(echo [InternetShortcut]& echo URL=http://mr-pos.local/)> "%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup\MR-POS.url"
```

## 9. Automatic backups (the scheduler)

Runs the automatic daily backup and the nightly checks, whether or not anybody is logged in. With option A the backups run even while the MR-POS window is closed: they only need the database.

```cmd
powershell -ExecutionPolicy Bypass -File deploy\windows\install-scheduler.ps1 -ProjectPath C:\MR-POS -RunAsSystem
```

## 10. First look

With the POS open in the browser (option A: the MR-POS window is open; option B: `start http://mr-pos.local`):

```cmd
C:\xampp\php\php.exe artisan pos:backup:run --tier=manual
C:\xampp\php\php.exe artisan pos:backup:verify --latest
dir D:\MRPOS-Backups\manual
C:\xampp\php\php.exe artisan pos:integrity:check
```

Log in with the administrator you created. A backup file must be listed in `D:\MRPOS-Backups\manual`, verification must say `PASSED` and the integrity check must say it passed. Then, in the program:

1. **Settings:** shop name, address, phone, logo and theme colour (*Settings → Shop*; the logo's colours are offered as swatches), receipt text; test the receipt printer with one sale.
2. **Backups → Backup Now** once from the page too (this proves the web server can write to `D:`), then print the **Recovery Kit** and keep it away from the laptop.
3. **Money → Cash & bank → Accounts:** check the accounts and where each payment method pays into, then enter each account's opening balance.
4. Products, suppliers and customers: see [GO_LIVE.md](GO_LIVE.md).

## 11. Prove that it starts after a restart

Restart the laptop and log in to Windows.

- **Option A:** double-click **MR-POS** (or wait, if you copied it to Startup). The login page must open.
- **Option B:** the browser must open the POS login page without anyone starting anything.

To check by hand:

```cmd
sc query MariaDB114 | findstr STATE
sc query Apache2.4 | findstr STATE
schtasks /query /tn "MRPOS Scheduler"
```

`MariaDB114` must say `RUNNING`. `Apache2.4` must say `RUNNING` for option B; for option A it does not exist, which is correct. Finally switch the Wi-Fi off and open the POS again: it must work exactly the same.

---

## Installing an update later

With the shop closed (option A: close the MR-POS window first), in an administrator Command Prompt:

```cmd
cd /d C:\MR-POS
C:\xampp\php\php.exe artisan pos:backup:run --tier=manual
git pull
C:\xampp\php\php.exe C:\xampp\php\composer.phar install --no-dev --optimize-autoloader
npm ci
npm run build
C:\xampp\php\php.exe artisan migrate --force
C:\xampp\php\php.exe artisan optimize
C:\xampp\php\php.exe artisan pos:integrity:check
```

Option A: then double-click **MR-POS** as usual. (If you forget `migrate`, the icon notices the waiting database changes, makes a safety backup and applies them itself.)

## If something goes wrong

| What you see | What to do |
|---|---|
| `winget` is not recognised | Install **App Installer** from the Microsoft Store |
| A download stops half-way (`curl: (18)`), or `tar` says the file is damaged | Run the same `curl` line again with `-C -` added after `curl` (it continues where it stopped). The MariaDB file is about 95 MB |
| `git` or `npm` is not recognised after step 1 | Close the Command Prompt and open a new one as administrator |
| The MR-POS window opens Notepad and says to fill in `DB_PASSWORD` | Step 7 was not finished: fill in both passwords, save, double-click the icon again |
| The MR-POS window says `Installing PHP packages` or `npm` failed | Usually no internet. Connect and double-click the icon again |
| The MR-POS window says `Apache did not start. Is port 8088 used…` | Another program has port 8088: find it with `netstat -ano \| findstr :8088`. Or change `$Port = 8088` at the top of `deploy\windows\MR-POS.ps1` (and `APP_URL` in `.env`) |
| The MR-POS window flashes and disappears | Run it in the Command Prompt to read the message: `powershell -ExecutionPolicy Bypass -File C:\MR-POS\deploy\windows\MR-POS.ps1` |
| `pos:install` or `pos:doctor` says the database cannot be reached | `sc query MariaDB114` must say RUNNING; check `DB_PASSWORD` in `.env`, then run `C:\xampp\php\php.exe artisan config:clear` |
| Option B: the browser says "This site can't be reached" | `net start Apache2.4`; check that `C:\Windows\System32\drivers\etc\hosts` has the line `127.0.0.1 mr-pos.local` |
| Option B: the XAMPP welcome page opens instead of the POS | The `httpd-vhosts` line in 8B was not run, or Apache was not restarted: `net stop Apache2.4` then `net start Apache2.4` |
| A page shows "500 Server Error" | `notepad C:\MR-POS\storage\logs\laravel.log` (option A also: `storage\logs\apache-error.log`) and send the last lines to the developer |
| A red backup warning on the dashboard | Open **Backups**: each warning says what to fix. "Scheduled-task runner is not running" means step 9 was not done |
| After changing `.env` nothing changes | `C:\xampp\php\php.exe artisan optimize:clear` (the settings were cached), then option B: `C:\xampp\php\php.exe artisan optimize` |

## What must never be lost

- The file `C:\MR-POS\.env` (it holds the `APP_KEY` and the database passwords). It is not on GitHub and not inside the backups. The Recovery Kit prints what is needed from it.
- The backups in `D:\MRPOS-Backups`. If `C:` and `D:` are two parts of the same disk, a disk failure takes both: copy the newest backup to a USB drive every week.
