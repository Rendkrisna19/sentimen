<x-app-layout>
    <x-slot name="title">Tambah Ulasan</x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-ui.page-header title="Tambah Ulasan" description="Masukkan satu ulasan secara manual." />
        @include('reviews.partials.form', ['review' => $review, 'action' => route('reviews.store'), 'submit' => 'Simpan Ulasan'])
    </div>
</x-app-layout>
