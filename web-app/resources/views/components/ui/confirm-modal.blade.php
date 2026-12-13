{{--
    Satu modal konfirmasi untuk seluruh halaman. Buka dari tombol mana pun dengan:
    $dispatch('confirm', { action: url, method: 'DELETE', title: '...', message: '...', confirm: 'Hapus' })
--}}
<div x-data="{ open: false, action: '', method: 'DELETE', title: '', message: '', confirm: 'Hapus' }"
     @confirm.window="Object.assign($data, { confirm: 'Hapus', method: 'DELETE' }, $event.detail); open = true"
     @keydown.escape.window="open = false"
     x-show="open" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div x-show="open" x-transition.opacity class="absolute inset-0 bg-navy-950/60 backdrop-blur-sm" @click="open = false"></div>

    <div x-show="open" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="scale-95 opacity-0"
         class="card relative w-full max-w-md p-6">
        <div class="flex gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-negative-soft text-negative-strong dark:bg-negative/15 dark:text-negative">
                <x-icon name="alert" class="h-5 w-5" />
            </span>
            <div>
                <h3 class="text-base font-semibold text-ink" x-text="title"></h3>
                <p class="mt-1 text-sm leading-relaxed text-muted" x-text="message"></p>
            </div>
        </div>

        <form :action="action" method="POST" class="mt-6 flex justify-end gap-2">
            @csrf
            <input type="hidden" name="_method" :value="method">
            <x-ui.button variant="secondary" @click="open = false">Batal</x-ui.button>
            <x-ui.button type="submit" variant="danger"><span x-text="confirm"></span></x-ui.button>
        </form>
    </div>
</div>
