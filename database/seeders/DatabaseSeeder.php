<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Item;
use App\Models\Location;
use App\Models\Tag;
use App\Models\Team;
use App\Models\User;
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
            $this->command?->error('Data contoh tak boleh dimasukkan di production.');

            return;
        }
        $team = Team::create(['name' => 'Bengkel Contoh']);
        app(Tenant::class)->id = $team->id;
        $img = function (string $f) use ($team) {
            $p = "{$team->id}/demo".str_replace('-', '', $f).'.webp';
            Storage::disk('local')->put("photos/$p", file_get_contents(database_path("demo/$f.webp")));

            return $p;
        };
        $u = [];
        foreach (['farid' => 'Farid', 'ali' => 'Ali', 'abu' => 'Abu', 'siti' => 'Siti', 'meiling' => 'Mei Ling', 'ravi' => 'Ravi'] as $k => $n) {
            $u[$k] = User::create(['team_id' => $team->id, 'name' => $n, 'role' => $k === 'farid' ? 'admin' : 'staff', 'phone' => '0100000000',
                'email' => "$k@contoh.test", 'password' => 'katalaluan', 'photo' => $img("o-$k")]);
        }
        $stor = Location::create(['name' => 'Stor Utama', 'kind' => 'stor', 'lat' => 3.1466, 'lng' => 101.6158, 'photo' => $img('p-stor')]);
        $a = Location::create(['name' => 'Site A, Cheras', 'kind' => 'site', 'lat' => 3.0869, 'lng' => 101.7432, 'photo' => $img('p-site')]);
        $b = Location::create(['name' => 'Site B, Klang', 'kind' => 'site', 'lat' => 3.0438, 'lng' => 101.4456, 'photo' => $img('p-site')]);
        $w = Location::create(['name' => 'Bengkel', 'kind' => 'bengkel', 'lat' => 3.0275, 'lng' => 101.6170, 'photo' => $img('p-bengkel')]);
        $i = [];
        foreach ([['HMR-001', 'Hammer', 'hammer', 'Rak B2'], ['HMR-002', 'Hammer', 'hammer', 'Rak B2'], ['HMR-003', 'Hammer', 'hammer', 'Rak B2'], ['DRL-004', 'Drill', 'drill', 'Rak A1'],
            ['GRD-002', 'Grinder', 'grinder', 'Rak C1'], ['SAW-002', 'Gergaji', 'gergaji', 'Rak B3'], ['GEN-001', 'Genset', 'genset', 'Lantai'], ['TPM-006', 'Pita ukur', 'pita', 'Rak B2'],
            ['LDR-003', 'Tangga', 'tangga', 'Dinding'], ['SPN-010', 'Spanar', 'spanar', 'Rak B1']] as [$c, $n, $ic, $rak]) {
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
        $give('HMR-001', 'ali', 0, 3, $a, 'Pasang pintu');
        $desk->reportBroken($i['LDR-003'], $u['siti'], ['note' => 'Satu anak tangga longgar.']);
        $desk->book($i['DRL-004'], $u['ali'], $t->copy()->addDays(4), $t->copy()->addDays(5), $a->id);
        $desk->book($i['GRD-002'], $u['farid'], $t->copy()->addDays(2), $t->copy()->addDays(3), $a->id);
        $desk->book($i['SPN-010'], $u['siti'], $t->copy()->addDays(1), $t->copy()->addDays(2), $w->id);
        $this->command?->info('Masuk dengan farid@contoh.test dan kata laluan: katalaluan');
    }
}
