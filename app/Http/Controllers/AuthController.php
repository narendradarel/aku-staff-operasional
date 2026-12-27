<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }
        $request->session()->regenerate();

        $role = $request->user()->role;
        $home = route($role === 'admin' ? 'dashboard' : 'staff-portal.index');
        $intended = $request->session()->pull('url.intended');

        if (is_string($intended) && str_starts_with($intended, $request->getSchemeAndHttpHost() . '/')) {
            try {
                $target = Route::getRoutes()->match(Request::create($intended));
                $roles = array_filter($target->gatherMiddleware(), fn ($middleware) =>
                    is_string($middleware) && str_starts_with($middleware, 'role:')
                );

                if (array_diff($roles, ['role:' . $role]) === []) {
                    return redirect()->to($intended);
                }
            } catch (HttpExceptionInterface) {
                // A stale destination may refer to a route that no longer exists.
            }
        }

        return redirect()->to($home);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
