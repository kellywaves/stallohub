<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Notifications\UserWelcomeNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class UserController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware('permission:users:view', only: ['index']),
            new Middleware('permission:users:create', only: ['store']),
            new Middleware('permission:users:update', only: ['update']),
            new Middleware('permission:users:delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()->with(['roles', 'latestStatusChange.changedBy']);

        $this->applySearch($query, $request, [
            'columns' => ['name', 'email', 'phone'],
        ]);

        $status = UserStatus::tryFrom((string) $request->input('status'));

        if ($status !== null) {
            $query->where('status', $status);
        }

        if (in_array($request->input('verification'), ['verified', 'unverified'], true)) {
            if ($request->input('verification') === 'verified') {
                $query->whereNotNull('phone_verified_at');
            } else {
                $query->whereNull('phone_verified_at');
            }
        }

        $role = $request->string('role')->toString();

        if ($role !== '') {
            $query->whereExists(fn (QueryBuilder $roles): QueryBuilder => $roles
                ->selectRaw('1')
                ->from('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->whereColumn('model_has_roles.model_uuid', 'users.id')
                ->where('model_has_roles.model_type', User::class)
                ->where('roles.name', $role));
        }

        $users = $query->orderBy('name')
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString();

        $actor = $request->user();
        $users->getCollection()->each(function (User $user) use ($actor): void {
            $user->setAttribute(
                'can_be_impersonated',
                $actor instanceof User
                    && $actor->canImpersonate()
                    && ! $actor->is($user)
                    && $user->canBeImpersonated(),
            );

            $canChangeStatus = $actor instanceof User
                && ! $actor->is($user)
                && ! $user->isSuperAdmin();

            $user->setAttribute('can', [
                'update' => $actor instanceof User && $actor->can('update', $user),
                'delete' => $actor instanceof User && $actor->can('delete', $user),
                'changeStatusTo' => $canChangeStatus
                    ? collect(UserStatus::cases())
                        ->filter(fn (UserStatus $status): bool => $user->status->canTransitionTo($status)
                            && $actor->can('changeStatus', [$user, $status]))
                        ->map(fn (UserStatus $status): string => $status->value)
                        ->values()
                        ->all()
                    : [],
            ]);

            $latestStatusChange = $user->latestStatusChange;
            $user->unsetRelation('latestStatusChange');
            $user->setAttribute('latest_status_change', $latestStatusChange === null ? null : [
                'to_status' => $latestStatusChange->to_status->value,
                'reason' => $latestStatusChange->reason,
                'changed_by' => $latestStatusChange->changedBy?->name,
                'created_at' => $latestStatusChange->created_at,
            ]);
        });

        $users->getCollection()->load('roles');

        $this->attachBusinessRoles($users->getCollection());

        return Inertia::render('users/index', [
            'users' => $users,
            'availableRoles' => Role::query()->orderBy('name')->get(),
            'statuses' => collect(UserStatus::cases())->map(fn (UserStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
            'filters' => $request->only(['search', 'per_page', 'status', 'role', 'verification']),
            'roleOptions' => DB::table('roles')->orderBy('name')->distinct()->pluck('name'),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::query()->create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
            'password' => null,
            'phone_verified_at' => null,
            'status' => UserStatus::Active,
        ]);

        if ($roles = $request->validated('roles')) {
            $user->syncRoles($roles);
        }

        $user->notify(new UserWelcomeNotification);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User created.')]);

        return to_route('users.index');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = [
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
        ];

        if ($data['phone'] !== $user->phone) {
            $data['phone_verified_at'] = null;
        }

        if ($data['email'] !== $user->email) {
            $data['email_verified_at'] = null;
        }

        if ($password = $request->validated('password')) {
            $data['password'] = $password;
        }

        $user->update($data);
        $user->syncRoles($request->validated('roles', []));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User updated.')]);

        return to_route('users.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User deleted.')]);

        return to_route('users.index');
    }

    /**
     * The `roles` relation only returns roles for the viewer's current business, so roles held inside
     * other businesses are loaded separately for display. They are kept apart from `roles` because the
     * edit form syncs `roles` without a business scope.
     *
     * @param  Collection<int, User>  $users
     */
    private function attachBusinessRoles(Collection $users): void
    {
        /** @var Collection<string, Collection<int, object{model_uuid: string, role: string, business: string}>> $rolesByUser */
        $rolesByUser = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->join('businesses', 'businesses.id', '=', 'model_has_roles.business_id')
            ->where('model_has_roles.model_type', User::class)
            ->whereIn('model_has_roles.model_uuid', $users->modelKeys())
            ->whereNull('businesses.deleted_at')
            ->orderBy('businesses.name')
            ->get(['model_has_roles.model_uuid', 'roles.name as role', 'businesses.name as business'])
            ->groupBy('model_uuid');

        $users->each(fn (User $user): User => $user->setAttribute(
            'business_roles',
            $rolesByUser->get($user->id, collect())
                ->map(fn (object $row): array => ['role' => $row->role, 'business' => $row->business])
                ->values(),
        ));
    }
}
