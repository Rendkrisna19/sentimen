<x-app-layout>
    <x-slot name="title">Ubah Ulasan</x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-ui.page-header title="Ubah Ulasan" :description="'Perbarui data ulasan dari '.$review->reviewer_name.'.'" />
        @include('reviews.partials.form', ['review' => $review, 'action' => route('reviews.update', $review), 'method' => 'PUT', 'submit' => 'Simpan Perubahan'])
    </div>
</x-app-layout>
