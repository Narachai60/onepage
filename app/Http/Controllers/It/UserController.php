<?php

namespace App\Http\Controllers\It;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->withCount('reviewedSubmissions')
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return view('it.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('it.users.create', ['user' => new User(['role' => User::ROLE_IT_STAFF])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'string', Rule::in([User::ROLE_ADMIN, User::ROLE_IT_STAFF])],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'กรุณาระบุชื่อ-สกุล',
            'username.required' => 'กรุณาระบุชื่อผู้ใช้ (Username)',
            'username.unique' => 'ชื่อผู้ใช้นี้มีอยู่ในระบบแล้ว',
            'username.alpha_dash' => 'ชื่อผู้ใช้ต้องเป็นตัวอักษรภาษาอังกฤษ ตัวเลข ขีดกลาง หรือขีดล่างเท่านั้น',
            'email.required' => 'กรุณาระบุอีเมล',
            'email.unique' => 'อีเมลนี้มีอยู่ในระบบแล้ว',
            'password.required' => 'กรุณากำหนดรหัสผ่าน',
            'password.min' => 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร',
            'password.confirmed' => 'รหัสผ่านยืนยันไม่ตรงกัน',
        ]);

        User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('it.users.index')
            ->with('success', "เพิ่มผู้ใช้งาน {$validated['name']} ({$validated['username']}) เรียบร้อยแล้ว");
    }

    public function edit(User $user): View
    {
        return view('it.users.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'string', Rule::in([User::ROLE_ADMIN, User::ROLE_IT_STAFF])],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'กรุณาระบุชื่อ-สกุล',
            'username.unique' => 'ชื่อผู้ใช้นี้มีอยู่ในระบบแล้ว',
            'email.unique' => 'อีเมลนี้มีอยู่ในระบบแล้ว',
            'password.min' => 'รหัสผ่านใหม่ต้องมีอย่างน้อย 6 ตัวอักษร',
            'password.confirmed' => 'รหัสผ่านยืนยันไม่ตรงกัน',
        ]);

        // Prevent demoting the last remaining admin
        if ($user->role === User::ROLE_ADMIN && $validated['role'] !== User::ROLE_ADMIN) {
            $adminCount = User::where('role', User::ROLE_ADMIN)->count();
            if ($adminCount <= 1) {
                return back()
                    ->withInput()
                    ->with('error', 'ไม่สามารถเปลี่ยนสิทธิ์ผู้ดูแลระบบคนสุดท้ายได้');
            }
        }

        $data = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()
            ->route('it.users.index')
            ->with('success', "อัปเดตข้อมูลผู้ใช้งาน {$user->name} เรียบร้อยแล้ว");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            return redirect()
                ->route('it.users.index')
                ->with('error', 'ไม่สามารถลบบัญชีที่กำลังเข้าสู่ระบบอยู่ได้');
        }

        if ($user->role === User::ROLE_ADMIN && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
            return redirect()
                ->route('it.users.index')
                ->with('error', 'ไม่สามารถลบผู้ดูแลระบบคนสุดท้ายของระบบได้');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('it.users.index')
            ->with('success', "ลบผู้ใช้งาน {$name} เรียบร้อยแล้ว");
    }
}
