<x-app-layout>
    <x-slot name="title">Ubah Aspek</x-slot>
    <div class="mx-auto max-w-3xl space-y-6">
        <x-ui.page-header :title="'Ubah Aspek: '.$aspect->name" description="Setelah kata kunci diubah, jalankan analisis ulang agar hasilnya diperbarui." />
        @include('aspects.partials.form', ['aspect' => $aspect, 'action' => route('aspects.update', $aspect), 'method' => 'PUT', 'submit' => 'Simpan Perubahan'])
    </div>
</x-app-layout>
