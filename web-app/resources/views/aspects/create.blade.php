<x-app-layout>
    <x-slot name="title">Tambah Aspek</x-slot>
    <div class="mx-auto max-w-3xl space-y-6">
        <x-ui.page-header title="Tambah Aspek" description="Tentukan nama aspek dan kata kunci yang menandainya pada ulasan." />
        @include('aspects.partials.form', ['aspect' => $aspect, 'action' => route('aspects.store'), 'submit' => 'Simpan Aspek'])
    </div>
</x-app-layout>
