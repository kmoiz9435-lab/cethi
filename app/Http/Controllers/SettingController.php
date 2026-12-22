<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function index()
    {
        $users = User::orderBy('name')->get();
        $company = [
            'company_name' => setting('company_name', 'Sethi Brothers'),
            'company_phone' => setting('company_phone', ''),
            'company_email' => setting('company_email', ''),
            'company_address' => setting('company_address', ''),
        ];

        return view('settings.index', compact('users', 'company'));
    }

    public function updateCompany(Request $request)
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'company_phone' => ['nullable', 'string', 'max:50'],
            'company_email' => ['nullable', 'email', 'max:150'],
            'company_address' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($data as $key => $value) {
            Setting::set($key, $value);
        }
        log_activity('settings', 'Company settings updated');

        return back()->with('success', 'Company settings save ho gayi.');
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', 'in:admin,accountant,staff'],
            'password' => ['required', 'string', 'min:6'],
        ]);
        $data['password'] = Hash::make($data['password']);
        User::create($data);
        log_activity('settings', "User {$data['email']} created ({$data['role']})");

        return back()->with('success', 'Naya user add ho gaya.');
    }

    public function editUser(User $user)
    {
        return view('settings.user_form', compact('user'));
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'in:admin,accountant,staff'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        if ($user->id === auth()->id() && $data['role'] !== 'admin') {
            return back()->with('error', 'Apna role admin se hata nahi sakte.');
        }

        $user->update($data);
        log_activity('settings', "User {$user->email} updated");

        return back()->with('success', 'User update ho gaya.');
    }

    public function destroyUser(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Apna account delete nahi kar sakte.');
        }
        if (User::where('role', 'admin')->count() <= 1 && $user->role === 'admin') {
            return back()->with('error', 'Aakhri admin delete nahi ho sakta.');
        }
        $email = $user->email;
        $user->delete();
        log_activity('settings', "User {$email} deleted");

        return back()->with('success', 'User delete ho gaya.');
    }
}
