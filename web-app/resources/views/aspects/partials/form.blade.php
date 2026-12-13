<form method="POST" action="{{ $action }}" class="card space-y-6 p-6 sm:p-8">
    @csrf
    @if (($method ?? 'POST') !== 'POST') @method($method) @endif

    <x-ui.field label="Nama aspek" for="name" name="name">
        <x-ui.input id="name" name="name" :value="old('name', $aspect->name)" required :invalid="$errors->has('name')" placeholder="Contoh: Farmasi dan Obat" />
    </x-ui.field>

    <x-ui.field label="Kata kunci" for="keywords" name="keywords"
                hint="Satu per baris atau dipisah koma. Dicocokkan dari awal kata: “dokter” juga mengenai “dokternya”. Kata 1–2 huruf (mis. “ac”) harus sama persis. Boleh lebih dari satu kata, mis. “waktu tunggu”.">
        <x-ui.textarea id="keywords" name="keywords" rows="7" :invalid="$errors->has('keywords')" placeholder="dokter&#10;spesialis&#10;dpjp">{{ old('keywords', implode("\n", $aspect->keywords ?? [])) }}</x-ui.textarea>
    </x-ui.field>

    <div class="grid gap-6 sm:grid-cols-2">
        <x-ui.field label="Batas persentase negatif (%)" for="threshold" name="threshold" hint="Bila ulasan negatif pada aspek ini melewati batas, laporan akan memuat saran perbaikan.">
            <x-ui.input id="threshold" name="threshold" type="number" min="1" max="100" :value="old('threshold', $aspect->threshold)" required :invalid="$errors->has('threshold')" />
        </x-ui.field>
        <label class="flex cursor-pointer items-start gap-3 self-end rounded-xl bg-surface-2 px-4 py-3 ring-1 ring-line">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $aspect->is_active)) class="mt-0.5 rounded border-line text-brand-600 focus:ring-brand-500">
            <span><span class="block text-sm font-semibold text-ink">Aspek aktif</span><span class="block text-[12.5px] text-muted">Aspek nonaktif tidak ikut dianalisis.</span></span>
        </label>
    </div>

    <x-ui.field label="Saran perbaikan" for="recommendation" name="recommendation" hint="Dimuat pada laporan bila batas persentase terlampaui.">
        <x-ui.textarea id="recommendation" name="recommendation" rows="3" :invalid="$errors->has('recommendation')">{{ old('recommendation', $aspect->recommendation) }}</x-ui.textarea>
    </x-ui.field>

    <div class="flex justify-end gap-2 border-t border-line pt-6">
        <x-ui.button variant="secondary" :href="route('aspects.index')">Batal</x-ui.button>
        <x-ui.button type="submit" icon="file">{{ $submit ?? 'Simpan' }}</x-ui.button>
    </div>
</form>
