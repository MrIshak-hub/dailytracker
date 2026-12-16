<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Team leads manage who can sign in; there is no public sign-up. */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $term = $request->string('q')->limit(100)->toString();

        $like = '%'.addcslashes($term, '%_\\').'%';

        $users = User::query()
            ->withCount('activityUpdates')
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', $like)
                ->orWhere('staff_id', 'like', $like)
                ->orWhere('email', 'like', $like)))
            ->orderByDesc('is_active')->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users', 'term'));
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['role' => UserRole::Member]), 'roles' => UserRole::cases()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        User::create($request->validated());

        return redirect()->route('admin.users.index')->with('status', 'Team member added.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user, 'roles' => UserRole::cases()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = array_filter($request->validated(), fn ($v, $k) => $k !== 'password' || filled($v), ARRAY_FILTER_USE_BOTH);

        if ($user->is($request->user()) && ($data['role'] ?? null) !== UserRole::Admin->value) {
            return back()->withErrors(['role' => 'You cannot remove your own admin role.'])->withInput();
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('status', 'Team member updated.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('status', $user->is_active ? "{$user->name} can sign in again." : "{$user->name} has been deactivated.");
    }
}
