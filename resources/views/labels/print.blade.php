@php
    use App\Support\LabelBarcode;
    $mm = fn (float $v) => LabelBarcode::mm($v).'mm';
    [$padX, $padY] = $size['pad'];
    $text = $size['text'];
    $sheet = $size['sheet'];
    $pages = $sheet ? array_chunk($labels, $sheet['cols'] * $sheet['rows']) : [$labels];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Labels</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, 'Segoe UI', sans-serif; color: #000; background: #e5e7eb; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .bar { position: sticky; top: 0; z-index: 5; display: flex; flex-wrap: wrap; gap: .4rem 1rem; align-items: center; padding: .6rem 1rem; background: #fff; border-bottom: 1px solid #d1d5db; font-size: 14px; }
        .bar button { padding: .4rem .9rem; border: 0; border-radius: 6px; background: #1d4ed8; color: #fff; font-size: 14px; cursor: pointer; }
        .bar small { color: #4b5563; }
        .warn { margin: .75rem 1rem; padding: .6rem .9rem; background: #fef3c7; border: 1px solid #fcd34d; border-radius: 6px; font-size: 13px; }
        .label { width: {{ $mm($size['w']) }}; height: {{ $mm($size['h']) }}; padding: {{ $mm($padY) }} {{ $mm($padX) }}; background: #fff; overflow: hidden;
                 display: flex; flex-direction: column; align-items: stretch; gap: {{ $mm(0.4) }}; page-break-inside: avoid; break-inside: avoid; }
        .shop { height: {{ $mm($text['shop']) }}; line-height: {{ $mm($text['shop']) }}; font-size: {{ $mm($text['shop'] * 0.82) }}; font-weight: 700; text-align: center; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; letter-spacing: .02em; }
        .name { height: {{ $mm($text['name'] * $layout['name_lines']) }}; line-height: {{ $mm($text['name']) }}; font-size: {{ $mm($text['name'] * 0.8) }}; font-weight: 600; text-align: center;
                overflow: hidden; display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: {{ max(1, $layout['name_lines']) }}; line-clamp: {{ max(1, $layout['name_lines']) }}; overflow-wrap: anywhere; }
        .code { flex: 0 0 auto; height: {{ $mm($layout['bar_height']) }}; display: flex; justify-content: center; }
        .code svg { display: block; flex: 0 0 auto; }
        .foot { height: {{ $mm($text['foot']) }}; display: flex; justify-content: {{ $show['price'] ? 'space-between' : 'center' }}; align-items: center; gap: {{ $mm(1) }}; white-space: nowrap; }
        .hri { font-family: Consolas, 'Courier New', monospace; font-size: {{ $mm($text['foot'] * 0.66) }}; letter-spacing: .06em; overflow: hidden; text-overflow: ellipsis; }
        .price { font-size: {{ $mm($text['foot'] * 0.86) }}; font-weight: 700; }
        @if($sheet)
        @page { size: A4; margin: 0; }
        .page { width: 210mm; height: 297mm; margin: 6mm auto; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.25); overflow: hidden;
                padding: {{ $mm($sheet['top']) }} 0 0 {{ $mm($sheet['left']) }}; display: grid; align-content: start;
                grid-template-columns: repeat({{ $sheet['cols'] }}, {{ $mm($size['w']) }}); grid-auto-rows: {{ $mm($size['h']) }};
                column-gap: {{ $mm($sheet['gap_x']) }}; row-gap: {{ $mm($sheet['gap_y']) }}; }
        .page .label { outline: 1px dashed #cbd5e1; outline-offset: -1px; }
        @media print { .page { margin: 0; box-shadow: none; page-break-after: always; break-after: page; } .page:last-child { page-break-after: auto; break-after: auto; } .page .label { outline: 0; } }
        @else
        @page { size: {{ $mm($size['w']) }} {{ $mm($size['h']) }}; margin: 0; }
        .page { display: flex; flex-wrap: wrap; gap: 3mm; padding: 4mm; }
        @media print { .page { display: block; padding: 0; } .label { margin: 0; page-break-after: always; break-after: page; } .label:last-child { page-break-after: auto; break-after: auto; } }
        @endif
        @media print { body { background: #fff; } .bar, .warn { display: none !important; } }
    </style>
</head>
<body>
    <div class="bar">
        <button type="button" onclick="window.print()">Print {{ count($labels) }} label(s)</button>
        <span>In the print box choose paper <strong>{{ $sheet ? 'A4' : LabelBarcode::mm($size['w']).' × '.LabelBarcode::mm($size['h']).' mm' }}</strong>, margins <strong>None</strong>, scale <strong>100%</strong> (not "Fit to page").</span>
        <small>Barcodes are printed at their standard size for a {{ $dpi }} dpi printer: narrowest bar a whole number of printer dots, blank margins (quiet zones) on both sides, bars at least 6.35 mm tall.</small>
    </div>
    @foreach($skipped as $s)<div class="warn">Skipped {{ $s }}</div>@endforeach
    @foreach($pages as $page)
        <div class="page">
            @foreach($page as $l)
                <div class="label">
                    @if($show['shop'])<div class="shop">{{ $shopName }}</div>@endif
                    @if($show['name'])<div class="name">{{ $l['name'] }}</div>@endif
                    <div class="code" title="{{ $l['type'] }}">{!! $l['svg'] !!}</div>
                    <div class="foot"><span class="hri">{{ $l['value'] }}</span>@if($l['price'] !== null)<span class="price">{{ $currency }} {{ $l['price'] }}</span>@endif</div>
                </div>
            @endforeach
        </div>
    @endforeach
    @if(! count($labels))<p style="padding:1rem">Nothing to print.</p>@endif
</body>
</html>
