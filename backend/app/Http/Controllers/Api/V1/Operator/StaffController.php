<?php

namespace App\Http\Controllers\Api\V1\Operator;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\OperatorServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    /**
     * Available permissions for staff members.
     */
    private const AVAILABLE_PERMISSIONS = [
        'bookings.view',
        'bookings.create',
        'bookings.edit',
        'bookings.cancel',
        'bookings.refund',
        'schedules.view',
        'schedules.create',
        'schedules.edit',
        'schedules.delete',
        'vessels.view',
        'vessels.manage',
        'ports.view',
        'ports.manage',
        'routes.view',
        'routes.manage',
        'check_in.perform',
        'reports.view',
        'settings.view',
        'settings.edit',
        'staff.view',
        'staff.manage',
    ];

    /**
     * Get list of staff members.
     */
    public function index(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $query = User::where('operator_id', $operator->id)
            ->whereIn('role', [
                UserRole::OWNER->value,
                UserRole::MANAGER->value,
                UserRole::AGENT->value,
                UserRole::ACCOUNTANT->value,
            ]);

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        // Filter by role
        if ($role = $request->input('role')) {
            $query->where('role', $role);
        }

        // Filter by status
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $staff = $query->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $staff->items(),
            'meta' => [
                'current_page' => $staff->currentPage(),
                'last_page' => $staff->lastPage(),
                'per_page' => $staff->perPage(),
                'total' => $staff->total(),
            ],
        ]);
    }

    /**
     * Create a new staff member.
     */
    public function store(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();
        $currentUser = $request->user();

        // Only owner can create managers
        $allowedRoles = ['agent', 'accountant'];
        if ($currentUser->isOwner() || $currentUser->isManager()) {
            $allowedRoles[] = 'manager';
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', Password::min(8)->mixedCase()->numbers()],
            'role' => ['required', 'string', Rule::in($allowedRoles)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(self::AVAILABLE_PERMISSIONS)],
        ]);

        $user = User::create([
            'operator_id' => $operator->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'permissions' => $validated['permissions'] ?? [],
            'status' => 'active',
            'email_verified_at' => now(), // Auto-verify staff accounts
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Staff member created successfully',
            'data' => $this->formatStaff($user),
        ], 201);
    }

    /**
     * Get a specific staff member.
     */
    public function show(int $id): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $staff = User::where('operator_id', $operator->id)
            ->where('id', $id)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $this->formatStaff($staff),
        ]);
    }

    /**
     * Update a staff member.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();
        $currentUser = $request->user();

        $staff = User::where('operator_id', $operator->id)
            ->where('id', $id)
            ->firstOrFail();

        // Cannot edit owner unless you are the owner
        if ($staff->isOwner() && !$currentUser->isOwner()) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot edit the owner account',
            ], 403);
        }

        // Only owner can assign manager role
        $allowedRoles = ['agent', 'accountant'];
        if ($currentUser->isOwner() || $currentUser->isManager()) {
            $allowedRoles[] = 'manager';
        }
        if ($staff->isOwner()) {
            $allowedRoles[] = 'owner';
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'role' => ['required', 'string', Rule::in($allowedRoles)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(self::AVAILABLE_PERMISSIONS)],
            'status' => ['nullable', 'string', Rule::in(['active', 'inactive'])],
        ]);

        // Cannot change owner role
        if ($staff->isOwner() && $validated['role'] !== 'owner') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot change owner role',
            ], 403);
        }

        $staff->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'permissions' => $validated['permissions'] ?? [],
            'status' => $validated['status'] ?? $staff->status,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Staff member updated successfully',
            'data' => $this->formatStaff($staff->fresh()),
        ]);
    }

    /**
     * Update staff password.
     */
    public function updatePassword(Request $request, int $id): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();
        $currentUser = $request->user();

        $staff = User::where('operator_id', $operator->id)
            ->where('id', $id)
            ->firstOrFail();

        // Can only change own password, or owner/manager can change others
        if ($staff->id !== $currentUser->id && !$currentUser->isOwner() && !$currentUser->isManager()) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot change this user\'s password',
            ], 403);
        }

        $validated = $request->validate([
            'password' => ['required', Password::min(8)->mixedCase()->numbers(), 'confirmed'],
        ]);

        $staff->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully',
        ]);
    }

    /**
     * Delete a staff member.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();
        $currentUser = $request->user();

        $staff = User::where('operator_id', $operator->id)
            ->where('id', $id)
            ->firstOrFail();

        // Cannot delete owner
        if ($staff->isOwner()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete the owner account',
            ], 403);
        }

        // Cannot delete yourself
        if ($staff->id === $currentUser->id) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete your own account',
            ], 403);
        }

        // Only owner/manager can delete staff
        if (!$currentUser->isOwner() && !$currentUser->isManager()) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to delete staff',
            ], 403);
        }

        $staff->delete();

        return response()->json([
            'success' => true,
            'message' => 'Staff member deleted successfully',
        ]);
    }

    /**
     * Get available roles and permissions.
     */
    public function getRolesAndPermissions(Request $request): JsonResponse
    {
        $currentUser = $request->user();

        $roles = [
            ['value' => 'agent', 'label' => 'Agent', 'description' => 'Can handle bookings and check-ins'],
            ['value' => 'accountant', 'label' => 'Accountant', 'description' => 'Can view reports and financial data'],
        ];

        if ($currentUser->isOwner() || $currentUser->isManager()) {
            array_unshift($roles, [
                'value' => 'manager',
                'label' => 'Manager',
                'description' => 'Full access to manage operations and staff',
            ]);
        }

        $permissions = [
            [
                'group' => 'Bookings',
                'items' => [
                    ['value' => 'bookings.view', 'label' => 'View Bookings'],
                    ['value' => 'bookings.create', 'label' => 'Create Bookings'],
                    ['value' => 'bookings.edit', 'label' => 'Edit Bookings'],
                    ['value' => 'bookings.cancel', 'label' => 'Cancel Bookings'],
                    ['value' => 'bookings.refund', 'label' => 'Process Refunds'],
                ],
            ],
            [
                'group' => 'Schedules',
                'items' => [
                    ['value' => 'schedules.view', 'label' => 'View Schedules'],
                    ['value' => 'schedules.create', 'label' => 'Create Schedules'],
                    ['value' => 'schedules.edit', 'label' => 'Edit Schedules'],
                    ['value' => 'schedules.delete', 'label' => 'Delete Schedules'],
                ],
            ],
            [
                'group' => 'Resources',
                'items' => [
                    ['value' => 'vessels.view', 'label' => 'View Vessels'],
                    ['value' => 'vessels.manage', 'label' => 'Manage Vessels'],
                    ['value' => 'ports.view', 'label' => 'View Ports'],
                    ['value' => 'ports.manage', 'label' => 'Manage Ports'],
                    ['value' => 'routes.view', 'label' => 'View Routes'],
                    ['value' => 'routes.manage', 'label' => 'Manage Routes'],
                ],
            ],
            [
                'group' => 'Operations',
                'items' => [
                    ['value' => 'check_in.perform', 'label' => 'Perform Check-ins'],
                    ['value' => 'reports.view', 'label' => 'View Reports'],
                ],
            ],
            [
                'group' => 'Administration',
                'items' => [
                    ['value' => 'settings.view', 'label' => 'View Settings'],
                    ['value' => 'settings.edit', 'label' => 'Edit Settings'],
                    ['value' => 'staff.view', 'label' => 'View Staff'],
                    ['value' => 'staff.manage', 'label' => 'Manage Staff'],
                ],
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'roles' => $roles,
                'permissions' => $permissions,
            ],
        ]);
    }

    /**
     * Format staff member for response.
     */
    private function formatStaff(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role->value ?? $user->role,
            'role_label' => $user->role instanceof UserRole ? $user->role->label() : ucfirst($user->role),
            'permissions' => $user->permissions ?? [],
            'status' => $user->status,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'created_at' => $user->created_at->toIso8601String(),
        ];
    }
}
