<?php
namespace App\Http\Controllers;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->query('q', ''));
        $staff = Staff::when($q, fn($query) => $query->where(fn($x) => $x->where('name', 'like', "%{$q}%")
            ->orWhere('code', 'like', "%{$q}%")))
            ->orderBy('name')->paginate(15)->withQueryString();
        return view('staff.index', compact('staff', 'q'));
    }

    public function create()
    {
        return view('staff.form', ['staff' => new Staff()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            ...$this->profileRules(),
            'email' => ['bail', 'required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['bail', 'required', 'string', 'min:8', 'confirmed', function ($attribute, $value, $fail) {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('Kata sandi maksimal 72 byte dan tidak boleh mengandung karakter NUL.');
                }
            }],
        ], [
            'email.required' => 'Email staf wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.required' => 'Kata sandi staf wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        try {
            DB::transaction(function () use ($data) {
                $staff = Staff::create(Arr::except($data, ['email', 'password']));

                User::create([
                    'name' => $staff->name,
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                    'role' => 'staff',
                    'staff_id' => $staff->id,
                ]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (User::where('email', $data['email'])->exists()) {
                throw ValidationException::withMessages(['email' => 'Email ini sudah terdaftar.']);
            }

            if (Staff::where('code', $data['code'])->exists()) {
                throw ValidationException::withMessages(['code' => 'Kode staf ini sudah digunakan.']);
            }

            throw $exception;
        }

        return redirect()->route('staff.index')->with('success', 'Data staf dan akun login berhasil dibuat.');
    }

    public function edit(Staff $staff)
    {
        return view('staff.form', compact('staff'));
    }

    public function update(Request $request, Staff $staff)
    {
        $staff->update($request->validate($this->profileRules($staff)));
        return redirect()->route('staff.index')->with('success', 'Data staf diperbarui.');
    }

    public function toggle(Staff $staff)
    {
        $staff->update(['is_active' => !$staff->is_active]);
        return back()->with('success', 'Status staf diperbarui. Riwayat jadwal tetap disimpan.');
    }

    private function profileRules(?Staff $staff = null): array
    {
        return [
            'code' => ['required', 'string', 'max:25', Rule::unique('staff', 'code')->ignore($staff?->id)],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'skill' => ['nullable', 'string', 'max:120'],
        ];
    }
}
