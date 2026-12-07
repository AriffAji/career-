<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use Illuminate\Support\Facades\Hash;

class PasswordController extends Controller
{
    public function edit()
    {
        return view('auth.change-password');
    }

    public function update(ChangePasswordRequest $request)
    {
        $request->user()->update(['password' => Hash::make($request->password)]);

        return back()->with('status', 'Password berhasil diubah.');
    }
}
