<?php

use App\Models\Loan;
use App\Models\Notice;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('alat:ingatkan', function () {
    $n = 0;
    Loan::withoutGlobalScope('team')->whereNull('returned_at')->whereDate('due_on', '<=', today()->addDay())
        ->with(['user', 'item' => fn ($q) => $q->withoutGlobalScope('team')])
        ->chunkById(200, function ($loans) use (&$n) {
            foreach ($loans as $l) {
                $url = route('items.show', $l->item_id, false);
                $key = "pulang-{$l->id}-".today()->toDateString();
                $n += (int) Notice::tell($l->user_id, "{$l->item->name}: ".lcfirst($l->dueText()), $url, $key);
                if ($l->isLate()) {
                    foreach (User::where('team_id', $l->team_id)->where('role', 'admin')->where('active', true)->where('id', '!=', $l->user_id)->pluck('id') as $id) {
                        $n += (int) Notice::tell($id, "{$l->user->name} belum pulangkan {$l->item->name}", $url, $key);
                    }
                }
            }
        });
    $this->info("$n notis dihantar.");
})->purpose('Ingatkan peminjam yang perlu pulangkan alat');

Schedule::command('alat:ingatkan')->dailyAt('08:00')->withoutOverlapping();
