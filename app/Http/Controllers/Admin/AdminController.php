<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    use LogsActivity;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $admin = Auth::guard('admin')->user();

            if ($admin->isSuperAdmin()) {
                return $next($request);
            }

            if (!$admin->hasPermission('access-admins')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Anda tidak memiliki izin untuk mengelola akun admin.'
                ], 403);
            }

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $currentAdminId = Auth::guard('admin')->id();

        $query = Admin::with('creator', 'roles');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%")
                    ->orWhere('username', 'ilike', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($role = $request->input('role')) {
            $query->where('role', $role);
        }

        $query->orderByRaw("role = 'super_admin' DESC")
            ->orderBy('name');

        $perPage = min(max((int) $request->get('per_page', 10), 1), 100);
        $admins = $query->paginate($perPage)->withQueryString();

        $admins->getCollection()->transform(fn($admin) => [
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'username' => $admin->username,
            'role' => $admin->role,
            'is_active' => $admin->is_active,
            'created_at' => $admin->created_at,
            'creator' => $admin->creator ? ['name' => $admin->creator->name] : null,
            'roles' => $admin->roles->map(fn($r) => ['id' => $r->id, 'name' => $r->name, 'slug' => $r->slug]),
            'can_edit' => $admin->id !== $currentAdminId,
            'can_delete' => $admin->id !== $currentAdminId,
            'can_toggle' => $admin->id !== $currentAdminId,
        ]);

        $stats = [
            'total' => Admin::count(),
            'active' => Admin::where('is_active', true)->count(),
            'inactive' => Admin::where('is_active', false)->count(),
            'super_admin' => Admin::where('role', 'super_admin')->count(),
        ];

        return response()->json([
            'admins' => $admins,
            'stats' => $stats,
            'filters' => $request->only(['search', 'status', 'role']),
        ]);
    }

    public function create()
    {
        return response()->json(['message' => 'Ready to create admin']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email',
            'username' => 'required|string|max:50|unique:admins,username|alpha_dash',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],
            'role' => 'required|in:admin,super_admin',
            'is_active' => 'boolean',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['password_changed_at'] = now();
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['created_by'] = Auth::guard('admin')->id();

        $admin = Admin::create($validated);

        $this->logCreate($admin, 'Admin', $admin->name);

        return response()->json([
            'success' => true,
            'message' => 'Admin berhasil ditambahkan.',
            'admin' => $admin
        ], 201);
    }

    public function edit(Admin $admin)
    {
        if ($admin->id === Auth::guard('admin')->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengedit akun sendiri dari halaman ini. Gunakan halaman profil.'
            ], 422);
        }

        $admin->load('roles');
        $availableRoles = \App\Models\Role::select('id', 'name', 'slug')->orderBy('name')->get();

        return response()->json([
            'editAdmin' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'username' => $admin->username,
                'role' => $admin->role,
                'is_active' => $admin->is_active,
                'role_ids' => $admin->roles->pluck('id')->toArray(),
            ],
            'availableRoles' => $availableRoles,
        ]);
    }

    public function update(Request $request, Admin $admin)
    {
        if ($admin->id === Auth::guard('admin')->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengedit akun sendiri dari halaman ini. Gunakan halaman profil.'
            ], 422);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email,' . $admin->id,
            'username' => 'required|string|max:50|unique:admins,username,' . $admin->id . '|alpha_dash',
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],
            'role' => 'required|in:admin,super_admin',
            'is_active' => 'boolean',
            'role_ids' => 'array',
            'role_ids.*' => 'exists:roles,id',
        ]);

        $oldValues = $admin->only(['name', 'email', 'role', 'is_active']);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
            $validated['password_changed_at'] = now();
        } else {
            unset($validated['password']);
        }

        $validated['is_active'] = $request->boolean('is_active');

        $roleIds = $validated['role_ids'] ?? [];
        unset($validated['role_ids']);

        $admin->update($validated);
        $admin->roles()->sync($roleIds);

        $newValues = $admin->only(['name', 'email', 'role', 'is_active']);
        $this->logUpdate($admin, 'Admin', $oldValues, $newValues, $admin->name);

        return response()->json([
            'success' => true,
            'message' => 'Admin berhasil diperbarui.',
            'admin' => $admin->fresh()->load('roles')
        ]);
    }

    public function destroy(Admin $admin)
    {
        if ($admin->id === Auth::guard('admin')->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat menghapus akun sendiri.'
            ], 422);
        }

        $name = $admin->name;
        $this->logDelete($admin, 'Admin', $name);

        $admin->delete();

        return response()->json([
            'success' => true,
            'message' => 'Admin berhasil dihapus.'
        ]);
    }

    public function toggleStatus(Admin $admin)
    {
        if ($admin->id === Auth::guard('admin')->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengubah status akun sendiri.'
            ], 422);
        }

        $admin->update(['is_active' => !$admin->is_active]);

        $this->logToggle($admin, 'Admin', 'is_active', $admin->is_active, $admin->name);

        return response()->json([
            'success' => true,
            'message' => 'Status admin berhasil diperbarui.',
            'is_active' => $admin->is_active
        ]);
    }

    public function profile()
    {
        $admin = Auth::guard('admin')->user();

        return response()->json([
            'admin' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'username' => $admin->username,
                'role' => $admin->role,
            ]
        ]);
    }

    public function updateProfile(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email,' . $admin->id,
            'username' => 'required|string|max:50|unique:admins,username,' . $admin->id . '|alpha_dash',
        ]);

        $oldValues = $admin->only(['name', 'email']);
        $admin->update($validated);
        $newValues = $admin->only(['name', 'email']);

        $this->logUpdate($admin, 'Profil Admin', $oldValues, $newValues, $admin->name);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.'
        ]);
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],
        ]);

        $admin = Auth::guard('admin')->user();

        if (!Hash::check($request->current_password, $admin->password)) {
            return response()->json([
                'success' => false,
                'errors' => ['current_password' => ['Password saat ini salah.']]
            ], 422);
        }

        $admin->update([
            'password' => Hash::make($request->password),
            'password_changed_at' => now(),
        ]);

        $this->logActivity('update', "Mengubah password profil", $admin);

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diperbarui.'
        ]);
    }

    public function checkEmail(Request $request)
    {
        $email = $request->input('email');
        $excludeId = $request->input('exclude_id');

        $query = Admin::where('email', $email);
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return response()->json([
            'available' => !$query->exists()
        ]);
    }

    public function checkUsername(Request $request)
    {
        $username = $request->input('username');
        $excludeId = $request->input('exclude_id');

        $query = Admin::where('username', $username);
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return response()->json([
            'available' => !$query->exists()
        ]);
    }

    public function generateUsername(Request $request)
    {
        $name = $request->input('name', '');
        $baseUsername = Str::slug($name, '_');

        if (empty($baseUsername)) {
            return response()->json(['username' => '']);
        }

        $username = $baseUsername;
        $counter = 1;

        while (Admin::where('username', $username)->exists()) {
            $username = $baseUsername . '_' . $counter;
            $counter++;
        }

        return response()->json(['username' => $username]);
    }
}
