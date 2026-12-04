<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\BrandingService;
use App\Support\ThemeColor;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Throwable;

/**
 * Sets the shop's name, logo and theme colour from the command line. The installer's "Your shop" window uses it, and it can be
 * run again at any time (the same can be done in Settings -> Shop). Every change is written to the audit trail.
 */
class BrandCommand extends Command
{
    protected $signature = 'pos:brand
        {--name= : the shop name, printed on receipts and shown on every screen}
        {--logo= : path to the logo picture (PNG, JPG or WebP)}
        {--color= : theme colour as #rrggbb, or "auto" to take it from the logo}
        {--suggest= : print the main colours of this picture, most used first, one per line, and stop}
        {--json : print the current name, logo and colour as JSON, and stop}';

    protected $description = "Set the shop's name, logo and theme colour (or list the colours of a logo).";

    public function handle(BrandingService $branding): int
    {
        if ($this->option('json')) {
            $this->line((string) json_encode(['name' => $branding->shopName(), 'logo' => $branding->logoPath(), 'color' => $branding->color()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        if ($file = $this->option('suggest')) {
            if (! is_file($file)) {
                $this->error("No such file: {$file}");

                return self::FAILURE;
            }
            foreach (ThemeColor::fromImage($file) as $hex) {
                $this->line($hex);
            }

            return self::SUCCESS;
        }

        $name = $this->option('name');
        $logo = $this->option('logo');
        $color = $this->option('color');

        if ($logo !== null && $logo !== '' && ! is_file($logo)) {
            $this->error("No such file: {$logo}");

            return self::FAILURE;
        }

        if ($name !== null || $logo !== null || $color !== null) {
            try {
                $changes = $branding->apply($name, $logo, $color);
            } catch (InvalidArgumentException $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            } catch (Throwable $e) {
                $this->error('The shop details could not be saved: '.$e->getMessage());

                return self::FAILURE;
            }
            $this->info($changes === [] ? 'Nothing changed.' : 'Saved: '.implode(', ', array_keys($changes)).'.');
            if (strtolower((string) $color) === 'auto' && ! isset($changes['theme.color'])) {
                $this->warn('No colour could be taken from the logo, so the theme colour was left as it is.');
            }
        }

        $this->table(['', ''], [
            ['Shop name', $branding->shopName()],
            ['Logo', $branding->logoPath() ?? '(none: a badge with the initials '.$branding->initials().' is shown)'],
            ['Theme colour', $branding->color().' (buttons: '.ThemeColor::palette($branding->color())[600].')'],
        ]);

        return self::SUCCESS;
    }
}
