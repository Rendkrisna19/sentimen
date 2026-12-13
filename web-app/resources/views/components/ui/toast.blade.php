{{-- Notifikasi singkat dari session('toast') = ['type' => success|info|error, 'message' => '...'] --}}
@php $toast = session('toast'); @endphp

@if ($toast)
    @php
        $tone = [
            'success' => ['bg-positive', 'trend-up'],
            'info' => ['bg-brand-600', 'info'],
            'error' => ['bg-negative', 'alert'],
        ][$toast['type'] ?? 'success'] ?? ['bg-positive', 'trend-up'];
    @endphp
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show" x-cloak
         x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-3 opacity-0"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-end="translate-y-3 opacity-0"
         class="fixed bottom-6 right-6 z-[60] flex max-w-sm items-start gap-3 rounded-xl bg-navy-900 px-4 py-3.5 text-sm text-white shadow-card-hover ring-1 ring-white/10"
         role="status">
        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $tone[0] }}">
            <x-icon :name="$tone[1]" class="h-3.5 w-3.5" stroke="2.4" />
        </span>
        <p class="flex-1 leading-relaxed">{{ $toast['message'] }}</p>
        <button type="button" @click="show = false" class="text-white/60 hover:text-white" aria-label="Tutup">
            <x-icon name="x" class="h-4 w-4" />
        </button>
    </div>
@endif
