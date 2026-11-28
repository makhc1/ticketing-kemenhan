<?php

namespace App\Http\Controllers;

use App\Models\DamageType;
use App\Models\NotificationPreference;
use App\Models\ServiceType;
use App\Models\Technician;
use App\Models\Unit;
use App\Models\User;
use App\Support\RoleAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MasterDataController extends Controller
{
    public function units(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $sort = $request->query('sort', 'sort_order');
        $dir = $request->query('dir', 'asc') === 'desc' ? 'desc' : 'asc';
        $allowedSort = ['sort_order', 'kode', 'name', 'level', 'is_active'];

        $rows = Unit::query()
            ->with(['parent:id,name', 'satkerAccount:id,name,username,email,unit_id,is_active'])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('kode', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('level', 'like', "%{$search}%")
                    ->orWhereHas('satkerAccount', fn ($u) => $u->where('username', 'like', "%{$search}%"));
            }))
            ->orderBy(in_array($sort, $allowedSort, true) ? $sort : 'sort_order', $dir)
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Unit $u) => [
                'id' => $u->id,
                'kode' => $u->kode,
                'name' => $u->name,
                'short_name' => $u->short_name ?? '',
                'level' => $u->level,
                'parent_id' => $u->parent_id,
                'parent_name' => $u->parent?->name ?? '-',
                'sort_order' => $u->sort_order,
                'is_satker' => $u->is_satker,
                'is_active' => $u->is_active,
                'satker_account_display' => $u->satkerAccount
                    ? '@'.($u->satkerAccount->username ?: $u->satkerAccount->email).($u->satkerAccount->is_active ? '' : ' (Nonaktif)')
                    : 'Belum ada akun',
                'satker_account' => $u->satkerAccount ? [
                    'id' => $u->satkerAccount->id,
                    'name' => $u->satkerAccount->name,
                    'username' => $u->satkerAccount->username ?? '',
                    'email' => $u->satkerAccount->email,
                    'is_active' => $u->satkerAccount->is_active,
                ] : null,
            ]);

        return Inertia::render('Master/ResourceIndex', [
            'resource' => 'unit',
            'title' => 'Master Satker / Unit',
            'subtitle' => 'Kelola satker/unit organisasi serta akun bersama (1 Satker = 1 Akun).',
            'singularLabel' => 'Satker / Unit',
            'canManage' => RoleAccess::permissionsFor($request->user()->role)['manage_master'],
            'supportsSatkerAccount' => true,
            'filters' => ['search' => $search, 'sort' => $sort, 'dir' => $dir],
            'rows' => $rows,
            'columns' => [
                ['key' => 'kode', 'label' => 'Kode', 'sortable' => true, 'mono' => true],
                ['key' => 'name', 'label' => 'Nama Satker / Unit', 'sortable' => true],
                ['key' => 'level', 'label' => 'Level', 'sortable' => true],
                ['key' => 'satker_account_display', 'label' => 'Akun Satker', 'sortable' => false, 'mono' => true],
                ['key' => 'is_active', 'label' => 'Status', 'type' => 'status', 'sortable' => true],
            ],
            'formFields' => [
                ['name' => 'kode', 'label' => 'Kode', 'type' => 'text', 'required' => true],
                ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
                ['name' => 'short_name', 'label' => 'Nama Singkat', 'type' => 'text', 'required' => false],
                ['name' => 'level', 'label' => 'Level', 'type' => 'select', 'required' => true, 'options' => array_map(fn ($l) => ['value' => $l, 'label' => $l], config('service_hardware.unit_levels'))],
                ['name' => 'parent_id', 'label' => 'Induk', 'type' => 'select', 'required' => false, 'options' => Unit::orderBy('sort_order')->orderBy('name')->get()->map(fn (Unit $u) => ['value' => $u->id, 'label' => $u->name])->all()],
                ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'required' => false, 'default' => 0],
                ['name' => 'is_satker', 'label' => 'Satker', 'type' => 'checkbox', 'default' => true],
                ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
            ],
        ]);
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:60', 'unique:units,kode'],
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['nullable', 'string', 'max:120'],
            'level' => ['required', 'string', Rule::in(config('service_hardware.unit_levels'))],
            'parent_id' => ['nullable', 'exists:units,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_satker' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        Unit::create($data);

        return back()->with('success', 'Satker / Unit berhasil ditambahkan.');
    }

    public function updateUnit(Request $request, Unit $unit): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:60', Rule::unique('units', 'kode')->ignore($unit->id)],
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['nullable', 'string', 'max:120'],
            'level' => ['required', 'string', Rule::in(config('service_hardware.unit_levels'))],
            'parent_id' => ['nullable', 'exists:units,id', Rule::notIn([$unit->id])],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_satker' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $unit->update($data);

        return back()->with('success', 'Satker / Unit berhasil diperbarui.');
    }

    public function upsertSatkerAccount(Request $request, Unit $unit): RedirectResponse
    {
        $existing = User::query()
            ->where('role', 'satker')
            ->where('unit_id', $unit->id)
            ->first();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:60',
                'regex:/^[a-zA-Z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($existing?->id),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($existing?->id),
            ],
            'password' => [$existing ? 'nullable' : 'required', 'string', 'min:8'],
            'is_active' => ['boolean'],
        ], [
            'username.required' => 'Username login akun Satker wajib diisi.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'username.unique' => 'Username sudah digunakan akun lain.',
            'password.required' => 'Kata sandi wajib diisi saat membuat akun Satker baru.',
        ]);

        if ($existing) {
            $update = [
                'name' => $data['name'],
                'username' => strtolower(trim($data['username'])),
                'email' => strtolower(trim($data['email'])),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ];
            if (! empty($data['password'])) {
                $update['password'] = Hash::make($data['password']);
            }
            $existing->update($update);

            return back()->with('success', "Akun Satker {$unit->name} (@{$existing->username}) berhasil diperbarui.");
        }

        $account = User::create([
            'name' => $data['name'],
            'username' => strtolower(trim($data['username'])),
            'email' => strtolower(trim($data['email'])),
            'password' => Hash::make($data['password']),
            'position' => 'Akun Bersama Satker',
            'unit_id' => $unit->id,
            'role' => 'satker',
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        foreach (array_keys(config('service_hardware.notification_events', [])) as $eventKey) {
            NotificationPreference::firstOrCreate(
                ['user_id' => $account->id, 'event_key' => $eventKey],
                ['via_inapp' => true, 'via_email' => false, 'via_wa' => false]
            );
        }

        return back()->with('success', "Akun Satker {$unit->name} (@{$account->username}) berhasil dibuat.");
    }

    public function destroyUnit(Unit $unit): RedirectResponse
    {
        if (
            $unit->children()->exists()
            || $unit->users()->exists()
            || $unit->tickets()->exists()
            || $unit->warehouseDisbursements()->exists()
        ) {
            return back()->with('error', 'Satker / Unit masih digunakan oleh data lain. Nonaktifkan statusnya alih-alih menghapus.');
        }

        $unit->delete();

        return back()->with('success', 'Satker / Unit berhasil dihapus.');
    }

    public function users(Request $request): Response
    {
        $actor = $request->user();
        $canManage = RoleAccess::permissionsFor($actor->role)['manage_master'];

        $search = trim((string) $request->query('search', ''));
        $sort = $request->query('sort', 'name');
        $dir = $request->query('dir', 'asc') === 'desc' ? 'desc' : 'asc';
        $allowedSort = ['name', 'username', 'email', 'role', 'is_active'];

        $rows = User::query()
            ->with('unit:id,name')
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('nrp_nip', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('role', 'like', "%{$search}%");
            }))
            ->orderBy(in_array($sort, $allowedSort, true) ? $sort : 'name', $dir)
            ->paginate(10)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username ?? '-',
                'nrp_nip' => $u->nrp_nip ?? '-',
                'email' => $u->email,
                'position' => $u->position ?? '',
                'rank' => $u->rank ?? '',
                'unit_id' => $u->unit_id,
                'unit_name' => $u->unit?->name ?? '-',
                'phone' => $u->phone ?? '',
                'role' => $u->role,
                'role_label' => config('service_hardware.roles.'.$u->role, $u->role),
                'is_active' => $u->is_active,
            ]);

        $roleOptions = collect(config('service_hardware.roles'))
            ->map(fn ($label, $key) => ['value' => $key, 'label' => $label])
            ->values()
            ->all();

        return Inertia::render('Master/ResourceIndex', [
            'resource' => 'pengguna',
            'title' => 'Master Pengguna',
            'subtitle' => 'Kelola akun Admin Bag Infarsip / Lahta, Teknisi TIK, dan Akun Satker (maksimal 1 Akun Satker per unit).',
            'singularLabel' => 'Pengguna',
            'canManage' => $canManage,
            'filters' => ['search' => $search, 'sort' => $sort, 'dir' => $dir],
            'rows' => $rows,
            'columns' => [
                ['key' => 'name', 'label' => 'Nama', 'sortable' => true],
                ['key' => 'username', 'label' => 'Username', 'sortable' => true, 'mono' => true],
                ['key' => 'email', 'label' => 'Email', 'sortable' => true],
                ['key' => 'unit_name', 'label' => 'Satker / Unit', 'sortable' => false],
                ['key' => 'role_label', 'label' => 'Role', 'sortable' => false],
                ['key' => 'is_active', 'label' => 'Status', 'type' => 'status', 'sortable' => true],
            ],
            'formFields' => [
                ['name' => 'name', 'label' => 'Nama Akun / Personel', 'type' => 'text', 'required' => true],
                ['name' => 'username', 'label' => 'Username Login', 'type' => 'text', 'required' => true],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true],
                ['name' => 'nrp_nip', 'label' => 'NRP/NIP (Opsional)', 'type' => 'text', 'required' => false],
                ['name' => 'password', 'label' => 'Kata Sandi', 'type' => 'password', 'requiredOnCreate' => true],
                ['name' => 'role', 'label' => 'Role', 'type' => 'select', 'required' => true, 'default' => 'satker', 'options' => $roleOptions],
                ['name' => 'unit_id', 'label' => 'Satker / Unit (Wajib untuk Akun Satker)', 'type' => 'select', 'required' => false, 'options' => Unit::orderBy('sort_order')->orderBy('name')->get()->map(fn (Unit $u) => ['value' => $u->id, 'label' => $u->name])->all()],
                ['name' => 'position', 'label' => 'Jabatan / Keterangan', 'type' => 'text', 'required' => false],
                ['name' => 'phone', 'label' => 'Telepon / WA', 'type' => 'text', 'required' => false],
                ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
            ],
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $allowedRoles = array_keys(config('service_hardware.roles'));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:60', 'regex:/^[a-zA-Z0-9._-]+$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'nrp_nip' => ['nullable', 'string', 'max:50', 'unique:users,nrp_nip'],
            'password' => ['required', 'string', 'min:8'],
            'position' => ['nullable', 'string', 'max:120'],
            'rank' => ['nullable', 'string', 'max:80'],
            'unit_id' => ['nullable', 'required_if:role,satker', 'exists:units,id'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', 'string', Rule::in($allowedRoles)],
            'is_active' => ['boolean'],
        ], [
            'username.required' => 'Username login wajib diisi.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'username.unique' => 'Username sudah digunakan akun lain.',
            'unit_id.required_if' => 'Satker / Unit wajib dipilih untuk Akun Satker.',
        ]);

        $this->ensureSingleSatkerAccount($data['role'], $data['unit_id'] ?? null);

        $data['username'] = strtolower(trim($data['username']));
        $data['email'] = strtolower(trim($data['email']));
        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);

        foreach (array_keys(config('service_hardware.notification_events', [])) as $eventKey) {
            NotificationPreference::firstOrCreate(
                ['user_id' => $user->id, 'event_key' => $eventKey],
                ['via_inapp' => true, 'via_email' => false, 'via_wa' => false]
            );
        }

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $allowedRoles = array_keys(config('service_hardware.roles'));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:60', 'regex:/^[a-zA-Z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'nrp_nip' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nrp_nip')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'position' => ['nullable', 'string', 'max:120'],
            'rank' => ['nullable', 'string', 'max:80'],
            'unit_id' => ['nullable', 'required_if:role,satker', 'exists:units,id'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', 'string', Rule::in($allowedRoles)],
            'is_active' => ['boolean'],
        ], [
            'username.required' => 'Username login wajib diisi.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'username.unique' => 'Username sudah digunakan akun lain.',
            'unit_id.required_if' => 'Satker / Unit wajib dipilih untuk Akun Satker.',
        ]);

        $this->ensureSingleSatkerAccount($data['role'], $data['unit_id'] ?? null, $user->id);

        $data['username'] = strtolower(trim($data['username']));
        $data['email'] = strtolower(trim($data['email']));

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update($data);

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->requestedTickets()->exists() || $user->requestedDisbursements()->exists()) {
            return back()->with('error', 'Pengguna masih memiliki riwayat tiket atau pencatatan gudang. Nonaktifkan akunnya alih-alih menghapus.');
        }

        $user->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }

    public function technicians(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $sort = $request->query('sort', 'name');
        $dir = $request->query('dir', 'asc') === 'desc' ? 'desc' : 'asc';
        $allowedSort = ['name', 'type', 'rating', 'is_active'];

        $rows = Technician::query()
            ->with('user:id,name,username')
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('skills', 'like', "%{$search}%");
            }))
            ->orderBy(in_array($sort, $allowedSort, true) ? $sort : 'name', $dir)
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Technician $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'type' => $t->type,
                'user_id' => $t->user_id,
                'skills' => $t->skills ?? '-',
                'phone' => $t->phone ?? '',
                'max_load' => $t->max_load,
                'rating' => number_format((float) $t->rating, 2),
                'is_active' => $t->is_active,
            ]);

        return Inertia::render('Master/ResourceIndex', [
            'resource' => 'teknisi',
            'title' => 'Master Teknisi',
            'subtitle' => 'Kelola daftar teknisi internal, keahlian, dan kapasitas penugasan.',
            'singularLabel' => 'Teknisi',
            'canManage' => RoleAccess::permissionsFor($request->user()->role)['manage_master'],
            'filters' => ['search' => $search, 'sort' => $sort, 'dir' => $dir],
            'rows' => $rows,
            'columns' => [
                ['key' => 'name', 'label' => 'Nama', 'sortable' => true],
                ['key' => 'type', 'label' => 'Jenis', 'sortable' => true],
                ['key' => 'skills', 'label' => 'Keahlian', 'sortable' => false],
                ['key' => 'rating', 'label' => 'Rating', 'sortable' => true, 'mono' => true],
                ['key' => 'is_active', 'label' => 'Status', 'type' => 'status', 'sortable' => true],
            ],
            'formFields' => [
                ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
                ['name' => 'type', 'label' => 'Jenis', 'type' => 'select', 'required' => true, 'default' => 'internal', 'options' => [
                    ['value' => 'internal', 'label' => 'Internal'],
                    ['value' => 'eksternal', 'label' => 'Eksternal / Vendor'],
                ]],
                ['name' => 'user_id', 'label' => 'Akun Login Teknisi', 'type' => 'select', 'required' => false, 'options' => User::whereIn('role', ['teknisi', 'admin'])->orderBy('name')->get()->map(fn (User $u) => ['value' => $u->id, 'label' => $u->name.' (@'.($u->username ?: $u->email).')'])->all()],
                ['name' => 'skills', 'label' => 'Keahlian', 'type' => 'text', 'required' => false],
                ['name' => 'phone', 'label' => 'Telepon', 'type' => 'text', 'required' => false],
                ['name' => 'max_load', 'label' => 'Beban Maksimum', 'type' => 'number', 'default' => 5],
                ['name' => 'rating', 'label' => 'Rating (0-5)', 'type' => 'number', 'step' => '0.1', 'default' => 5],
                ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
            ],
        ]);
    }

    public function storeTechnician(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:internal,eksternal'],
            'user_id' => ['nullable', 'exists:users,id'],
            'skills' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:40'],
            'max_load' => ['nullable', 'integer', 'min:1', 'max:50'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'is_active' => ['boolean'],
        ]);

        Technician::create($data);

        return back()->with('success', 'Teknisi berhasil ditambahkan.');
    }

    public function updateTechnician(Request $request, Technician $technician): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:internal,eksternal'],
            'user_id' => ['nullable', 'exists:users,id'],
            'skills' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:40'],
            'max_load' => ['nullable', 'integer', 'min:1', 'max:50'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'is_active' => ['boolean'],
        ]);

        $technician->update($data);

        return back()->with('success', 'Data teknisi berhasil diperbarui.');
    }

    public function destroyTechnician(Technician $technician): RedirectResponse
    {
        if ($technician->assignments()->exists()) {
            return back()->with('error', 'Teknisi memiliki riwayat penugasan. Nonaktifkan statusnya alih-alih menghapus.');
        }

        $technician->delete();

        return back()->with('success', 'Teknisi berhasil dihapus.');
    }

    public function damageTypes(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $sort = $request->query('sort', 'kode');
        $dir = $request->query('dir', 'asc') === 'desc' ? 'desc' : 'asc';
        $allowedSort = ['kode', 'name', 'category', 'is_active'];

        $rows = DamageType::query()
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('kode', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            }))
            ->orderBy(in_array($sort, $allowedSort, true) ? $sort : 'kode', $dir)
            ->paginate(10)
            ->withQueryString()
            ->through(fn (DamageType $d) => [
                'id' => $d->id,
                'kode' => $d->kode,
                'name' => $d->name,
                'category' => $d->category ?? '-',
                'is_active' => $d->is_active,
            ]);

        return Inertia::render('Master/ResourceIndex', [
            'resource' => 'jenis-kerusakan',
            'title' => 'Master Jenis Kerusakan',
            'subtitle' => 'Katalog kategori kerusakan perangkat keras, printer, jaringan, dan perangkat lunak.',
            'singularLabel' => 'Jenis Kerusakan',
            'canManage' => RoleAccess::permissionsFor($request->user()->role)['manage_master'],
            'filters' => ['search' => $search, 'sort' => $sort, 'dir' => $dir],
            'rows' => $rows,
            'columns' => [
                ['key' => 'kode', 'label' => 'Kode', 'sortable' => true, 'mono' => true],
                ['key' => 'name', 'label' => 'Nama', 'sortable' => true],
                ['key' => 'category', 'label' => 'Kategori', 'sortable' => true],
                ['key' => 'is_active', 'label' => 'Status', 'type' => 'status', 'sortable' => true],
            ],
            'formFields' => [
                ['name' => 'kode', 'label' => 'Kode', 'type' => 'text', 'required' => true],
                ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
                ['name' => 'category', 'label' => 'Kategori', 'type' => 'text', 'required' => false],
                ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
            ],
        ]);
    }

    public function storeDamageType(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:60', 'unique:damage_types,kode'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:80'],
            'is_active' => ['boolean'],
        ]);

        DamageType::create($data);

        return back()->with('success', 'Jenis kerusakan berhasil ditambahkan.');
    }

    public function updateDamageType(Request $request, DamageType $damageType): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:60', Rule::unique('damage_types', 'kode')->ignore($damageType->id)],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:80'],
            'is_active' => ['boolean'],
        ]);

        $damageType->update($data);

        return back()->with('success', 'Jenis kerusakan berhasil diperbarui.');
    }

    public function destroyDamageType(DamageType $damageType): RedirectResponse
    {
        $damageType->delete();

        return back()->with('success', 'Jenis kerusakan berhasil dihapus.');
    }

    public function serviceTypes(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $sort = $request->query('sort', 'kode');
        $dir = $request->query('dir', 'asc') === 'desc' ? 'desc' : 'asc';
        $allowedSort = ['kode', 'name', 'is_active'];

        $rows = ServiceType::query()
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('kode', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            }))
            ->orderBy(in_array($sort, $allowedSort, true) ? $sort : 'kode', $dir)
            ->paginate(10)
            ->withQueryString()
            ->through(fn (ServiceType $s) => [
                'id' => $s->id,
                'kode' => $s->kode,
                'name' => $s->name,
                'is_active' => $s->is_active,
            ]);

        return Inertia::render('Master/ResourceIndex', [
            'resource' => 'jenis-service',
            'title' => 'Master Jenis Service',
            'subtitle' => 'Daftar jenis layanan perbaikan, instalasi, perawatan berkala, dan upgrade.',
            'singularLabel' => 'Jenis Service',
            'canManage' => RoleAccess::permissionsFor($request->user()->role)['manage_master'],
            'filters' => ['search' => $search, 'sort' => $sort, 'dir' => $dir],
            'rows' => $rows,
            'columns' => [
                ['key' => 'kode', 'label' => 'Kode', 'sortable' => true, 'mono' => true],
                ['key' => 'name', 'label' => 'Nama', 'sortable' => true],
                ['key' => 'is_active', 'label' => 'Status', 'type' => 'status', 'sortable' => true],
            ],
            'formFields' => [
                ['name' => 'kode', 'label' => 'Kode', 'type' => 'text', 'required' => true],
                ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
                ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
            ],
        ]);
    }

    public function storeServiceType(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:60', 'unique:service_types,kode'],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        ServiceType::create($data);

        return back()->with('success', 'Jenis service berhasil ditambahkan.');
    }

    public function updateServiceType(Request $request, ServiceType $serviceType): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:60', Rule::unique('service_types', 'kode')->ignore($serviceType->id)],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $serviceType->update($data);

        return back()->with('success', 'Jenis service berhasil diperbarui.');
    }

    public function destroyServiceType(ServiceType $serviceType): RedirectResponse
    {
        $serviceType->delete();

        return back()->with('success', 'Jenis service berhasil dihapus.');
    }

    private function ensureSingleSatkerAccount(string $role, mixed $unitId, ?int $ignoreUserId = null): void
    {
        if ($role !== 'satker' || ! $unitId) {
            return;
        }

        $exists = User::query()
            ->where('role', 'satker')
            ->where('unit_id', $unitId)
            ->when($ignoreUserId !== null, fn ($q) => $q->where('id', '!=', $ignoreUserId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'unit_id' => 'Satker ini sudah memiliki Akun Satker. Setiap satker maksimal memiliki 1 akun bersama.',
            ]);
        }
    }
}
