<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check() && in_array(Auth::user()->role, ['super_admin', 'content_manager', 'support', 'finance'])) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email_or_phone' => 'required',
            'password' => 'required',
        ]);

        $input = $request->input('email_or_phone');
        $user = User::where('email', $input)
            ->orWhere('phone', preg_replace('/[^0-9]/', '', $input))
            ->first();

        if (!$user || !Hash::check($request->input('password'), $user->password)) {
            return back()->with('error', 'Invalid admin credentials entered.');
        }

        if (!in_array($user->role, ['super_admin', 'content_manager', 'support', 'finance'])) {
            return back()->with('error', 'Access denied. You do not have administrative privileges.');
        }

        if (!$user->is_active) {
            return back()->with('error', 'Your administrative account has been deactivated.');
        }

        Auth::login($user, $request->boolean('remember'));

        AdminAuditLog::record('admin_login', 'users', $user->id, ['ip' => $request->ip()]);

        return redirect()->route('admin.dashboard')->with('success', 'Welcome back, ' . $user->name);
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            AdminAuditLog::record('admin_logout', 'users', Auth::id());
            Auth::logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Logged out successfully.');
    }
}
