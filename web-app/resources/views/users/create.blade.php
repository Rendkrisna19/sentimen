<x-app-layout>
    <x-slot name="title">Tambah Pengguna</x-slot>
    <div class="mx-auto max-w-3xl space-y-6">
        <x-ui.page-header title="Tambah Pengguna" description="Akun dibuat oleh Admin dan langsung aktif; berikan email dan password kepada pemiliknya." />
        @include('users.partials.form', ['user' => $user, 'role' => $role, 'action' => route('users.store'), 'submit' => 'Simpan Pengguna'])
    </div>
</x-app-layout>
