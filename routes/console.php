<?php

use App\Models\Loan;
use App\Models\Notice;
use App\Models\Outbox;
use App\Models\ServicePlan;
use App\Models\User;
use App\Support\Alerts;
use App\Support\WhatsApp;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('alat:ingatkan', function () {
    $n = 0;
    $people = $teams = [];
    $due = fn () => Loan::withoutGlobalScope('team')->whereNull('returned_at')->whereDate('due_on', '<=', today()->addDay())
        ->with(['user', 'item' => fn ($q) => $q->withoutGlobalScope('team')]);
    $due()->chunkById(200, function ($loans) use (&$n, &$people, &$teams) {
        foreach ($loans as $l) {
            $url = route('items.show', $l->item_id, false);
            $key = "pulang-{$l->id}-".today()->toDateString();
            $n += (int) Notice::tell($l->user_id, "{$l->item->name}: ".lcfirst($l->dueText()), $url, $key);
            if (Alerts::remindToday($l)) {
                $people[$l->user_id] = true;
                if ($l->isLate()) {
                    $teams[$l->team_id] = true;
                }
            }
            if ($l->isLate()) {
                foreach (User::where('team_id', $l->team_id)->where('role', 'admin')->where('active', true)->where('id', '!=', $l->user_id)->pluck('id') as $id) {
                    $n += (int) Notice::tell($id, "{$l->user->name} belum pulangkan {$l->item->name}", $url, $key);
                }
            }
        }
    });
    // Satu mesej seorang untuk semua alat, supaya tak banyak mesej dan kosnya rendah.
    foreach (array_keys($people) as $id) {
        Alerts::due(User::find($id), $due()->where('user_id', $id)->orderBy('due_on')->get());
    }
    foreach (array_keys($teams) as $id) {
        foreach (User::where('team_id', $id)->where('role', 'admin')->where('active', true)->get() as $admin) {
            $late = $due()->where('team_id', $id)->whereDate('due_on', '<', today())->where('user_id', '!=', $admin->id)->orderBy('due_on')->get();
            $late->isEmpty() || Alerts::late($admin, $late);
        }
    }
    // Servis: sekali bila dah dekat, sekali bila sampai masa, kemudian setiap minggu selagi belum dibuat.
    $service = [];
    ServicePlan::withoutGlobalScope('team')->near()->whereHas('item', fn ($q) => $q->withoutGlobalScope('team')->inUse())
        ->with(['item' => fn ($q) => $q->withoutGlobalScope('team')])->chunkById(200, function ($plans) use (&$service) {
            foreach ($plans as $p) {
                $stage = $p->stage($p->item->meter);
                if ($stage && ($stage !== $p->told || ($stage === 'due' && $p->told_on->lte(today()->subWeek())))) {
                    $service[$p->team_id][] = $p;
                }
            }
        });
    foreach ($service as $id => $plans) {
        $plans = collect($plans)->sortByDesc(fn ($p) => $p->stage($p->item->meter) === 'due')->values();
        foreach (User::where('team_id', $id)->where('role', 'admin')->where('active', true)->get() as $admin) {
            foreach ($plans as $p) {
                $n += (int) Notice::tell($admin->id, "{$p->item->name} {$p->item->code}, ".lcfirst($p->name).': '.lcfirst($p->dueText($p->item->meter)), route('items.show', $p->item_id, false).'#kad-servis', "servis-{$p->id}-".today()->toDateString());
            }
            Alerts::service($admin, $plans);
        }
        foreach ($plans as $p) {
            $p->update(['told' => $p->stage($p->item->meter), 'told_on' => today()]);
        }
    }
    Outbox::withoutGlobalScope('team')->where('created_at', '<', now()->subDays(90))->delete();
    $this->info("$n notis dihantar.");
})->purpose('Ingatkan peminjam yang perlu pulangkan alat');

Artisan::command('alat:hantar', function () {
    $this->info(Alerts::flush().' mesej dihantar.');
})->purpose('Hantar WhatsApp dan e-mel yang menunggu');

Artisan::command('alat:wa-templat {--semak : Lihat status sahaja, jangan hantar apa-apa}', function () {
    $acc = config('services.whatsapp.account_id');
    if (! WhatsApp::ready() || ! $acc) {
        $this->error('Isi WHATSAPP_TOKEN, WHATSAPP_PHONE_ID dan WHATSAPP_ACCOUNT_ID dalam .env dulu.');

        return 1;
    }
    $lang = config('services.whatsapp.lang');
    $r = WhatsApp::http()->get("$acc/message_templates", ['fields' => 'name,language,status', 'limit' => 200]);
    if ($r->failed()) {
        $this->error(WhatsApp::problem($r)->getMessage());

        return 1;
    }
    $have = collect($r->json('data'))->where('language', $lang)->pluck('status', 'name');
    $bad = 0;
    foreach (WhatsApp::TEMPLATES as $kind => [$text, $example]) {
        $name = WhatsApp::template($kind);
        $state = $have[$name] ?? null;
        if (! $state && ! $this->option('semak')) {
            $r = WhatsApp::http()->post("$acc/message_templates", ['name' => $name, 'language' => $lang, 'category' => 'UTILITY',
                'components' => [['type' => 'BODY', 'text' => $text, 'example' => ['body_text' => [$example]]]]]);
            $bad += (int) $r->failed();
            $state = $r->failed() ? $r->json('error.error_user_msg') ?? $r->json('error.message') ?? 'gagal' : $r->json('status', 'PENDING');
        }
        $this->line(str_pad($name, 26).($state ?? 'belum dihantar'));
    }

    return $bad ? 1 : 0;
})->purpose('Hantar templat WhatsApp kepada Meta untuk kelulusan, dan lihat statusnya');

Schedule::command('alat:ingatkan')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('alat:hantar')->everyMinute()->withoutOverlapping(5);
