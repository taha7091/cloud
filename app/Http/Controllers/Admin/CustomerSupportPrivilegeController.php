<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerSupportPrivilegeController extends Controller
{
    public function index()
    {
        $supports = User::where('role', 'customer_support')
            ->orderBy('name')
            ->get();

        return view('admin.customer-support-privileges.index', compact('supports'));
    }

    public function edit(User $user)
    {
        abort_unless($user->role === 'customer_support', 404);
        $permissions = $user->getEffectiveSupportPermissions();

        return view('admin.customer-support-privileges.edit', compact('user', 'permissions'));
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->role === 'customer_support', 404);

        $keys = array_keys($user->getDefaultSupportPermissions());
        $permissions = [];
        foreach ($keys as $key) {
            $permissions[$key] = $request->boolean($key);
        }

        $user->update(['support_permissions' => $permissions]);

        return redirect()
            ->route('admin.customer-support-privileges.index')
            ->with('success', 'Customer support privileges updated.');
    }
}

