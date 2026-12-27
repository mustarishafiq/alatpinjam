<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\Activity;
use App\Models\User;
use App\Support\Photos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PeopleController extends Controller
{
    private const RULES = ['name' => 'required|string|max:80', 'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\- ]{7,20}$/']];

    public function index(Request $r)
    {
        $people = User::ours()->when(! $r->user()->isAdmin(), fn ($q) => $q->where('active', true))
            ->with('openLoans.item')->orderByDesc('active')->orderBy('name')->get()
            ->sortByDesc(fn ($u) => $u->openLoans->contains(fn ($l) => $l->isLate()))->values();

        return view('people.index', ['people' => $people]);
    }

    public function show(User $user)
    {
        $user->load(['openLoans.item', 'openLoans.location']);

        return view('people.show', ['person' => $user, 'history' => Activity::stories()->with(['item', 'from', 'by', 'location'])->where('user_id', $user->id)->latest('id')->limit(20)->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(self::RULES + ['pin' => 'nullable|digits_between:4,6', 'photo' => Photos::RULES]);
        $d['photo'] = Photos::store($r->file('photo'), 480);
        $d['wa_on'] = $r->boolean('wa_on') && ($d['phone'] ?? null);
        $u = User::create($d + ['team_id' => $r->user()->team_id, 'locale' => app()->getLocale()]);

        return redirect()->route('people.show', $u)->with('ok', __(':u added.', ['u' => $u->name]));
    }

    public function update(Request $r, User $user)
    {
        $d = $r->validate(self::RULES + ['pin' => 'nullable|digits_between:4,6', 'role' => 'required|in:admin,staff', 'photo' => Photos::RULES]);
        $active = $r->boolean('active');
        if ($user->is($r->user()) && (! $active || $d['role'] !== 'admin')) {
            throw ValidationException::withMessages(['role' => __('You cannot remove your own admin access. Ask another admin.')]);
        }
        if (! $active && $user->openLoans()->exists()) {
            throw ValidationException::withMessages(['active' => __(':user still has tools. Return them before closing the account.', ['user' => $user->name])]);
        }
        $this->savePerson($r, $user, $d + ['active' => $active]);

        return back()->with('ok', __('Saved.'));
    }

    public function invite(User $user)
    {
        return back()->with('invite', $user->newInvite());
    }

    public function account(Request $r)
    {
        return view('people.account', ['me' => $r->user()]);
    }

    public function saveAccount(Request $r)
    {
        $d = $r->validate(self::RULES + ['pin' => 'nullable|digits_between:4,6', 'photo' => Photos::RULES, 'team' => 'nullable|string|max:80', 'password' => 'nullable|string|min:8|max:200', 'current' => 'required_with:password|nullable|string']);
        $me = $r->user();
        if ($d['password'] ?? null) {
            if (! Hash::check((string) $d['current'], (string) $me->password)) {
                throw ValidationException::withMessages(['current' => __('The current password is wrong.')]);
            }
        } else {
            unset($d['password']);
        }
        if ($me->isAdmin() && ($d['team'] ?? null)) {
            $me->team->update(['name' => $d['team']]);
        }
        unset($d['team'], $d['current']);
        $this->savePerson($r, $me, $d);

        return back()->with('ok', __('Saved.'));
    }

    /** Boleh ditukar sebelum log masuk, dan dalam kaunter tablet. */
    public function language(Request $r, string $locale)
    {
        abort_unless(isset(config('app.locales')[$locale]), 404);
        $r->user() ? $r->user()->update(['locale' => $locale]) : session([SetLocale::COOKIE => $locale]);
        cookie()->queue(cookie()->forever(SetLocale::COOKIE, $locale));

        return back();
    }

    private function savePerson(Request $r, User $u, array $d): void
    {
        unset($d['photo']);
        if (! ($d['pin'] ?? null)) {
            unset($d['pin']);
        }
        if ($r->boolean('drop_pin')) {
            $d['pin'] = null;
        }
        if ($r->has('alerts')) {
            $phone = $d['phone'] ?? null;
            // Orang yang balas BERHENTI hanya boleh dihidupkan semula oleh dirinya sendiri.
            $mine = $u->is($r->user());
            $d['wa_on'] = $r->boolean('wa_on') && $phone && ($mine || ! $u->wa_stopped_at);
            if ($mine) {
                $d['mail_on'] = $r->boolean('mail_on');
                $d['wa_stopped_at'] = $d['wa_on'] ? null : $u->wa_stopped_at;
            }
        }
        if ($p = Photos::store($r->file('photo'), 480)) {
            Photos::drop($u->photo);
            $d['photo'] = $p;
        }
        $u->update($d);
    }
}
