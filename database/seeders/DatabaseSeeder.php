<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Item;
use App\Models\Kit;
use App\Models\Location;
use App\Models\ServiceLog;
use App\Models\ServicePlan;
use App\Models\Tag;
use App\Models\Team;
use App\Models\User;
use App\Support\StockCheck;
use App\Support\Tenant;
use App\Support\ToolDesk;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** Data contoh, sama seperti dalam mockup. Jangan jalankan di server sebenar. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Demo data cannot be added in production.');

            return;
        }
        $team = Team::create(['name' => 'Demo Workshop']);
        app(Tenant::class)->id = $team->id;
        $img = function (string $f) use ($team) {
            $p = "{$team->id}/demo".str_replace('-', '', $f).'.webp';
            Storage::disk('local')->put("photos/$p", file_get_contents(database_path("demo/$f.webp")));

            return $p;
        };
        $u = [];
        foreach (['farid' => 'Farid', 'ali' => 'Ali', 'abu' => 'Abu', 'siti' => 'Siti', 'meiling' => 'Mei Ling', 'ravi' => 'Ravi'] as $k => $n) {
            $u[$k] = User::create(['team_id' => $team->id, 'name' => $n, 'role' => $k === 'farid' ? 'admin' : 'staff', 'phone' => '0100000000',
                'email' => "$k@example.test", 'password' => 'password', 'photo' => $img("o-$k")]);
        }
        $stor = Location::create(['name' => 'Main store', 'kind' => 'stor', 'lat' => 3.1466, 'lng' => 101.6158, 'photo' => $img('p-stor')]);
        $a = Location::create(['name' => 'Site A, Cheras', 'kind' => 'site', 'lat' => 3.0869, 'lng' => 101.7432, 'photo' => $img('p-site')]);
        $b = Location::create(['name' => 'Site B, Klang', 'kind' => 'site', 'lat' => 3.0438, 'lng' => 101.4456, 'photo' => $img('p-site')]);
        $w = Location::create(['name' => 'Workshop', 'kind' => 'bengkel', 'lat' => 3.0275, 'lng' => 101.6170, 'photo' => $img('p-bengkel')]);
        $i = [];
        foreach ([['HMR-001', 'Hammer', 'hammer', 'Shelf B2'], ['HMR-002', 'Hammer', 'hammer', 'Shelf B2'], ['HMR-003', 'Hammer', 'hammer', 'Shelf B2'], ['DRL-004', 'Drill', 'drill', 'Shelf A1'],
            ['GRD-002', 'Grinder', 'grinder', 'Shelf C1'], ['SAW-002', 'Saw', 'gergaji', 'Shelf B3'], ['GEN-001', 'Generator', 'genset', 'Floor'], ['TPM-006', 'Tape measure', 'pita', 'Shelf B2'],
            ['LDR-003', 'Ladder', 'tangga', 'Wall'], ['SPN-010', 'Spanner', 'spanar', 'Shelf B1']] as [$c, $n, $ic, $rak]) {
            $i[$c] = Item::create(['code' => $c, 'name' => $n, 'icon' => $ic, 'shelf' => $rak, 'home_id' => $stor->id, 'location_id' => $stor->id, 'seen_at' => now()->subDays(20)]);
            $i[$c]->tags()->create(['value' => Tag::freshValue()]);
        }
        $desk = app(ToolDesk::class);
        $t = today();
        $give = function ($c, $who, $days, $due, $loc, $purpose = null) use ($desk, $i, $u, $t) {
            $l = $desk->lend($i[$c], $u[$who], $t->copy()->addDays(max(0, $due)), ['location_id' => $loc->id, 'purpose' => $purpose]);
            $at = now()->subDays($days)->setTime(9, 12)->min(now());
            $l->update(['taken_at' => $at, 'due_on' => $t->copy()->addDays($due)]);
            Activity::latest('id')->first()->forceFill(['created_at' => $at])->save();
        };
        $give('HMR-003', 'abu', 6, -2, $b);
        $give('GEN-001', 'ravi', 4, 6, $a);
        $give('SAW-002', 'meiling', 3, 0, $b);
        $give('TPM-006', 'farid', 2, 1, $a);
        $give('GRD-002', 'farid', 2, 1, $a);
        $desk->giveBack($i['GRD-002']);
        Activity::latest('id')->first()->forceFill(['created_at' => now()->subDay()->setTime(8, 40)])->save();
        $give('DRL-004', 'siti', 1, 1, $w);
        $give('HMR-001', 'ali', 0, 3, $a, 'Hanging a door');
        $desk->reportBroken($i['LDR-003'], $u['siti'], ['note' => 'One step is loose.']);
        $desk->book($i['DRL-004'], $u['ali'], $t->copy()->addDays(4), $t->copy()->addDays(5), $a->id);
        $desk->book($i['GRD-002'], $u['farid'], $t->copy()->addDays(2), $t->copy()->addDays(3), $a->id);
        $desk->book($i['SPN-010'], $u['siti'], $t->copy()->addDays(1), $t->copy()->addDays(2), $w->id);
        $plan = fn ($c, $d, $ago, $hours = null) => (new ServicePlan($d + ['item_id' => $i[$c]->id]))->startFrom($t->copy()->subDays($ago), $hours)->save();
        $i['GEN-001']->update(['meter' => 236]);
        $plan('GEN-001', ['name' => 'Change engine oil', 'every' => 6, 'every_hours' => 100], 70, 145);
        $plan('GEN-001', ['name' => 'Full service', 'every' => 1, 'unit' => 'year'], 120);
        $plan('GRD-002', ['name' => 'Safety check', 'every' => 3, 'block' => true], 95);
        $plan('DRL-004', ['name' => 'Change carbon brushes', 'every' => 1, 'unit' => 'year'], 200);
        ServiceLog::create(['item_id' => $i['GEN-001']->id, 'user_id' => $u['farid']->id, 'work' => 'Change engine oil', 'done_on' => $t->copy()->subDays(70), 'hours' => 145, 'cost' => 85.5, 'vendor' => 'Demo Engine Works']);
        ServiceLog::create(['item_id' => $i['DRL-004']->id, 'user_id' => $u['farid']->id, 'work' => 'Change carbon brushes', 'done_on' => $t->copy()->subDays(200), 'cost' => 24]);
        foreach (['GEN-001' => 1850, 'GRD-002' => 145, 'DRL-004' => 320, 'HMR-001' => 28, 'HMR-002' => 28, 'HMR-003' => 28, 'LDR-003' => 180] as $c => $rm) {
            $i[$c]->update(['price' => $rm]);
        }
        ServiceLog::create(['item_id' => $i['GRD-002']->id, 'user_id' => $u['farid']->id, 'work' => 'Replaced switch and bearing', 'done_on' => $t, 'cost' => 88]);
        ServiceLog::create(['item_id' => $i['GEN-001']->id, 'user_id' => $u['farid']->id, 'work' => 'Replaced spark plug', 'done_on' => $t, 'cost' => 32]);
        foreach (['Door fitting kit' => ['HMR-002', 'GRD-002', 'SPN-010', 'LDR-003', 'TPM-006'], 'Woodwork kit' => ['HMR-001', 'SAW-002', 'DRL-004', 'TPM-006']] as $n => $codes) {
            $k = Kit::create(['name' => $n, 'tag' => Tag::freshValue()]);
            $k->items()->sync(array_map(fn ($c) => $i[$c]->id, $codes));
        }
        $desk->bookKit($k, $k->items()->pluck('items.id')->all(), $u['siti'], $t->copy()->addDays(6), $t->copy()->addDays(7), $a->id);
        $check = app(StockCheck::class);
        $old = $check->start($w, $u['farid']);
        $check->mark($old, $i['DRL-004'], true);
        $check->close($old, $u['farid'], [], false);
        $this->command?->info('Log in with farid@example.test and password: password');
    }
}
