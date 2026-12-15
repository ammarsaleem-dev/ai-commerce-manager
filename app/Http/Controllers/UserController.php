<?php

namespace App\Http\Controllers;

use App\Models\EmployeeInvitation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display employee accounts.
     */
    public function index(Request $request): Response
    {
        $users = User::query()
            ->with(['primaryRole:id,name,slug'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->trim()->toString();

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $isSuperAdmin = $request->user()
            ->roles()
            ->where('slug', 'super-admin')
            ->exists();

        $assignableRoleSlugs = $isSuperAdmin
            ? ['admin', 'manager', 'staff']
            : ['manager', 'staff'];

        return Inertia::render('users/index', [
            'users' => $users,
            'roles' => Role::query()
                ->whereIn('slug', $assignableRoleSlugs)
                ->orderBy('id')
                ->get(['id', 'name', 'slug']),
            'filters' => [
                'search' => $request->input('search', ''),
            ],
        ]);
    }

    /**
     * Create a one-time employee invitation and return its copyable URL.
     */
    public function storeInvitation(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $isSuperAdmin = $actor->roles()->where('slug', 'super-admin')->exists();

        $assignableRoleSlugs = $isSuperAdmin
            ? ['admin', 'manager', 'staff']
            : ['manager', 'staff'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:255',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username'),
                Rule::unique('employee_invitations', 'username')
                    ->where(fn ($query) => $query->whereNull('accepted_at')->where('expires_at', '>', now())),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
                Rule::unique('employee_invitations', 'email')
                    ->where(fn ($query) => $query->whereNull('accepted_at')->where('expires_at', '>', now())),
            ],
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->whereIn('slug', $assignableRoleSlugs),
            ],
        ]);

        $plainToken = Str::random(64);

        DB::transaction(function () use ($validated, $actor, $plainToken) {
            return EmployeeInvitation::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => strtolower($validated['email']),
                'role_id' => $validated['role_id'],
                'token' => hash('sha256', $plainToken),
                'expires_at' => Carbon::now()->addDays(7),
                'invited_by' => $actor->id,
            ]);
        });

        return back()->with('invitation_url', url('/invitations/'.$plainToken));
    }
}
