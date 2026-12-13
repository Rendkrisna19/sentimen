@php $r = session('import_result'); @endphp

@if ($r)
    <div x-data="{ show: true }" x-show="show" class="card border-l-4 border-l-positive p-5">
        <div class="flex items-start justify-between gap-4">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-positive-soft text-positive-strong dark:bg-positive/15 dark:text-positive">
                    <x-icon name="file" class="h-5 w-5" />
                </span>
                <div>
                    <h3 class="text-[15px] font-semibold text-ink">Hasil impor: {{ $r['file'] }}</h3>
                    <p class="mt-0.5 text-sm text-muted">Selesai dalam {{ number_format($r['seconds'], 2, ',', '.') }} detik.</p>
                </div>
            </div>
            <button type="button" @click="show = false" class="rounded-lg p-1.5 text-muted hover:bg-surface-2" aria-label="Tutup"><x-icon name="x" class="h-4 w-4" /></button>
        </div>

        <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([
                ['Baris terbaca', $r['read'], 'text-ink'],
                ['Berhasil diimpor', $r['inserted'], 'text-positive-strong dark:text-positive'],
                ['Duplikat dilewati', $r['duplicates'], 'text-neutral-strong dark:text-neutral'],
                ['Tidak valid', $r['invalid'], 'text-negative-strong dark:text-negative'],
            ] as [$label, $value, $tone])
                <div class="rounded-xl bg-surface-2 px-4 py-3">
                    <dt class="text-xs font-medium text-muted">{{ $label }}</dt>
                    <dd class="mt-0.5 text-xl font-bold {{ $tone }}">{{ number_format($value, 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
@endif
