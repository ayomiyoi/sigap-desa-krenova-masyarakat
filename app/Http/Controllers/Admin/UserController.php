<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);
        $users = User::with(['roles', 'wilayah'])->latest()->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.create', [
            'roles' => Role::all(),
            'wilayahRt' => Wilayah::rt()->orderBy('nama')->get(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'no_hp' => $data['no_hp'] ?? null,
            'rt_id' => $data['rt_id'] ?? null,
            'is_active' => true,
        ]);

        $user->assignRole($data['role']);

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna dibuat.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.edit', [
            'user' => $user,
            'roles' => Role::all(),
            'wilayahRt' => Wilayah::rt()->orderBy('nama')->get(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);
        $data = $request->validated();

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'no_hp' => $data['no_hp'] ?? null,
            'rt_id' => $data['rt_id'] ?? null,
        ];

        if (array_key_exists('is_active', $data)) {
            $payload['is_active'] = (bool) $data['is_active'];
        }

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $allowsTtd = in_array($data['role'], ['kepala_desa', 'admin'], true);

        if ($request->boolean('hapus_ttd') && filled($user->ttd_path)) {
            if (Storage::disk('public')->exists($user->ttd_path)) {
                Storage::disk('public')->delete($user->ttd_path);
            }
            $payload['ttd_path'] = null;
            $payload['ttd_updated_at'] = null;
        } elseif ($allowsTtd && $request->hasFile('ttd')) {
            $file = $request->file('ttd');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
            $filename = sprintf('ttd-%d-%d-%s.%s', $user->id, time(), Str::lower(Str::random(4)), $ext);
            $newPath = Storage::disk('public')->putFileAs('ttd', $file, $filename);

            if (filled($user->ttd_path) && $user->ttd_path !== $newPath && Storage::disk('public')->exists($user->ttd_path)) {
                Storage::disk('public')->delete($user->ttd_path);
            }

            $payload['ttd_path'] = $newPath;
            $payload['ttd_updated_at'] = now();
        }

        $user->update($payload);
        $user->syncRoles([$data['role']]);

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => false]);

        return back()->with('info', 'Akun pengguna dinonaktifkan.');
    }
}
