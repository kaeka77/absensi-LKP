<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AccountRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(): View
    {
        return view('admin.accounts', [
            'accounts' => User::query()->with('registration')->orderBy('name')->orderBy('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.account-form', ['account' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request) + $request->validate(['role' => ['required', Rule::in(array_keys(User::ROLES))]]);
        User::create($data);

        return redirect()->route('admin.accounts.index')->with('success', 'Akun baru ditambahkan.');
    }

    public function show(User $user): View
    {
        $user->load('registration', 'courses');

        return view('admin.account-detail', ['account' => $user]);
    }

    public function edit(User $user): View
    {
        return view('admin.account-form', ['account' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($user->role !== 'admin' && ! $user->hasUnapprovedRegistration()) {
            $data['active'] = (bool) $request->validate(['active' => ['required', 'boolean']])['active'];
        }

        $user->update($data);

        return redirect()->route('admin.accounts.index')->with('success', 'Akun diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $actorId = $request->user()->id;
        abort_if($actorId === $user->id, 403, 'Kamu tidak bisa menghapus akun yang sedang dipakai.');

        DB::transaction(function () use ($actorId, $user) {
            $accounts = User::query()->whereKey([$actorId, $user->id])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $accounts->get($actorId);
            abort_unless($actor?->active && $actor->role === 'admin', 403);

            $account = $accounts->get($user->id);
            abort_unless($account, 404);

            $account->delete();
        }, 3);

        return redirect()->route('admin.accounts.index')->with('success', 'Akun dihapus dari daftar. Riwayat absensi tetap tersimpan.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate(AccountRules::identity($user) + [
            'password' => AccountRules::password($user === null),
        ]);
    }
}
