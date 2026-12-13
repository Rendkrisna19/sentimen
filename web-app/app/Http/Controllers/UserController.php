<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public const ROLES = [
        RoleSeeder::ADMIN => 'Admin',
        RoleSeeder::MANAGEMENT => 'Manajemen RS',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(array_keys(self::ROLES))],
        ]);

        $users = User::query()->with('roles:id,name')
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->when($filters['role'] ?? null, fn (Builder $q, $role) => $q->role($role))
            ->orderBy('name')->paginate(15)->withQueryString();

        $data = ['users' => $users, 'filters' => $filters, 'roles' => self::ROLES];

        if ($request->header('X-Partial') === 'results') {
            return view('users.partials.results', $data);
        }

        return view('users.index', $data + ['counts' => [
            'total' => User::count(),
            RoleSeeder::ADMIN => User::role(RoleSeeder::ADMIN)->count(),
            RoleSeeder::MANAGEMENT => User::role(RoleSeeder::MANAGEMENT)->count(),
        ]]);
    }

    public function create(): View
    {
        return view('users.create', ['user' => new User, 'role' => RoleSeeder::MANAGEMENT, 'roles' => self::ROLES]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
        $user->email_verified_at = now();   // akun dibuat admin, tidak ada alur verifikasi email
        $user->save();
        $user->syncRoles($data['role']);

        return redirect()->route('users.index')->with('toast', ['type' => 'success', 'message' => 'Pengguna '.$user->name.' ditambahkan.']);
    }

    public function edit(User $user): View
    {
        return view('users.edit', ['user' => $user, 'role' => $user->getRoleNames()->first(), 'roles' => self::ROLES]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $isSelf = $user->is($request->user());
        $changesRole = ! $user->hasRole($data['role']);

        // Mengubah role sendiri atau menurunkan Admin terakhir akan mengunci semua orang dari menu pengelolaan.
        if ($changesRole && $isSelf) {
            return back()->withInput()->withErrors(['role' => 'Anda tidak dapat mengubah role akun Anda sendiri. Minta Admin lain melakukannya.']);
        }
        if ($changesRole && $user->hasRole(RoleSeeder::ADMIN) && $this->adminCount() <= 1) {
            return back()->withInput()->withErrors(['role' => 'Minimal harus ada satu Admin. Jadikan pengguna lain Admin terlebih dahulu.']);
        }

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();
        $user->syncRoles($data['role']);

        return redirect()->route('users.index')->with('toast', ['type' => 'success', 'message' => 'Data pengguna diperbarui.']);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('toast', ['type' => 'error', 'message' => 'Anda tidak dapat menghapus akun yang sedang dipakai.']);
        }
        if ($user->hasRole(RoleSeeder::ADMIN) && $this->adminCount() <= 1) {
            return back()->with('toast', ['type' => 'error', 'message' => 'Minimal harus ada satu Admin.']);
        }

        $user->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'Pengguna dihapus.']);
    }

    private function adminCount(): int
    {
        return User::role(RoleSeeder::ADMIN)->count();
    }
}
