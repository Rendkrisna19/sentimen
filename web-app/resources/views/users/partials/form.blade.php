<form method="POST" action="{{ $action }}" class="card space-y-6 p-6 sm:p-8"
      x-data="{
          role: '{{ old('role', $role) }}', show: false, password: '', confirmation: '',
          generate() {
              const letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ', digits = '23456789', all = letters + digits;
              const pick = (set, n) => Array.from(crypto.getRandomValues(new Uint32Array(n)), (v) => set[v % set.length]);
              const chars = [...pick(letters, 8), ...pick(digits, 3), ...pick(all, 1)].sort(() => crypto.getRandomValues(new Uint8Array(1))[0] - 128);
              this.password = this.confirmation = chars.join('');
              this.show = true;
          },
      }">
    @csrf
    @if (($method ?? 'POST') !== 'POST') @method($method) @endif

    <div class="grid gap-6 sm:grid-cols-2">
        <x-ui.field label="Nama lengkap" for="name" name="name">
            <x-ui.input id="name" name="name" :value="old('name', $user->name)" required autocomplete="off" :invalid="$errors->has('name')" />
        </x-ui.field>
        <x-ui.field label="Email" for="email" name="email">
            <x-ui.input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="off" :invalid="$errors->has('email')" />
        </x-ui.field>
    </div>

    <div>
        <p class="field-label">Role</p>
        <div class="grid gap-3 sm:grid-cols-2" role="radiogroup">
            @foreach ([['admin', 'Admin', 'Mengelola data ulasan, preprocessing, pelabelan, pelatihan model, kamus, dan pengguna. Dapat melihat semua hasil.'], ['manajemen', 'Manajemen RS', 'Hanya melihat dashboard, analisis aspek, visualisasi, prediksi, dan laporan.']] as [$value, $name, $desc])
                <label class="cursor-pointer rounded-xl p-4 ring-1 transition" :class="role === '{{ $value }}' ? 'bg-brand-50 ring-2 ring-brand-500 dark:bg-brand-600/10' : 'bg-surface ring-line hover:bg-surface-2'">
                    <input type="radio" name="role" value="{{ $value }}" x-model="role" class="sr-only">
                    <span class="block text-[15px] font-semibold text-ink">{{ $name }}</span>
                    <span class="mt-0.5 block text-[12.5px] leading-relaxed text-muted">{{ $desc }}</span>
                </label>
            @endforeach
        </div>
        @error('role')<p class="mt-1.5 text-[13px] text-negative-strong dark:text-negative">{{ $message }}</p>@enderror
    </div>

    <div class="rounded-2xl bg-surface-2 p-5 ring-1 ring-line">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm font-semibold text-ink">{{ $user->exists ? 'Ganti password (opsional)' : 'Password' }}</p>
            <button type="button" class="text-sm font-semibold text-brand-600 hover:underline dark:text-brand-300" @click="generate()">Buat password acak</button>
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Password" for="password" name="password" hint="Minimal 8 karakter, memuat huruf dan angka.">
                <x-ui.input id="password" name="password" type="password" ::type="show ? 'text' : 'password'" x-model="password" autocomplete="new-password" :invalid="$errors->has('password')" :required="! $user->exists" />
            </x-ui.field>
            <x-ui.field label="Ulangi password" for="password_confirmation">
                <x-ui.input id="password_confirmation" name="password_confirmation" type="password" ::type="show ? 'text' : 'password'" x-model="confirmation" autocomplete="new-password" :required="! $user->exists" />
            </x-ui.field>
        </div>
        <label class="mt-3 inline-flex cursor-pointer items-center gap-2 text-[13px] text-muted"><input type="checkbox" x-model="show" class="rounded border-line text-brand-600 focus:ring-brand-500"> Tampilkan password</label>
        @if ($user->exists)<p class="mt-2 text-[12.5px] text-muted">Biarkan kosong bila password tidak diganti.</p>@endif
    </div>

    <div class="flex justify-end gap-2 border-t border-line pt-6">
        <x-ui.button variant="secondary" :href="route('users.index')">Batal</x-ui.button>
        <x-ui.button type="submit" icon="file">{{ $submit ?? 'Simpan' }}</x-ui.button>
    </div>
</form>
