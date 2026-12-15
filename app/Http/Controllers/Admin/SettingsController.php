<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\IpAllowList;
use App\Models\DocumentSequence;
use App\Models\PaymentMethod;
use App\Services\AuditLogger;
use App\Services\BrandingService;
use App\Services\SettingsService;
use App\Support\SettingsCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingsController extends Controller
{
    /** Tabs shown on the settings screen (backup settings live on the Backups page). */
    public const TABS = [
        'shop' => 'Shop',
        'currency' => 'Currency',
        'tax' => 'Sales tax',
        'sales' => 'Sales',
        'payment_methods' => 'Payment methods',
        'inventory' => 'Inventory',
        'pictures' => 'Product pictures',
        'printing' => 'Printing',
        'labels' => 'Barcode labels',
        'receipt' => 'Receipt text',
        'security' => 'Security',
        'numbering' => 'Document numbers',
    ];

    public function __construct(private readonly SettingsService $settings, private readonly AuditLogger $audit, private readonly BrandingService $branding) {}

    public function index(string $group = 'shop'): View
    {
        $this->authorize('settings.view');
        abort_unless(array_key_exists($group, self::TABS), 404);
        $special = in_array($group, ['numbering', 'payment_methods'], true);   // tabs with their own form

        return view('admin.settings.index', [
            'tabs' => self::TABS,
            'group' => $group,
            'fields' => $special ? [] : collect(SettingsCatalogue::forGroup($group))->reject(fn ($d) => $d['hidden'] ?? false)->all(),
            'values' => $special ? [] : $this->settings->group($group),
            'sequences' => $group === 'numbering' ? DocumentSequence::query()->orderBy('id')->get() : collect(),
            'methods' => $group === 'payment_methods' ? PaymentMethod::query()->withCount('supplierPayments')->orderBy('sort_order')->orderBy('name')->get() : collect(),
            'kinds' => array_diff_key(PaymentMethod::KINDS, ['customer_credit' => 1]),
            'hasLogo' => $this->branding->logoPath() !== null,
            'logoColors' => $group === 'shop' ? $this->branding->suggestColors() : [],
        ]);
    }

    public function update(Request $request, string $group): RedirectResponse
    {
        $this->authorize('settings.manage');
        abort_unless(array_key_exists($group, self::TABS) && ! in_array($group, ['numbering', 'payment_methods'], true), 404);

        $defs = collect(SettingsCatalogue::forGroup($group))->reject(fn ($d) => $d['hidden'] ?? false);
        $rules = $defs->mapWithKeys(fn ($d, $key) => [str_replace('.', '_', $key) => $d['rules']])->all();

        if ($group === 'shop') {
            $rules['logo'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'];
            $rules['remove_logo'] = ['nullable', 'boolean'];
            $rules['theme_from_logo'] = ['nullable', 'boolean'];
        }

        $validated = $request->validate($rules);

        if ($group === 'security') {
            $list = IpAllowList::parse((string) ($validated['security_ip_allowlist'] ?? ''));
            if ($list !== [] && ! IpAllowList::permits($request->ip(), $list)) {
                throw ValidationException::withMessages([
                    'security_ip_allowlist' => "Your own address ({$request->ip()}) is not in this list, so saving it would lock you out. Add it first.",
                ]);
            }
        }

        $values = [];
        foreach ($defs as $key => $def) {
            $field = str_replace('.', '_', $key);
            if ($def['type'] === 'color' && ($validated[$field] ?? null) === null) {
                continue;   // no colour sent: keep the one there is
            }
            $values[$key] = $def['type'] === 'bool' ? $request->boolean($field) : ($validated[$field] ?? null);
        }

        if ($group === 'shop') {
            if ($request->hasFile('logo')) {
                try {
                    $values['shop.logo_path'] = $this->branding->storeLogo($request->file('logo')->getRealPath());
                } catch (InvalidArgumentException $e) {
                    throw ValidationException::withMessages(['logo' => $e->getMessage()]);
                }
                // "take the theme colour from this logo": its main colour replaces the one chosen above
                if ($request->boolean('theme_from_logo')) {
                    $stored = rtrim((string) config('mrpos.files_path'), '\/').DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $values['shop.logo_path']);
                    if ($fromLogo = $this->branding->suggestColors($stored)[0] ?? null) {
                        $values['theme.color'] = $fromLogo;
                    }
                }
            } elseif ($request->boolean('remove_logo')) {
                $values['shop.logo_path'] = '';
            }
        }

        $changes = $this->settings->setMany($values, $request->user());

        return redirect()->route('settings.index', $group)->with('success', $changes === [] ? 'Nothing changed.' : 'Settings saved.');
    }

    public function updateNumbering(Request $request): RedirectResponse
    {
        $this->authorize('settings.manage');

        $data = $request->validate([
            'seq' => ['required', 'array'],
            'seq.*.prefix' => ['nullable', 'regex:/^[A-Za-z0-9\-_\/]{0,20}$/'],
            'seq.*.padding' => ['required', 'integer', 'min:3', 'max:10'],
            'seq.*.reset_yearly' => ['nullable', 'boolean'],
        ], ['seq.*.prefix.regex' => 'Prefixes may contain letters, numbers, - _ / only (max 20 characters).']);

        DB::transaction(function () use ($data) {
            $old = [];
            $new = [];

            foreach (DocumentSequence::query()->whereIn('id', array_keys($data['seq']))->lockForUpdate()->get() as $seq) {
                $in = $data['seq'][$seq->id];
                $row = ['prefix' => (string) ($in['prefix'] ?? ''), 'padding' => (int) $in['padding'], 'reset_yearly' => (bool) ($in['reset_yearly'] ?? false)];

                if ($row !== ['prefix' => $seq->prefix, 'padding' => $seq->padding, 'reset_yearly' => $seq->reset_yearly]) {
                    $old[$seq->doc_type] = ['prefix' => $seq->prefix, 'padding' => $seq->padding, 'reset_yearly' => $seq->reset_yearly];
                    $new[$seq->doc_type] = $row;
                    $seq->update($row);
                }
            }

            if ($new !== []) {
                $this->audit->log('numbering_changed', 'settings', 'Document numbering changed: '.implode(', ', array_keys($new)), null, $old, $new);
            }
        });

        return redirect()->route('settings.index', 'numbering')->with('success', 'Document numbering saved. Numbers already issued are not renumbered.');
    }

    /** The logo is public on purpose: it appears on the login page and on printed receipts. */
    public function logo(): BinaryFileResponse
    {
        $path = $this->branding->logoPath();
        abort_unless($path !== null, 404);
        $type = strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg' ? 'image/svg+xml' : 'image/png';   // uploads are always re-encoded to PNG

        return response()->file($path, ['Cache-Control' => 'public, max-age=3600', 'Content-Type' => $type]);
    }

    /** For a shop without a logo: a round badge with its initials in its theme colour (login page, menu, browser tab). Public like the logo. */
    public function mark(): Response
    {
        return response($this->branding->markSvg(), 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'public, max-age=3600']);
    }
}
