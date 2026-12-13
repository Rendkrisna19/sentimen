<div class="card overflow-hidden">
    @if ($users->isEmpty())
        <x-ui.empty-state icon="users" title="Tidak ada pengguna yang cocok">Ubah kata pencarian atau filter role.</x-ui.empty-state>
    @else
        <div class="thin-scroll overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-line bg-surface-2 text-xs font-semibold uppercase tracking-wider text-muted">
                    <tr>
                        <th class="px-5 py-3.5">Pengguna</th>
                        <th class="w-44 px-3 py-3.5">Role</th>
                        <th class="w-40 px-3 py-3.5">Dibuat</th>
                        <th class="w-28 px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($users as $u)
                        @php
                            $role = $u->roles->first()?->name;
                            $self = $u->is(auth()->user());
                        @endphp
                        <tr class="transition hover:bg-surface-2/60">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-500 to-accent-500 text-sm font-semibold text-white">
                                        {{ Str::of($u->name)->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->join('') }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-ink">{{ $u->name }}@if ($self)<span class="badge ml-2 bg-brand-50 text-brand-700 dark:bg-brand-600/15 dark:text-brand-300">Anda</span>@endif</p>
                                        <p class="truncate text-[13px] text-muted">{{ $u->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3.5">
                                @if ($role)
                                    <span @class(['badge whitespace-nowrap', 'bg-brand-50 text-brand-700 dark:bg-brand-600/15 dark:text-brand-300' => $role === 'admin', 'bg-accent-50 text-accent-700 dark:bg-accent-500/15 dark:text-accent-300' => $role !== 'admin'])>{{ $roles[$role] ?? $role }}</span>
                                @else
                                    <span class="badge whitespace-nowrap bg-negative-soft text-negative-strong dark:bg-negative/15 dark:text-negative" title="Tanpa role, pengguna tidak dapat membuka menu apa pun selain dashboard">Tanpa role</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-3.5 text-muted">{{ $u->created_at?->translatedFormat('d M Y') }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('users.edit', $u) }}" class="icon-btn" title="Ubah" aria-label="Ubah pengguna"><x-icon name="pencil" class="h-[18px] w-[18px]" /></a>
                                    @unless ($self)
                                        <button type="button" class="icon-btn icon-btn-danger" title="Hapus" aria-label="Hapus pengguna"
                                                data-delete="{{ route('users.destroy', $u) }}" data-name="{{ $u->name }}"><x-icon name="trash" class="h-[18px] w-[18px]" /></button>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <div class="border-t border-line px-5 py-4"><x-ui.pagination :paginator="$users" /></div>
</div>
