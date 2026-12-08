<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $users = User::query()->with(['business:id,owner_user_id,name', 'teamBusiness:id,name'])
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $match) => $match->whereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")
                    ->orWhereLike('username', "%{$search}%")
                    ->orWhereLike('phone', "%{$search}%"),
            ))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User]);
    }

    public function store(SaveUserRequest $request): RedirectResponse
    {
        $email = $request->validated('email');
        $user = new User($request->profile());

        try {
            $user->forceFill(['email' => $email, 'invited_google_email' => $email])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Cette adresse est déjà utilisée.']);
        }

        return redirect()->route('admin.users.edit', $user)->with('success', 'Compte préparé pour la première connexion Google.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user->load('business', 'teamBusiness', 'wallet')]);
    }

    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        $user->update($request->profile());

        return back()->with('success', 'Utilisateur mis à jour.');
    }

    public function destroy(User $user): RedirectResponse
    {
        DB::transaction(function () use ($user): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            $locked->forceFill(['disabled_at' => $locked->disabled_at ?? now()])->save();
            $locked->tokens()->delete();
            $locked->deviceTokens()->delete();
        }, 3);

        return back()->with('success', 'Compte désactivé et sessions révoquées.');
    }

    public function restore(User $user): RedirectResponse
    {
        $user->forceFill(['disabled_at' => null])->save();

        return back()->with('success', 'Compte réactivé.');
    }
}
