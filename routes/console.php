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
            $n += (int) Notice::tell($l->user, fn () => "{$l->item->name}: ".lcfirst($l->dueText()), $url, $key);
            if (Alerts::remindToday($l)) {
                $people[$l->user_id] = true;
                if ($l->isLate()) {
                    $teams[$l->team_id] = true;
                }
            }
            if ($l->isLate()) {
                foreach (User::where('team_id', $l->team_id)->where('role', 'admin')->where('active', true)->where('id', '!=', $l->user_id)->get() as $admin) {
                    $n += (int) Notice::tell($admin, fn () => __(':user has not returned :item', ['user' => $l->user->name, 'item' => $l->item->name]), $url, $key);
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
                $n += (int) Notice::tell($admin, fn () => "{$p->item->name} {$p->item->code}, ".lcfirst($p->name).': '.lcfirst($p->dueText($p->item->meter)), route('items.show', $p->item_id, false).'#service-card', "servis-{$p->id}-".today()->toDateString());
            }
            Alerts::service($admin, $plans);
        }
        foreach ($plans as $p) {
            $p->update(['told' => $p->stage($p->item->meter), 'told_on' => today()]);
        }
    }
    Outbox::withoutGlobalScope('team')->where('created_at', '<', now()->subDays(90))->delete();
    $this->info("$n notices sent.");
})->purpose('Remind borrowers to return their tools');

Artisan::command('alat:hantar', function () {
    $this->info(Alerts::flush().' messages sent.');
})->purpose('Send waiting WhatsApp messages and e-mails');

Artisan::command('alat:wa-templat {--semak : Only show their status, do not send anything}', function () {
    $acc = config('services.whatsapp.account_id');
    if (! WhatsApp::ready() || ! $acc) {
        $this->error('Fill in WHATSAPP_TOKEN, WHATSAPP_PHONE_ID and WHATSAPP_ACCOUNT_ID in .env first.');

        return 1;
    }
    $r = WhatsApp::http()->get("$acc/message_templates", ['fields' => 'name,language,status', 'limit' => 200]);
    if ($r->failed()) {
        $this->error(WhatsApp::problem($r)->getMessage());

        return 1;
    }
    $have = collect($r->json('data'))->mapWithKeys(fn ($t) => ["{$t['name']} {$t['language']}" => $t['status']]);
    $bad = 0;
    foreach (WhatsApp::TEMPLATES as $lang => $list) {
        foreach ($list as $kind => [$text, $example]) {
            $name = WhatsApp::template($kind);
            $state = $have["$name $lang"] ?? null;
            if (! $state && ! $this->option('semak')) {
                $r = WhatsApp::http()->post("$acc/message_templates", ['name' => $name, 'language' => $lang, 'category' => 'UTILITY',
                    'components' => [['type' => 'BODY', 'text' => $text, 'example' => ['body_text' => [$example]]]]]);
                $bad += (int) $r->failed();
                $state = $r->failed() ? $r->json('error.error_user_msg') ?? $r->json('error.message') ?? 'failed' : $r->json('status', 'PENDING');
            }
            $this->line(str_pad("$name ($lang)", 32).($state ?? 'not sent yet'));
        }
    }

    return $bad ? 1 : 0;
})->purpose('Send the WhatsApp templates to Meta for approval, and show their status');

Schedule::command('alat:ingatkan')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('alat:hantar')->everyMinute()->withoutOverlapping(5);
