@php($canManage = auth()->user()->can('settings.manage'))
<x-layouts.app title="Settings">
    <div class="mx-auto max-w-4xl">
        <div class="mb-4 flex gap-1 overflow-x-auto rounded-lg border border-slate-200 bg-white p-1 shadow-sm">
            @foreach($tabs as $key => $label)
                <a href="{{ route('settings.index', $key) }}"
                   class="whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium {{ $group === $key ? 'bg-brand-600 text-white hover:text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">{{ $label }}</a>
            @endforeach
        </div>

        @unless($canManage)
            <div class="mb-4 rounded-md border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">You can view these settings but not change them.</div>
        @endunless

        @if($group === 'numbering')
            <form method="POST" action="{{ route('settings.numbering') }}" class="card">
                @csrf @method('PUT')
                <div class="card-header"><h2 class="card-title">Document numbers</h2></div>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>Document</th><th>Prefix</th><th>Digits</th><th>Restart each year</th><th>Next number</th></tr></thead>
                        <tbody>
                        @foreach($sequences as $s)
                            <tr>
                                <td class="font-medium text-slate-800">{{ $s->label }}</td>
                                <td><input name="seq[{{ $s->id }}][prefix]" value="{{ old("seq.{$s->id}.prefix", $s->prefix) }}" class="input w-28" maxlength="20" @disabled(! $canManage)>
                                    @error("seq.{$s->id}.prefix")<p class="error-text">{{ $message }}</p>@enderror</td>
                                <td><input name="seq[{{ $s->id }}][padding]" type="number" min="3" max="10" value="{{ old("seq.{$s->id}.padding", $s->padding) }}" class="input w-20" @disabled(! $canManage)></td>
                                <td><input type="hidden" name="seq[{{ $s->id }}][reset_yearly]" value="0">
                                    <input type="checkbox" name="seq[{{ $s->id }}][reset_yearly]" value="1" @checked(old("seq.{$s->id}.reset_yearly", $s->reset_yearly)) @disabled(! $canManage) class="h-4 w-4 rounded border-slate-300 text-brand-600"></td>
                                <td class="text-slate-500">{{ $s->prefix }}{{ $s->reset_yearly ? now()->format('y').'-' : '' }}{{ str_pad((string) $s->next_number, $s->padding, '0', STR_PAD_LEFT) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-body border-t border-slate-200">
                    <p class="help mb-3">Changing a prefix affects new documents only. Numbers already issued are never changed, and numbers are never reused.</p>
                    @if($canManage)<button type="submit" class="btn btn-primary">Save numbering</button>@endif
                </div>
            </form>
        @elseif($group === 'payment_methods')
            <div class="card overflow-x-auto">
                <div class="card-header"><h2 class="card-title">Payment methods</h2></div>
                <table class="table">
                    <thead><tr><th>Name</th><th>Kind</th><th>Needs a reference</th><th>Order</th><th>Used</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @foreach($methods as $m)
                        <tr>
                            <td colspan="7" class="p-0">
                                <div class="flex flex-wrap items-center gap-2 px-4 py-2.5">
                                    <form method="POST" action="{{ route('payment-methods.update', $m) }}" class="flex flex-1 flex-wrap items-center gap-3">
                                        @csrf @method('PUT')
                                        <input name="name" value="{{ $m->name }}" class="input w-44" maxlength="50" required @disabled(! $canManage)>
                                        @if($m->is_system)
                                            <input type="hidden" name="kind" value="{{ $m->kind }}">
                                            <span class="w-40 text-slate-600">{{ \App\Models\PaymentMethod::KINDS[$m->kind] ?? $m->kind }} <span class="badge badge-gray">system</span></span>
                                        @else
                                            <select name="kind" class="input w-52" @disabled(! $canManage)>@foreach($kinds as $k => $label)<option value="{{ $k }}" @selected($m->kind === $k)>{{ $label }}</option>@endforeach</select>
                                        @endif
                                        <label class="flex items-center gap-1.5 text-sm"><input type="checkbox" name="requires_reference" value="1" @checked($m->requires_reference) @disabled(! $canManage) class="h-4 w-4 rounded border-slate-300 text-brand-600"> reference</label>
                                        <input name="sort_order" type="number" min="0" max="9999" value="{{ $m->sort_order }}" class="input w-20" @disabled(! $canManage)>
                                        <span class="text-xs text-slate-500">{{ $m->supplier_payments_count }} payment(s)</span>
                                        @if($m->is_active)<span class="badge badge-green">On</span>@else<span class="badge badge-gray">Off</span>@endif
                                        @if($canManage)<button class="btn btn-secondary btn-sm">Save</button>@endif
                                    </form>
                                    @if($canManage && ! $m->is_system)
                                        <form method="POST" action="{{ route('payment-methods.toggle', $m) }}">@csrf<button class="btn btn-secondary btn-sm" data-no-loading>{{ $m->is_active ? 'Switch off' : 'Switch on' }}</button></form>
                                        @if($m->supplier_payments_count === 0)
                                            <form method="POST" action="{{ route('payment-methods.destroy', $m) }}" data-confirm="Delete “{{ $m->name }}”?" data-confirm-label="Delete" data-danger="1">@csrf @method('DELETE')<button class="btn btn-secondary btn-sm text-red-600">Delete</button></form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                @foreach(['name', 'kind', 'sort_order'] as $f)@error($f)<p class="error-text px-5 pb-2">{{ $message }}</p>@enderror @endforeach
            </div>

            @if($canManage)
                <form method="POST" action="{{ route('payment-methods.store') }}" class="card mt-4">
                    @csrf
                    <div class="card-header"><h2 class="card-title">Add a payment method</h2></div>
                    <div class="card-body grid gap-4 sm:grid-cols-3">
                        <x-form.input name="name" label="Name" placeholder="e.g. Meezan Bank" required />
                        <x-form.select name="kind" label="Kind" :options="$kinds" value="bank" />
                        <div class="flex items-end"><x-form.checkbox name="requires_reference" label="Ask for a reference number" :checked="false" /></div>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-200 px-5 py-3">
                        <p class="help">Cash and Customer Credit are needed by the system and cannot be removed. A method that has been used can be switched off, never deleted, so old payments keep their record.</p>
                        <button class="btn btn-primary">Add method</button>
                    </div>
                </form>
            @endif
        @else
            <form method="POST" action="{{ route('settings.update', $group) }}" enctype="multipart/form-data" class="card">
                @csrf @method('PUT')
                <div class="card-header"><h2 class="card-title">{{ $tabs[$group] }}</h2></div>
                <fieldset class="card-body grid gap-4 sm:grid-cols-2" @disabled(! $canManage)>
                    @foreach($fields as $key => $def)
                        @php($field = str_replace('.', '_', $key))
                        @switch($def['type'])
                            @case('bool')
                                <x-form.checkbox :name="$key" :label="$def['label']" :checked="$values[$key]" :help="$def['help'] ?? null" class="sm:col-span-2" />
                                @break
                            @case('select')
                                <x-form.select :name="$key" :label="$def['label']" :options="$def['options']" :value="$values[$key]" :help="$def['help'] ?? null" />
                                @break
                            @case('text')
                                <x-form.textarea :name="$key" :label="$def['label']" :value="$values[$key]" :help="$def['help'] ?? null" class="sm:col-span-2" />
                                @break
                            @case('decimal')
                            @case('int')
                                <x-form.input :name="$key" :label="$def['label']" type="number" step="{{ $def['type'] === 'int' ? '1' : '0.01' }}" :value="$values[$key]" :help="$def['help'] ?? null" />
                                @break
                            @case('color')
                                {{-- the theme colour: a colour picker, the colours of the logo as one-click swatches, and how a button will look --}}
                                <div class="sm:col-span-2" x-data="{ c: @js(old($field, $values[$key])) }">
                                    <label class="label" for="{{ $field }}">{{ $def['label'] }}</label>
                                    <div class="flex flex-wrap items-center gap-3">
                                        <input type="color" id="{{ $field }}" name="{{ $field }}" x-model="c" class="h-10 w-16 cursor-pointer rounded border border-slate-300 bg-white p-0.5">
                                        <input type="text" x-model="c" maxlength="7" pattern="#[0-9a-fA-F]{6}" class="input w-28 font-mono" aria-label="Colour code">
                                        @if($logoColors)
                                            <span class="text-xs text-slate-500">From your logo:</span>
                                            @foreach($logoColors as $swatch)
                                                <button type="button" data-no-loading class="h-8 w-8 rounded-full border-2 border-white shadow ring-1 ring-slate-300" style="background: {{ $swatch }}"
                                                        :class="c.toLowerCase() === '{{ $swatch }}' ? 'ring-2 ring-slate-900' : ''" @click="c = '{{ $swatch }}'" title="{{ $swatch }}" aria-label="Use {{ $swatch }}"></button>
                                            @endforeach
                                        @endif
                                        <span class="rounded-lg px-3 py-1.5 text-sm font-medium text-white shadow-sm" :style="'background:' + c">Preview</span>
                                    </div>
                                    @if($def['help'] ?? null)<p class="help">{{ $def['help'] }}</p>@endif
                                    @error($field)<p class="error-text">{{ $message }}</p>@enderror
                                </div>
                                @break
                            @default
                                <x-form.input :name="$key" :label="$def['label']" :value="$values[$key]" :help="$def['help'] ?? null" />
                        @endswitch
                    @endforeach

                    @if($group === 'shop')
                        <div class="sm:col-span-2">
                            <label class="label">Logo</label>
                            <div class="flex items-center gap-4">
                                @if($hasLogo)<img src="{{ route('branding.logo') }}?v={{ time() }}" alt="" class="h-16 w-16 rounded border border-slate-200 bg-white object-contain p-1">@endif
                                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="text-sm">
                            </div>
                            @error('logo')<p class="error-text">{{ $message }}</p>@enderror
                            <p class="help">PNG, JPG or WebP, up to 1 MB. Shown on the login page, the sidebar and printed receipts. Without a logo, a round badge with the shop's initials is used.</p>
                            <div class="mt-2"><x-form.checkbox name="theme_from_logo" label="Take the theme colour from the new logo" :checked="true" /></div>
                            @if($hasLogo)<div class="mt-2"><x-form.checkbox name="remove_logo" label="Remove the current logo" :checked="false" /></div>@endif
                        </div>
                    @endif

                    @if($group === 'pictures')
                        {{-- live preview of the picture boxes: follows the numbers above before anything is saved --}}
                        <div class="sm:col-span-2" id="picture-preview"
                             x-data="{ s: {}, px(f, d) { const n = parseInt(document.getElementById('pictures_' + f)?.value, 10); return (isNaN(n) ? d : Math.min(Math.max(n, 1), 800)) + 'px'; },
                                       read() { this.s = { lw: this.px('list_width', 44), lh: this.px('list_height', 44), tw: this.px('till_width', 56), th: this.px('till_height', 56) }; } }"
                             x-init="read()" @input.window="read()">
                            <label class="label">Preview</label>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="overflow-x-auto rounded-md border border-dashed border-slate-300 bg-white p-3">
                                    <div class="mb-2 text-xs text-slate-500">Products list</div>
                                    <div class="flex items-center gap-3">
                                        <div class="flex shrink-0 items-center justify-center rounded border border-slate-200 bg-slate-100 text-[10px] text-slate-500" :style="{ width: s.lw, height: s.lh }">picture</div>
                                        <div class="text-sm font-medium text-slate-900">HP 85A Toner</div>
                                    </div>
                                </div>
                                <div class="rounded-md border border-dashed border-slate-300 bg-white p-3">
                                    <div class="mb-2 text-xs text-slate-500">Till quick pick</div>
                                    <div class="w-48 rounded-lg border border-slate-200 p-3 shadow-sm">
                                        <div class="flex flex-wrap gap-2.5">
                                            <div class="flex max-w-full shrink-0 items-center justify-center rounded border border-slate-200 bg-slate-100 text-[10px] text-slate-500" :style="{ width: s.tw, height: s.th }">picture</div>
                                            <div class="min-w-20 flex-1 basis-0"><div class="text-sm font-medium text-slate-900">HP 85A Toner</div><div class="text-[11px] text-slate-600">HP · CE285A</div></div>
                                        </div>
                                        <div class="mt-1.5 text-base font-semibold text-slate-900">4,500.00</div>
                                    </div>
                                </div>
                            </div>
                            <p class="help">A picture keeps its own shape inside the box and is never stretched. Only the size on screen changes, so no picture has to be uploaded again.</p>
                        </div>
                    @endif
                    @if($group === 'labels')
                        {{-- live preview of one label, twice its real size: follows the form above before anything is saved. It repeats the sums of LabelText::layout(). --}}
                        <div class="sm:col-span-2" id="label-preview"
                             x-data="{ sizes: @js(\App\Support\LabelSizes::SIZES), fonts: @js(collect(\App\Support\PrintFont::FONTS)->map(fn ($f) => $f[1])), styles: @js(\App\Support\LabelText::STYLES),
                                       fallback: @js(app(\App\Services\SettingsService::class)->string('shop.name') ?: 'My Shop'), l: null,
                                       read() {
                                           const val = (n) => document.getElementById('labels_' + n)?.value, on = (n) => !!document.querySelector('input[type=checkbox][name=labels_' + n + ']')?.checked;
                                           const z = this.sizes[val('default_size')], st = this.styles[val('font_style')], mm = (n) => val(n) === 'auto' ? null : parseFloat(val(n)) * 25.4 / 72;
                                           if (!z || !st) return;
                                           const c = { shop: mm('shop_size'), name: mm('name_size'), code: mm('code_size'), price: mm('price_size') }, show = { shop: on('show_shop_name'), name: on('show_product_name'), price: on('show_price') };
                                           const f = { shop: c.shop ?? z.text.shop * 0.82, name: c.name ?? z.text.name * 0.8, code: c.code ?? z.text.foot * 0.66, price: c.price ?? z.text.foot * 0.86 };
                                           const line = { shop: f.shop / 0.82, name: f.name / 0.8, foot: c.code === null && c.price === null ? z.text.foot : Math.max(f.code * 1.25, show.price ? f.price / 0.86 : 0) };
                                           const inner = z.h - 2 * z.pad[1], needed = Math.max(6.35, 0.15 * (z.w - 2 * z.pad[0])), gaps = 0.4 * (1 + (show.shop ? 1 : 0) + (show.name ? 1 : 0));
                                           let lines = show.name ? 2 : 0;
                                           const text = () => (show.shop ? line.shop : 0) + lines * line.name + line.foot;
                                           if (lines === 2 && inner - gaps - text() < 8.35) lines = 1;
                                           const reduced = inner - gaps - text() < needed, k = 2 * (reduced ? Math.max(0.1, (inner - gaps - needed) / text()) : 1);
                                           this.l = { show, reduced, shop: (val('shop_name') || '').trim() || this.fallback, family: this.fonts[val('font')], strong: st[1], nameWeight: st[2], codeWeight: st[3], slant: st[4], lines,
                                                      w: z.w * 2 + 'mm', h: z.h * 2 + 'mm', pad: z.pad[1] * 2 + 'mm ' + z.pad[0] * 2 + 'mm',
                                                      f: Object.fromEntries(Object.entries(f).map(([n, v]) => [n, v * k + 'mm'])), line: Object.fromEntries(Object.entries(line).map(([n, v]) => [n, v * k + 'mm'])), nameHeight: line.name * k * lines + 'mm' };
                                       } }"
                             x-init="read()" @input.window="read()" @change.window="read()">
                            <label class="label">Preview (twice the real size)</label>
                            <template x-if="l">
                                <div class="overflow-x-auto rounded-md border border-dashed border-slate-300 bg-slate-100 p-3">
                                    <div class="flex flex-col overflow-hidden bg-white text-center text-black shadow" :style="{ width: l.w, height: l.h, padding: l.pad, gap: '0.8mm', fontFamily: l.family, fontStyle: l.slant }">
                                        <div x-show="l.show.shop" class="shrink-0 overflow-hidden whitespace-nowrap" :style="{ height: l.line.shop, lineHeight: l.line.shop, fontSize: l.f.shop, fontWeight: l.strong }" x-text="l.shop"></div>
                                        <div x-show="l.show.name" class="shrink-0 overflow-hidden" :style="{ height: l.nameHeight, lineHeight: l.line.name, fontSize: l.f.name, fontWeight: l.nameWeight }">HP 85A Toner Cartridge CE285A Black, 1,600 pages</div>
                                        <div class="mx-auto min-h-0 w-4/5 flex-1" style="background: repeating-linear-gradient(90deg, #000 0 2px, #fff 2px 5px, #000 5px 9px, #fff 9px 11px, #000 11px 13px, #fff 13px 17px)"></div>
                                        <div class="flex shrink-0 items-center whitespace-nowrap" :class="l.show.price ? 'justify-between' : 'justify-center'" :style="{ height: l.line.foot, lineHeight: 1.2 }">
                                            <span style="font-family: Consolas, 'Courier New', monospace; font-style: normal; letter-spacing: .06em" :style="{ fontSize: l.f.code, fontWeight: l.codeWeight }">P-000123</span>
                                            <span x-show="l.show.price" :style="{ fontSize: l.f.price, fontWeight: l.strong }">{{ app(\App\Services\SettingsService::class)->string('currency.symbol') }} 4500</span>
                                        </div>
                                    </div>
                                    <p x-show="l.reduced" class="mt-2 text-xs font-medium text-amber-700">These sizes are too big for this label: when printing, the text is made smaller, as shown here, so the barcode still scans.</p>
                                </div>
                            </template>
                        </div>
                        <p class="help sm:col-span-2">
                            Barcodes are printed at their standard size, never stretched to fill a label: a maker's EAN-13, UPC-A or EAN-8 number as that GS1 barcode, any other code as Code 128 (ISO/IEC 15417),
                            with the narrowest bar a whole number of printer dots (at least 0.25 mm), the blank space (quiet zone) scanners need on both sides and bars at least 6.35 mm tall.
                            @can('products.view')<a href="{{ route('labels.index') }}">Print labels</a>@endcan
                        </p>
                    @endif
                    @if($group === 'printing')
                        {{-- live preview of the two fonts: follows the drop-downs above before anything is saved --}}
                        <div class="sm:col-span-2" id="font-preview"
                             x-data="{ fonts: @js(collect(\App\Support\PrintFont::FONTS)->map(fn ($f) => $f[1])), t: '', a: '', bold: false,
                                       read() { this.t = document.getElementById('printing_thermal_font')?.value; this.a = document.getElementById('printing_a4_font')?.value;
                                                this.bold = !!document.querySelector('input[type=checkbox][name=printing_bold_text]')?.checked; } }"
                             x-init="read()" @change.window="read()">
                            <label class="label">Preview</label>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="rounded-md border border-dashed border-slate-300 bg-white p-3 text-[12px] leading-snug text-black" :style="'font-family:' + fonts[t] + ';' + (bold ? 'font-weight:700' : '')">
                                    <div class="text-center text-[15px] font-bold">{{ app(\App\Services\SettingsService::class)->string('shop.name') ?: 'My Shop' }}</div>
                                    <div class="text-center">Thermal receipt · INV-000123</div>
                                    <div class="my-1 border-t border-dashed border-black"></div>
                                    <div class="flex justify-between"><span>HP 85A Toner × 2</span><span>9,000.00</span></div>
                                    <div class="flex justify-between"><span>Refill 12A × 1</span><span>1,200.00</span></div>
                                    <div class="my-1 border-t border-dashed border-black"></div>
                                    <div class="flex justify-between text-[14px] font-bold"><span>TOTAL</span><span>10,200.00</span></div>
                                </div>
                                <div class="rounded-md border border-dashed border-slate-300 bg-white p-3 text-[12px] text-black" :style="'font-family:' + fonts[a] + ';' + (bold ? 'font-weight:700' : '')">
                                    <div class="text-[17px] font-bold">{{ app(\App\Services\SettingsService::class)->string('shop.name') ?: 'My Shop' }}</div>
                                    <div class="mb-2">A4 invoice / quotation · QTN-000045</div>
                                    <div class="flex justify-between border-b border-slate-300 py-0.5"><span>HP LaserJet 1020 × 1</span><span>32,000.00</span></div>
                                    <div class="flex justify-between border-b border-slate-300 py-0.5"><span>Installation at site</span><span>1,500.00</span></div>
                                    <div class="mt-1 flex justify-between text-[14px] font-bold"><span>Total</span><span>Rs. 33,500.00</span></div>
                                </div>
                            </div>
                            <p class="help">Change the drop-downs to see each font; press Save to use it. Downloaded PDFs always use their own built-in font.</p>
                        </div>
                        <div class="rounded-md border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600 sm:col-span-2">
                            Receipts are printed by the browser to the printer set as the Windows default on each counter PC, so any 80 mm thermal printer
                            with a Windows driver works. The settings above control the layout (paper width, margins, font size, copies and automatic printing).
                            For one-click printing without the print dialog, see the installation guide (Chrome/Edge "kiosk printing").
                        </div>
                    @endif
                </fieldset>
                @if($canManage)
                    <div class="flex justify-end border-t border-slate-200 px-5 py-3">
                        <button type="submit" class="btn btn-primary">Save {{ strtolower($tabs[$group]) }} settings</button>
                    </div>
                @endif
            </form>
        @endif
    </div>
</x-layouts.app>
