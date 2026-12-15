<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\MemberProfile;
use App\Models\User;
use App\Support\Audit;
use App\Support\Home;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        // Clean the number first so "0712 345 678" and "+255712345678" count as the same person.
        $request->merge(['phone' => Phone::normalize((string) $request->input('phone'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! Phone::isValid((string) $value)) {
                        $fail(__('portal.register.phone_invalid'));
                    }
                },
                'unique:users,phone',
            ],
            // Only these two values are accepted, so nobody can sign up as office staff.
            'type' => ['required', Rule::in([Role::Promoter->value, Role::Agent->value])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => __('portal.register.name_required'),
            'name.min' => __('portal.register.name_min'),
            'phone.required' => __('portal.register.phone_required'),
            'phone.unique' => __('portal.register.phone_unique'),
            'type.required' => __('portal.register.type_required'),
            'type.in' => __('portal.register.type_required'),
            'password.required' => __('portal.register.password_required'),
            'password.min' => __('portal.register.password_min'),
            'password.confirmed' => __('portal.register.password_confirmed'),
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role' => Role::from($data['type']),
        ]);

        MemberProfile::forUser($user);

        Auth::login($user);
        $request->session()->regenerate();

        Audit::record('registered', 'Created an account', $user, ['type' => $data['type']], $user);

        return redirect(Home::for($user));
    }
}
