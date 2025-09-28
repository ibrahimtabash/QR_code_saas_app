<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddUserRequest;
use App\Http\Requests\AuthUserRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    /**
     * Show the registration form
     */
    public function showRegistrationForm() {
        return view('users.register');
    }

    /**
     * Store the new user
     */
    public function store(AddUserRequest $request)
    {
        User::create($request->validated());
        return to_route('login')->with('success', 'Acount created successfully.');
    }

    /**
     * Show the login form
     */
    public function showLoginForm()
    {
        return view('users.login');
    }

    /**
     * Show the registration form
     */
    public function login(AuthUserRequest $request) {
        if (Auth::attempt($request->validated())) {
            return to_route('qrcodes.index')->with('success', 'Login successfully.');
        }
        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.'
        ]);
    }
    /**
     * Logout the user
     */
    public function logout() {
        // auth()->logout();
        Auth::logout();
        return to_route('login');
    }

    /**
     * Show the profile page
     */
    public function profile() {
        return view('users.profile');
    }
}