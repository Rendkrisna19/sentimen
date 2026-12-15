@php
    use App\Models\Label;
    use App\Services\Report\ReportService;
    use App\Support\SvgChart;

    $safe = fn ($t) => ReportService::pdfSafe($t);
    $t = $report['totals'];
    $sentiment = $report['sentiment'];
    $labeled = $t['labeled'];
    $share = fn ($n) => $labeled ? round($n / $labeled * 100, 1) : 0;
    $fmt = fn ($v) => number_format($v, 1, ',', '.').'%';
    $int = fn ($v) => number_format($v, 0, ',', '.');
    $color = ['positive' => '#22B07D', 'neutral' => '#F4B740', 'negative' => '#F0592A'];
    $names = Label::SENTIMENTS;
    $rows = $report['trend']['rows'];
    $maxTrend = max(1, ...array_map(fn ($r) => $r['positive'] + $r['neutral'] + $r['negative'], $rows ?: [['positive' => 0, 'neutral' => 0, 'negative' => 0]]));
    $chartHeight = 105;
    $overNames = array_column($report['recommendations'], 'aspect');
    $watchNames = array_column($report['watch'], 'aspect');
    $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/logo-rsud.png')));
    $donut = SvgChart::dataUri(SvgChart::donut(
        array_map(fn ($k) => ['value' => $sentiment[$k], 'color' => $color[$k]], array_keys($sentiment)),
        180, $int($labeled), 'ulasan berlabel',
    ));
    $section = 0;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Analisis Sentimen - RSUD dr. Loekmono Hadi Kudus</title>
    <style>
        @page { margin: 78px 42px 64px 42px; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.2px; color: #162034; line-height: 1.55; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }
        .muted { color: #6B748A; }
        .right { text-align: right; }
        .center { text-align: center; }

        /* Kop tiap halaman */
        .hdr { position: fixed; top: -58px; left: 0; right: 0; border-bottom: 2px solid #1F4FD8; padding-bottom: 7px; }
        .hdr td { vertical-align: middle; }
        .brand { font-size: 12px; font-weight: bold; color: #1A378C; }
        .brand small { display: block; font-size: 7.5px; font-weight: normal; color: #6B748A; }
        .pn:before { content: counter(page); }
        .ftr { position: fixed; bottom: -40px; left: 0; right: 0; border-top: 1px solid #E4E8F1; padding-top: 6px; font-size: 7.5px; color: #6B748A; }

        /* Judul dokumen */
        .doc-title { margin: 4px 0 0; font-size: 20px; font-weight: bold; color: #162034; line-height: 1.25; }
        .doc-sub { margin: 3px 0 0; font-size: 11px; color: #1F4FD8; }
        .meta { margin-top: 14px; background: #F4F6FB; border: 1px solid #E4E8F1; }
        .meta td { padding: 6px 12px; font-size: 8.8px; }
        .meta .k { width: 17%; color: #6B748A; }
        .meta .v { font-weight: bold; }

        /* Judul bagian */
        .sec { margin: 22px 0 9px; page-break-after: avoid; }
        .sec td { vertical-align: middle; }
        .sec .n { width: 20px; height: 20px; background: #1F4FD8; color: #fff; text-align: center; font-weight: bold; font-size: 10px; }
        .sec .t { padding-left: 9px; font-size: 12.5px; font-weight: bold; color: #1A378C; border-bottom: 1px solid #DCE6FE; }

        /* Sorotan */
        .hl { background: #EEF3FF; border-left: 4px solid #1F4FD8; padding: 9px 13px; }
        .hl p { margin: 0 0 4px; }
        .hl p:last-child { margin: 0; }

        /* Kartu KPI */
        .kpi td { width: 25%; }
        .card { border: 1px solid #E4E8F1; padding: 9px 11px 8px; }
        .kpi .v { font-size: 18px; font-weight: bold; line-height: 1.2; }
        .kpi .l { font-size: 7.8px; color: #6B748A; text-transform: uppercase; letter-spacing: .4px; }

        /* Tabel data */
        .grid th { background: #1A378C; color: #fff; text-align: left; font-size: 7.8px; text-transform: uppercase; letter-spacing: .3px; padding: 7px 8px; }
        .grid td { padding: 7px 8px; border-bottom: 1px solid #E4E8F1; }
        .grid tr.alt td { background: #F8FAFD; }
        .chip { padding: 2px 7px; font-size: 7.3px; font-weight: bold; }
        .legend td { padding: 3px 0; font-size: 9px; }
        .dot { display: inline-block; width: 8px; height: 8px; }

        .rec { margin-bottom: 7px; border: 1px solid #E4E8F1; border-left: 4px solid #F0592A; padding: 8px 11px; page-break-inside: avoid; }
        .rec.watch { border-left-color: #F4B740; }
        .note { background: #F4F6FB; border: 1px solid #E4E8F1; padding: 9px 12px; }
        .sign td { width: 50%; text-align: center; font-size: 9px; padding: 0 18px; }
        .sign .line { margin-top: 50px; border-top: 1px solid #162034; padding-top: 4px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="hdr">
        <table><tr>
            <td style="width:78px"><img src="{{ $logo }}" width="70" height="36" alt="RSUD dr. Loekmono Hadi"></td>
            <td class="brand">RSUD dr. Loekmono Hadi Kudus<small>Sistem Analisis Sentimen SentiCare</small></td>
            <td class="right muted" style="font-size:8px">Laporan Analisis Sentimen<br>{{ $report['period']['label'] }}</td>
        </tr></table>
    </div>
    <div class="ftr">
        <span style="float:right">Halaman <span class="pn"></span>@if ($totalPages ?? null) dari {{ $totalPages }}@endif</span>
        Dokumen ini dibuat otomatis oleh sistem SentiCare pada {{ $generatedAt->translatedFormat('d F Y, H.i') }}.
    </div>

    <h1 class="doc-title">Laporan Analisis Sentimen<br>Ulasan Google Maps</h1>
    <p class="doc-sub">Evaluasi layanan RSUD dr. Loekmono Hadi Kudus</p>

    <table class="meta">
        <tr><td class="k">Periode</td><td class="v">{{ $report['period']['label'] }}</td><td class="k">Disusun oleh</td><td class="v">{{ $safe($author) }}</td></tr>
        <tr><td class="k">Tanggal dibuat</td><td class="v">{{ $generatedAt->translatedFormat('d F Y') }}</td><td class="k">Cakupan data</td><td class="v">{{ $int($t['reviews']) }} ulasan, {{ $int($labeled) }} berlabel</td></tr>
    </table>

    {{-- 1 --}}
    <table class="sec"><tr><td class="n">{{ ++$section }}</td><td class="t">Ringkasan Eksekutif</td></tr></table>
    <div class="hl">
        @foreach ($report['highlights'] as $line)<p>{{ $line }}</p>@endforeach
    </div>
    <table class="kpi" style="margin-top:12px"><tr>
        @foreach ([
            [$int($t['reviews']), 'Total ulasan', '#1F4FD8', '#162034'],
            [$int($labeled), 'Ulasan berlabel', '#16A68D', '#162034'],
            [($t['avg_rating'] !== null ? number_format($t['avg_rating'], 2, ',', '.') : '-').' / 5', 'Rata-rata rating', '#F4B740', '#162034'],
            [count($overNames), 'Aspek melewati batas', '#F0592A', count($overNames) ? '#C9431A' : '#162034'],
        ] as [$v, $l, $accent, $ink])
            <td style="padding: 0 {{ $loop->last ? 0 : 8 }}px 0 0"><div class="card" style="border-top: 3px solid {{ $accent }}"><div class="v" style="color: {{ $ink }}">{{ $v }}</div><div class="l">{{ $l }}</div></div></td>
        @endforeach
    </tr></table>

    @if ($labeled > 0)
        {{-- 2 --}}
        <table class="sec"><tr><td class="n">{{ ++$section }}</td><td class="t">Komposisi Sentimen</td></tr></table>
        <table><tr>
            <td style="width:34%; text-align:center"><img src="{{ $donut }}" width="150" height="150" alt="Diagram sentimen"></td>
            <td style="padding-left:14px; vertical-align:middle">
                <table class="grid">
                    <tr><th>Sentimen</th><th class="right">Jumlah</th><th class="right">Persentase</th></tr>
                    @foreach ($sentiment as $key => $n)
                        <tr class="{{ $loop->even ? 'alt' : '' }}">
                            <td><span class="dot" style="background: {{ $color[$key] }}"></span>&nbsp; {{ $names[$key] }}</td>
                            <td class="right"><b>{{ $int($n) }}</b></td>
                            <td class="right">{{ $fmt($share($n)) }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr></table>

        @if ($rows)
            {{-- 3 --}}
            <div style="page-break-inside: avoid">
            <table class="sec"><tr><td class="n">{{ ++$section }}</td><td class="t">Tren Sentimen {{ $report['trend']['granularity'] === 'year' ? 'per Tahun' : 'per Bulan' }}</td></tr></table>
            <table style="table-layout: fixed;">
                <tr>
                    @foreach ($rows as $r)
                        @php
                            $total = $r['positive'] + $r['neutral'] + $r['negative'];
                            $h = fn ($n) => $total ? max($n ? 1 : 0, round($n / $maxTrend * $chartHeight)) : 0;
                        @endphp
                        <td style="padding: 0 3px; vertical-align: bottom; height: {{ $chartHeight + 12 }}px; text-align:center; border-bottom: 1px solid #C9D3E6">
                            <div style="font-size:6.8px;color:#6B748A">{{ $int($total) }}</div>
                            @foreach (['negative', 'neutral', 'positive'] as $k)
                                @if ($r[$k] > 0)<div style="background: {{ $color[$k] }}; height: {{ $h($r[$k]) }}px; width: 100%"></div>@endif
                            @endforeach
                        </td>
                    @endforeach
                </tr>
                <tr>@foreach ($rows as $r)<td class="center muted" style="padding-top:3px; font-size: {{ count($rows) > 12 ? 6 : 7.3 }}px">{{ $r['label'] }}</td>@endforeach</tr>
            </table>
            <table class="legend" style="width:auto; margin-top:6px"><tr>
                @foreach ($names as $key => $name)<td style="padding-right:14px"><span class="dot" style="background: {{ $color[$key] }}"></span>&nbsp; {{ $name }}</td>@endforeach
            </tr></table>
            </div>
        @endif
    @endif

    @if ($report['aspects']->sum('mentions') > 0)
        {{-- 4 --}}
        <div style="page-break-inside: avoid">
        <table class="sec"><tr><td class="n">{{ ++$section }}</td><td class="t">Analisis per Aspek Layanan</td></tr></table>
        <table class="grid">
            <tr><th>Aspek</th><th class="right">Disebut</th><th style="width:27%">Komposisi sentimen</th><th class="right">% Negatif</th><th class="center">Status</th></tr>
            @foreach ($report['aspects'] as $s)
                @php
                    $isOver = in_array($s->aspect->name, $overNames, true);
                    $isWatch = in_array($s->aspect->name, $watchNames, true);
                    [$statusText, $statusBg, $statusFg] = match (true) {
                        $isOver => ['Melewati batas', '#FDEAE3', '#C9431A'],
                        $isWatch => ['Perlu dipantau', '#FDF4E1', '#B9831A'],
                        $s->labeled < ReportService::MIN_SAMPLE => ['Sampel kecil', '#EEF0F5', '#6B748A'],
                        default => ['Aman', '#E3F6EE', '#17895F'],
                    };
                @endphp
                <tr class="{{ $loop->even ? 'alt' : '' }}">
                    <td><b>{{ $s->aspect->name }}</b></td>
                    <td class="right">{{ $int($s->mentions) }}</td>
                    <td>
                        @if ($s->labeled > 0)
                            <table><tr>
                                @foreach (['positive', 'neutral', 'negative'] as $k)
                                    @if ($s->{$k} > 0)<td style="padding:0; border:0; width: {{ $s->{$k} / $s->labeled * 100 }}%"><div style="background: {{ $color[$k] }}; height: 9px"></div></td>@endif
                                @endforeach
                            </tr></table>
                        @else<span class="muted">-</span>@endif
                    </td>
                    <td class="right"><b style="{{ $isOver ? 'color:#C9431A' : '' }}">{{ $s->pct_negative !== null ? $fmt($s->pct_negative) : '-' }}</b></td>
                    <td class="center"><span class="chip" style="background: {{ $statusBg }}; color: {{ $statusFg }}">{{ $statusText }}</span></td>
                </tr>
            @endforeach
        </table>
        <p class="muted" style="margin: 5px 0 0; font-size: 7.8px">Persentase negatif dihitung dari ulasan berlabel yang menyebut aspek tersebut. Satu ulasan dapat menyebut lebih dari satu aspek.</p>
        </div>
    @endif

    {{-- 5 --}}
    <table class="sec"><tr><td class="n">{{ ++$section }}</td><td class="t">Rekomendasi Perbaikan Layanan</td></tr></table>
    @forelse ($report['recommendations'] as $i => $rec)
        <div class="rec">
            <b style="font-size: 10px">{{ $i + 1 }}. {{ $rec['aspect'] }}</b>
            <span class="chip" style="background:#FDEAE3; color:#C9431A">{{ $fmt($rec['pct']) }} negatif &nbsp;·&nbsp; batas {{ $rec['threshold'] }}%</span><br>
            <span style="display:block; margin-top:3px">{{ $safe($rec['text']) }}</span>
            <span class="muted" style="font-size:7.8px">{{ $int($rec['negative']) }} ulasan negatif dari {{ $int($rec['mentions']) }} yang menyebut aspek ini.</span>
        </div>
    @empty
        <p class="muted" style="margin:0 0 6px">Tidak ada aspek yang proporsi ulasan negatifnya melewati batas pada periode ini.</p>
    @endforelse
    @foreach ($report['watch'] as $w)
        <div class="rec watch">
            <b style="color:#B9831A">Perlu dipantau: {{ $w['aspect'] }}</b>
            <span class="muted">— {{ $fmt($w['pct']) }} ulasan negatif, mendekati batas {{ $w['threshold'] }}% ({{ $int($w['negative']) }} dari {{ $int($w['mentions']) }} ulasan)</span>
        </div>
    @endforeach

    @if ($notes)
        <table class="sec"><tr><td class="n">{{ ++$section }}</td><td class="t">Catatan</td></tr></table>
        <div class="note">{!! nl2br(e($safe($notes))) !!}</div>
    @endif

    @if ($report['top_negative']->isNotEmpty())
        <table class="sec"><tr><td class="n">{{ ++$section }}</td><td class="t">Contoh Ulasan Negatif Terbaru</td></tr></table>
        <table class="grid">
            <tr><th style="width:19%">Pengulas</th><th style="width:8%">Rating</th><th style="width:13%">Tanggal*</th><th>Ulasan</th></tr>
            @foreach ($report['top_negative'] as $r)
                <tr class="{{ $loop->even ? 'alt' : '' }}" style="page-break-inside: avoid">
                    <td>{{ \Illuminate\Support\Str::limit($safe($r->reviewer_name), 26) }}</td>
                    <td><span style="color:#F4B740">{{ str_repeat('★', $r->rating) }}</span><span style="color:#D5DAE5">{{ str_repeat('★', 5 - $r->rating) }}</span></td>
                    <td>{{ $r->review_date ? \Illuminate\Support\Carbon::parse($r->review_date)->translatedFormat('d M Y') : '-' }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($safe($r->review_text), 300) }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <table class="sec"><tr><td class="n">{{ ++$section }}</td><td class="t">Dasar Analisis dan Keterbatasan</td></tr></table>
    <ul class="muted" style="margin: 0; padding-left: 14px; font-size: 8.4px">
        <li>Label sentimen: {{ collect($report['sources'])->filter()->map(fn ($n, $k) => Label::SOURCES[$k].' ('.$int($n).')')->implode(', ') ?: '-' }}.</li>
        @if ($report['model'])
            <li>Model klasifikasi aktif: #{{ $report['model']->id }} {{ $report['model']->scenario() }} (accuracy {{ $fmt($report['model']->accuracy * 100) }}, F1-score makro {{ $fmt($report['model']->macro_f1 * 100) }}).</li>
        @endif
        <li>Aspek ditentukan dari daftar kata kunci; rekomendasi muncul bila persentase negatif mencapai batas aspek dan terdapat minimal {{ ReportService::MIN_SAMPLE }} ulasan berlabel.</li>
        <li>* Tanggal ulasan adalah perkiraan dari teks relatif Google Maps (mis. "3 bulan lalu") terhadap tanggal pengambilan data, sehingga ulasan lama cenderung terkumpul pada bulan yang sama.</li>
    </ul>

    <table class="sign" style="margin-top: 26px; page-break-inside: avoid">
        <tr>
            <td>&nbsp;<br>Disusun oleh,<div class="line">{{ $safe($author) }}</div><span class="muted" style="font-size:8px">Admin Sistem</span></td>
            <td>Kudus, {{ $generatedAt->translatedFormat('d F Y') }}<br>Mengetahui,<div class="line">&nbsp;</div><span class="muted" style="font-size:8px">Manajemen RSUD dr. Loekmono Hadi Kudus</span></td>
        </tr>
    </table>

</body>
</html>
