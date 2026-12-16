<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    /**
     * Create a custom role.
     */
    public function store(Request $request, ActivityLogService $activityLog): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $baseSlug = Str::slug($validated['name']);
        $baseSlug = $baseSlug !== '' ? $baseSlug : 'custom-role';
        $slug = $baseSlug;
        $suffix = 2;

        while (Role::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $suffix++;
        }

        $role = Role::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'is_system' => false,
        ]);

        $activityLog->record(
            'role.created',
            $role,
            ['name' => $role->name, 'slug' => $role->slug],
            'Custom role created',
        );

        return to_route('roles.index')->with('success', 'Role created successfully.');
    }

    /**
     * Display the available system and custom roles.
     */
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->when($validated['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('roles/index', [
            'roles' => $roles,
            'filters' => [
                'search' => $validated['search'] ?? '',
            ],
            'summary' => [
                'total' => Role::count(),
                'system' => Role::where('is_system', true)->count(),
                'custom' => Role::where('is_system', false)->count(),
            ],
        ]);
    }
}
