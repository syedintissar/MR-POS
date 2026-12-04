<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Services\SettingsService;
use App\Support\ThemeColor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Concerns\RefreshesSeededDatabase;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshesSeededDatabase;

    private string $files;

    protected function setUp(): void
    {
        parent::setUp();
        $this->files = sys_get_temp_dir().DIRECTORY_SEPARATOR.'mrpos-branding-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->files);
        config(['mrpos.files_path' => $this->files]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->files);
        parent::tearDown();
    }

    private function settings(): SettingsService
    {
        return app(SettingsService::class);
    }

    /** A red logo with a little blue, on white. */
    private function logo(): string
    {
        $img = imagecreatetruecolor(90, 60);
        imagefilledrectangle($img, 0, 0, 89, 59, imagecolorallocate($img, 255, 255, 255));
        imagefilledrectangle($img, 10, 10, 69, 49, imagecolorallocate($img, 0xD3, 0x2F, 0x2F));
        imagefilledrectangle($img, 70, 10, 89, 29, imagecolorallocate($img, 0x15, 0x65, 0xC0));
        $file = $this->files.DIRECTORY_SEPARATOR.'upload.png';
        imagepng($img, $file);

        return $file;
    }

    public function test_a_new_installation_starts_blank_with_an_initials_badge_and_the_default_colour(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('My Shop')
            ->assertSee('/branding/mark.svg', false)
            ->assertSee('--color-brand-600:'.ThemeColor::palette(ThemeColor::DEFAULT)[600], false)
            ->assertDontSee('MR TECH');

        $svg = $this->get('/branding/mark.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml')->getContent();
        $this->assertStringContainsString('>MS</text>', $svg);
    }

    public function test_the_theme_colour_and_name_set_in_settings_reach_every_page_and_the_badge(): void
    {
        $admin = User::factory()->withRole('Admin')->create();

        $this->actingAs($admin)->put('/admin/settings/shop', ['shop_name' => 'Star <Computers>', 'theme_color' => '#D32F2F'])->assertSessionHasNoErrors();
        $this->assertSame('#d32f2f', strtolower($this->settings()->string('theme.color')));

        $this->actingAs($admin)->get('/')->assertOk()->assertSee('--color-brand-600:#d32f2f', false);
        $svg = $this->get('/branding/mark.svg')->getContent();
        $this->assertStringContainsString('>SC</text>', $svg);
        $this->assertStringContainsString('fill="#d32f2f"', $svg);
        $this->assertStringNotContainsString('<Computers>', $svg);

        $this->actingAs($admin)->put('/admin/settings/shop', ['shop_name' => 'Star', 'theme_color' => 'red;}</style>'])->assertSessionHasErrors('theme_color');
        $this->actingAs($admin)->put('/admin/settings/shop', ['shop_name' => 'Star'])->assertSessionHasNoErrors();
        $this->assertSame('#d32f2f', strtolower($this->settings()->string('theme.color')), 'a form without a colour keeps the colour');
    }

    public function test_a_new_logo_can_set_the_theme_colour_and_its_colours_are_offered_as_swatches(): void
    {
        $admin = User::factory()->withRole('Admin')->create();
        $upload = new UploadedFile($this->logo(), 'logo.png', 'image/png', null, true);

        $this->actingAs($admin)->put('/admin/settings/shop', ['shop_name' => 'Red Shop', 'theme_color' => '#1d4ed8', 'theme_from_logo' => 1, 'logo' => $upload])->assertSessionHasNoErrors();

        $this->assertSame('#d32f2f', $this->settings()->string('theme.color'));
        $this->actingAs($admin)->get('/admin/settings/shop')->assertOk()->assertSee('title="#d32f2f"', false)->assertSee('title="#1565c0"', false);
        $this->actingAs($admin)->get('/')->assertOk()->assertSee('/branding/logo', false)->assertDontSee('/branding/mark.svg', false);
    }

    public function test_the_brand_command_sets_name_logo_and_colour_and_lists_the_colours_of_a_logo(): void
    {
        $logo = $this->logo();

        $this->artisan('pos:brand', ['--suggest' => $logo])->expectsOutput('#d32f2f')->expectsOutput('#1565c0')->assertSuccessful();

        $this->artisan('pos:brand', ['--name' => 'Zafar Traders', '--logo' => $logo, '--color' => 'auto'])->assertSuccessful();
        $this->assertSame('Zafar Traders', $this->settings()->string('shop.name'));
        $this->assertSame('#d32f2f', $this->settings()->string('theme.color'));
        $this->assertStringStartsWith('branding/logo-', $this->settings()->string('shop.logo_path'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'settings_changed']);
        $this->get('/branding/logo')->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->artisan('pos:brand', ['--color' => '#00ff00'])->assertSuccessful();
        $this->assertSame('#00ff00', $this->settings()->string('theme.color'));

        $this->artisan('pos:brand', ['--color' => 'green'])->assertFailed();
        $this->artisan('pos:brand', ['--logo' => $this->files.DIRECTORY_SEPARATOR.'missing.png'])->assertFailed();
        $this->assertSame('#00ff00', $this->settings()->string('theme.color'), 'a refused change changes nothing');
    }

    public function test_an_installation_in_use_keeps_the_details_it_printed_until_now(): void
    {
        $migration = require database_path('migrations/2026_12_04_100000_keep_earlier_shop_branding.php');

        // a new installation (no users yet while its tables are made) is left blank
        $migration->up();
        $this->settings()->flush();
        $this->assertSame('My Shop', $this->settings()->string('shop.name'));
        $this->assertSame('', $this->settings()->string('shop.logo_path'));

        // an installation in use: what it never changed is kept as it was, what it changed stays its own
        User::factory()->withRole('Admin')->create();
        DB::table('settings')->insert(['group' => 'shop', 'key' => 'shop.phone', 'value' => '0300-1234567', 'type' => 'string', 'created_at' => now(), 'updated_at' => now()]);
        $migration->up();
        $this->settings()->flush();

        $this->assertSame('MR TECH', $this->settings()->string('shop.name'));
        $this->assertSame('0300-1234567', $this->settings()->string('shop.phone'));
        $this->assertSame('Thank you for shopping at MR TECH!', $this->settings()->string('receipt.footer'));
        $this->assertSame('#c0121b', $this->settings()->string('theme.color'));
        $this->assertSame('branding/logo-earlier.svg', $this->settings()->string('shop.logo_path'));
        $this->assertFileExists($this->files.DIRECTORY_SEPARATOR.'branding'.DIRECTORY_SEPARATOR.'logo-earlier.svg');
        $this->get('/branding/logo')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    }
}
