<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Shop details are no longer built into the program (every shop now sets its own name, logo and colour). Until now the first shop's
 * details were the built-in defaults, so an installation that relied on them would suddenly print "My Shop" after this update.
 *
 * For an installation that is already in use (it has users), every detail it never changed is saved as its own setting, with the
 * values it printed until now, together with the logo and colour it showed. A new installation has no users while its tables are
 * made, so nothing happens there: it starts blank and the installer asks for its name, logo and colour.
 */
return new class extends Migration
{
    /** key => [group, type, the value the installation showed until now] */
    private const EARLIER = [
        'shop.name' => ['shop', 'string', 'MR TECH'],
        'shop.tagline' => ['shop', 'text', 'Deal in: Photocopier, Printer, Projector, Scanner, Label, Thermal Printer, Sale & Services, General Order Suppliers'],
        'shop.address' => ['shop', 'text', 'Shop # 14B, Ground Floor, Taj Mahal Plaza, 6th Road, Rawalpindi'],
        'shop.phone' => ['shop', 'string', '0313-5556182'],
        'shop.email' => ['shop', 'string', 'mrtec.555@gmail.com'],
        'receipt.footer' => ['receipt', 'text', 'Thank you for shopping at MR TECH!'],
        'theme.color' => ['shop', 'color', '#c0121b'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('users') || ! DB::table('users')->exists()) {
            return;   // a new installation
        }

        $stored = DB::table('settings')->pluck('key')->all();
        foreach (self::EARLIER as $key => [$group, $type, $value]) {
            if (! in_array($key, $stored, true)) {
                DB::table('settings')->insert(['group' => $group, 'key' => $key, 'value' => $value, 'type' => $type, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        // the built-in logo it showed while no logo was uploaded
        $logo = DB::table('settings')->where('key', 'shop.logo_path')->value('value');
        $builtIn = public_path('brand/mr-logo.svg');
        if (($logo === null || $logo === '') && is_file($builtIn)) {
            $dir = rtrim((string) config('mrpos.files_path'), '\/').DIRECTORY_SEPARATOR.'branding';
            File::ensureDirectoryExists($dir);
            File::copy($builtIn, $dir.DIRECTORY_SEPARATOR.'logo-earlier.svg');
            DB::table('settings')->updateOrInsert(['key' => 'shop.logo_path'], ['group' => 'shop', 'type' => 'string', 'value' => 'branding/logo-earlier.svg', 'created_at' => now(), 'updated_at' => now()]);
        }

        Cache::forget('settings.values');   // SettingsService's cache of the stored values
    }

    public function down(): void
    {
        // Nothing to undo: from now on these are simply the shop's own settings.
    }
};
