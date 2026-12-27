<?php

namespace Tests;

use App\Models\Item;
use App\Models\Location;
use App\Models\Tag;
use App\Models\Team;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Satu syarikat lengkap: admin, dua ahli, dua tempat, satu alat. */
    protected function company(string $n = 'A'): object
    {
        $team = Team::create(['name' => "Syarikat $n"]);
        $this->in($team);
        $user = fn ($name, $role = 'staff') => User::create(['team_id' => $team->id, 'name' => $name, 'role' => $role, 'email' => strtolower("$name.$n@contoh.test"), 'password' => 'rahsia123', 'phone' => '0123456789']);
        $c = (object) ['team' => $team, 'admin' => $user('Bos', 'admin'), 'ali' => $user('Ali'), 'abu' => $user('Abu')];
        $c->stor = Location::create(['name' => "Stor $n", 'kind' => 'stor', 'lat' => 3.1, 'lng' => 101.6, 'kiosk_token' => str_pad($n, 40, 'k')]);
        $c->site = Location::create(['name' => "Site $n", 'kind' => 'site']);
        $c->hammer = Item::create(['code' => 'HMR-001', 'name' => 'Hammer', 'home_id' => $c->stor->id, 'location_id' => $c->stor->id, 'shelf' => 'Rak B2']);
        $c->tag = $c->hammer->tags()->create(['value' => Tag::freshValue()]);

        return $c;
    }

    /** Setiap orang guna telefon sendiri, jadi tukar orang bermaksud sesi baru. */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        if (auth()->id() !== $user->getAuthIdentifier()) {
            $this->flushSession();
        }

        return parent::actingAs($user, $guard);
    }

    protected function in(Team $t): void
    {
        app(Tenant::class)->id = $t->id;
    }

    protected function day(int $n): string
    {
        return today()->addDays($n)->toDateString();
    }
}
