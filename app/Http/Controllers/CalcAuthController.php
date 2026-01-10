<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CalcAuthController extends Controller
{
    /**
     * Показать форму входа
     */
    public function showLoginForm()
    {
        // Если пользователь уже авторизован, редиректим на /calc
        if (Auth::check()) {
            return redirect('/calc');
        }
        
        return view('calc.auth.login');
    }

    /**
     * Обработка входа
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');
        $remember = $request->filled('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            return redirect()->intended(route('calc'));
        }

        return back()->withErrors([
            'email' => 'Неверные учетные данные.',
        ])->withInput($request->only('email'));
    }

    /**
     * Показать форму регистрации
     */
    public function showRegisterForm()
    {
        // Если пользователь уже авторизован, редиректим на /calc
        if (Auth::check()) {
            return redirect()->route('calc');
        }
        
        return view('calc.auth.register');
    }

    /**
     * Обработка регистрации
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput($request->except('password', 'password_confirmation'));
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'last_ticket_accrual_at' => now(),
        ]);

        Auth::login($user);

        return redirect()->route('calc');
    }

    /**
     * Показать форму восстановления пароля
     */
    public function showForgotPasswordForm()
    {
        return view('calc.auth.forgot-password');
    }

    /**
     * Отправка ссылки для восстановления пароля
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', __($status));
        }

        return back()->withErrors([
            'email' => __($status),
        ]);
    }

    /**
     * Показать форму сброса пароля
     */
    public function showResetPasswordForm(Request $request, $token)
    {
        return view('calc.auth.reset-password', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    /**
     * Обработка сброса пароля
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('calc.auth.login')->with('status', __($status));
        }

        return back()->withErrors([
            'email' => __($status),
        ]);
    }

    /**
     * Выход из системы
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('calc.auth.login');
    }
}

