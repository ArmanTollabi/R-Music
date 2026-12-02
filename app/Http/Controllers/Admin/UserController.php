<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function __construct(private readonly UserService $users)
    {
    }

    /** نویسنده و سازنده هر دو فهرست را می‌بینند (UserPolicy@viewAny). */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $role = Role::tryFrom((string) $request->query('role', ''));
        $term = trim((string) $request->query('q', ''));

        $users = User::query()
            ->withCount('comments')
            ->when($role, fn ($query) => $query->where('role', $role))
            ->when($term !== '', fn ($query) => $query->matching($term))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $counts = User::query()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');

        return view('admin.users.index', [
            'users' => $users,
            'role' => $role,
            'term' => $term,
            'roles' => Role::cases(),
            'counts' => $counts,
            'total' => $counts->sum(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.create', $this->formData(new User()));
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->users->save(new User(), $request->validated(), $request->user());

        return redirect()->route('admin.users.index')->with('success', __('admin.users.created'));
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.edit', $this->formData($user));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->users->save($user, $request->validated(), $request->user());

        return redirect()->route('admin.users.index')->with('success', __('admin.users.updated'));
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $this->users->delete($user);

        return redirect()->route('admin.users.index')->with('success', __('admin.users.deleted'));
    }

    private function formData(User $user): array
    {
        return [
            'account' => $user,
            'roleOptions' => collect(Role::cases())->mapWithKeys(fn (Role $role) => [$role->value => $role->label()])->all(),
            'canChangeRole' => ! $user->exists || auth()->user()->can('updateRole', $user),
        ];
    }
}
