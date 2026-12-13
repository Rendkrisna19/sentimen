<x-app-layout>
    <x-slot name="title">Ubah Pengguna</x-slot>
    <div class="mx-auto max-w-3xl space-y-6">
        <x-ui.page-header :title="'Ubah Pengguna: '.$user->name" description="Perubahan role berlaku pada saat pengguna membuka halaman berikutnya." />
        @include('users.partials.form', ['user' => $user, 'role' => $role, 'action' => route('users.update', $user), 'method' => 'PUT', 'submit' => 'Simpan Perubahan'])
    </div>
</x-app-layout>
