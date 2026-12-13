<form method="POST" action="{{ $action }}" class="card space-y-6 p-6 sm:p-8">
    @csrf
    @if (($method ?? 'POST') !== 'POST') @method($method) @endif

    <div class="grid gap-6 sm:grid-cols-2">
        <x-ui.field label="Nama pengulas" for="reviewer_name" name="reviewer_name">
            <x-ui.input id="reviewer_name" name="reviewer_name" :value="old('reviewer_name', $review->reviewer_name)" required :invalid="$errors->has('reviewer_name')" />
        </x-ui.field>

        <x-ui.field label="Rating" for="rating" name="rating">
            <x-ui.select id="rating" name="rating" :selected="old('rating', $review->rating)" :invalid="$errors->has('rating')"
                :options="collect(range(5, 1))->mapWithKeys(fn ($s) => [$s => str_repeat('★', $s).' ('.$s.')'])->all()" />
        </x-ui.field>
    </div>

    <x-ui.field label="Tanggal ulasan" for="review_date" name="review_date" hint="Boleh dikosongkan bila tanggal tidak diketahui." class="sm:max-w-xs">
        <x-ui.input id="review_date" name="review_date" type="date" :max="now()->toDateString()"
            :value="old('review_date', $review->review_date?->toDateString())" :invalid="$errors->has('review_date')" />
    </x-ui.field>

    <x-ui.field label="Teks ulasan" for="review_text" name="review_text">
        <x-ui.textarea id="review_text" name="review_text" rows="7" required :invalid="$errors->has('review_text')">{{ old('review_text', $review->review_text) }}</x-ui.textarea>
    </x-ui.field>

    <div class="flex justify-end gap-2 border-t border-line pt-6">
        <x-ui.button variant="secondary" :href="route('reviews.index')">Batal</x-ui.button>
        <x-ui.button type="submit" icon="file">{{ $submit ?? 'Simpan' }}</x-ui.button>
    </div>
</form>
