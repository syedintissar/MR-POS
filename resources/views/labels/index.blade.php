<x-layouts.app title="Barcode labels">
    <div class="mx-auto max-w-5xl space-y-4">
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <div><label class="label">Find products</label><input type="search" name="q" value="{{ request('q') }}" placeholder="Name, SKU, barcode or model" class="input w-64" autofocus></div>
            <div><label class="label">Category</label>
                <select name="category" class="input w-48"><option value="">All</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>
                        @foreach($c->children as $ch)<option value="{{ $ch->id }}" @selected(request('category') == $ch->id)>&nbsp;&nbsp;↳ {{ $ch->name }}</option>@endforeach
                    @endforeach</select></div>
            <button class="btn btn-secondary" data-no-loading>Search</button>
        </form>

        <form method="GET" action="{{ route('labels.print') }}" target="_blank" class="space-y-4" x-data>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Label settings</h2>
                    @can('settings.view')<a href="{{ route('settings.index', 'labels') }}" class="text-sm">Font, text sizes and defaults in Settings</a>@endcan
                </div>
                <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div><label class="label" for="size">Label size</label>
                        <select id="size" name="size" class="input">@foreach($sizes as $k => $label)<option value="{{ $k }}" @selected($defaults['size'] === $k)>{{ $label }}</option>@endforeach</select></div>
                    <div class="space-y-1.5">
                        <span class="label">Print on each label</span>
                        <x-form.checkbox name="show_shop_name" label="Shop name" :checked="$defaults['show_shop_name']" />
                        <x-form.checkbox name="show_product_name" label="Product name" :checked="$defaults['show_product_name']" />
                        <x-form.checkbox name="show_price" label="Price" :checked="$defaults['show_price']" />
                    </div>
                    <div><label class="label" for="shop_name">Shop name on the label</label>
                        <input id="shop_name" name="shop_name" value="{{ $defaults['shop_name'] }}" maxlength="40" class="input">
                        <p class="help">A short name fits small labels better.</p></div>
                </div>
                <div class="card-body flex flex-wrap justify-end gap-2 border-t border-slate-200">
                    <button type="button" class="btn btn-secondary" data-no-loading
                            @click="document.querySelectorAll('[data-stock]').forEach(i => i.value = Math.max(0, Math.round(parseFloat(i.dataset.stock) || 0)))">Fill with stock on hand</button>
                    <button type="button" class="btn btn-secondary" data-no-loading @click="document.querySelectorAll('[data-stock]').forEach(i => i.value = 0)">Clear</button>
                    <button type="submit" class="btn btn-primary" data-no-loading>Print labels</button>
                </div>
            </div>

            <div class="card overflow-x-auto">
                <table class="table">
                    <thead><tr><th>SKU</th><th>Product</th><th>Barcode printed</th><th class="text-right">In stock</th><th class="w-32">How many labels</th></tr></thead>
                    <tbody>
                    @forelse($products as $p)
                        <tr>
                            <td class="font-mono text-xs text-slate-600">{{ $p->sku }}</td>
                            <td class="font-medium text-slate-900">{{ $p->name }}</td>
                            <td class="font-mono text-xs text-slate-600">{{ $p->barcode ?: $p->sku }} @unless($p->barcode)<span class="text-slate-400">(SKU)</span>@endunless</td>
                            <td class="text-right">{{ \App\Support\Decimal::trim($p->current_stock) }} {{ $p->unit->short_name }}</td>
                            <td><input type="number" min="0" max="500" name="items[{{ $p->id }}]" value="0" data-stock="{{ $p->current_stock }}" class="input"></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No products found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <p class="help">Labels use the product's barcode, or its SKU when it has none. A maker's EAN-13, UPC-A or EAN-8 number is printed as that GS1 barcode; any other code as Code 128 (ISO/IEC 15417). Every scanner reads both.
                Barcodes are printed at their standard size, never stretched: the narrowest bar is at least 0.25 mm (EAN/UPC 0.264 mm, 80%), with the blank space (quiet zone) scanners need on both sides and bars at least 6.35 mm tall.
                A code too long for the chosen label is listed on the print page instead of being squeezed; choose a wider label for it.
                Only the products listed above are included; search again to add others. The label page opens in a new tab and prints from there.</p>
        </form>
    </div>
</x-layouts.app>
