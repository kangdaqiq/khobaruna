<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountSettingController extends Controller
{
    /**
     * Tampilkan halaman Account Settings (ganti email & password)
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('pages.account.settings', [
            'title' => 'Account Settings - E-Rapor',
            'user' => $user,
        ]);
    }

    /**
     * Perbarui alamat email pengguna yang sedang login
     */
    public function updateEmail(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email tersebut sudah digunakan oleh akun lain.',
        ]);

        $newEmail = trim($validated['email']);

        $user->update([
            'email' => $newEmail,
            'email_verified_at' => $user->email !== $newEmail ? null : $user->email_verified_at,
        ]);

        // Sinkronkan email ke profil guru jika akun terhubung dengan data guru
        if ($user->guru) {
            $user->guru->update(['email' => $newEmail]);
        }

        return back()->with('success_email', 'Alamat email berhasil diperbarui.');
    }

    /**
     * Perbarui password pengguna yang sedang login
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak sesuai.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        $isCurrentPasswordValid = Hash::check($validated['current_password'], $user->password)
            || (!empty($user->plain_password) && $validated['current_password'] === $user->plain_password);

        if (!$isCurrentPasswordValid) {
            return back()
                ->withErrors(['current_password' => 'Password saat ini tidak sesuai.'])
                ->withInput($request->except(['current_password', 'password', 'password_confirmation']));
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'plain_password' => null,
        ]);

        return back()->with('success_password', 'Password akun berhasil diperbarui.');
    }
}
