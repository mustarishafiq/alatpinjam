<?php

namespace App\Http\Controllers;

use App\Models\Outbox;
use App\Models\User;
use App\Support\Alerts;
use App\Support\WhatsApp;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    /** Urutan status, supaya webhook yang tiba tak ikut giliran tak mengundurkannya. */
    private const RANK = ['queued' => 0, 'sending' => 0, 'sent' => 1, 'delivered' => 2, 'read' => 3];

    public function index(Request $r)
    {
        $month = Outbox::where('created_at', '>=', now()->startOfMonth())->toBase()->selectRaw('channel, status, count(*) as n')->groupBy('channel', 'status')->get();
        $count = fn ($ch, $bad) => (int) $month->where('channel', $ch)->filter(fn ($x) => $bad ? $x->status === 'failed' : in_array($x->status, ['sent', 'delivered', 'read'], true))->sum('n');
        $people = User::ours()->where('active', true)->get();
        $me = $r->user();

        return view('alerts', [
            'ways' => [
                ['wa', 'WhatsApp', 'wa', WhatsApp::ready(), $people->filter(fn ($u) => $u->wa_on && $u->phone)->count(), $count('wa', false), $count('wa', true), $me->wa_on && $me->phone],
                ['mail', __('E-mail'), 'mel', Alerts::mailReady(), $people->filter(fn ($u) => $u->mail_on && $u->email)->count(), $count('mail', false), $count('mail', true), $me->mail_on],
            ],
            'total' => $people->count(), 'list' => Outbox::with('user')->latest('id')->simplePaginate(30),
        ]);
    }

    public function test(Request $r)
    {
        $ch = $r->validate(['channel' => 'required|in:wa,mail'])['channel'];

        return Alerts::test($r->user(), $ch) ? back()->with('ok', __('The test message is on its way to you. Reload this page to see its status.'))
            : back()->withErrors(['alat' => __('Turn on these reminders in your Account first, and check that the number or e-mail is right.')]);
    }

    public function stop(Request $r, int $id)
    {
        $u = User::find($id);
        abort_unless($u && hash_equals(substr(hash('sha256', (string) $u->email), 0, 16), (string) $r->query('k')), 404);
        // GET cuma bertanya, sebab pengimbas e-mel suka buka semua pautan.
        if ($r->isMethod('post')) {
            $u->update(['mail_on' => false]);
        }

        return view('mail.stop', ['done' => $r->isMethod('post')]);
    }

    public function verify(Request $r)
    {
        $want = (string) config('services.whatsapp.verify_token');
        abort_unless($want !== '' && $r->query('hub_mode') === 'subscribe' && hash_equals($want, (string) $r->query('hub_verify_token')), 403);

        return response((string) $r->query('hub_challenge'))->header('Content-Type', 'text/plain');
    }

    public function hook(Request $r)
    {
        $secret = (string) config('services.whatsapp.app_secret');
        $sign = 'sha256='.hash_hmac('sha256', $r->getContent(), $secret);
        abort_unless($secret !== '' && hash_equals($sign, (string) $r->header('X-Hub-Signature-256')), 403);

        foreach ((array) $r->json('entry') as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $c) {
                $v = $c['value'] ?? [];
                if (($v['metadata']['phone_number_id'] ?? null) !== (string) config('services.whatsapp.phone_id')) {
                    continue;
                }
                array_map($this->status(...), (array) ($v['statuses'] ?? []));
                array_map($this->reply(...), (array) ($v['messages'] ?? []));
            }
        }

        return response('ok');
    }

    private function status(array $s): void
    {
        $q = Outbox::withoutGlobalScope('team')->where('channel', 'wa');
        $m = (clone $q)->where('external_id', (string) ($s['id'] ?? ''))->first();
        // Status kadang tiba sebelum nombor rujukan Meta sempat disimpan.
        if (! $m && preg_match('/^ap-(\d+)$/', (string) ($s['biz_opaque_callback_data'] ?? ''), $x)) {
            $m = $q->whereNull('external_id')->find((int) $x[1]);
        }
        $new = $s['status'] ?? '';
        if (! $m) {
            return;
        }
        if ($new === 'failed') {
            if ((self::RANK[$m->status] ?? 9) < 2) {
                $e = $s['errors'][0] ?? [];
                $m->update(['status' => 'failed', 'error' => WhatsApp::why((int) ($e['code'] ?? 0), $e['title'] ?? null)]);
            }
        } elseif (isset(self::RANK[$new]) && self::RANK[$new] > (self::RANK[$m->status] ?? 0)) {
            $m->update(['status' => $new, 'error' => null]);
        }
    }

    /** Satu nombor dipakai untuk semua syarikat, jadi STOP terpakai pada setiap akaun dengan nombor tu. */
    private function reply(array $m): void
    {
        $from = (string) ($m['from'] ?? '');
        $word = mb_strtolower(trim((string) ($m['text']['body'] ?? $m['button']['text'] ?? ''), " .!\n\t"));
        $stop = in_array($word, ['berhenti', 'henti', 'stop', 'unsubscribe'], true);
        if ($from === '' || (! $stop && ! in_array($word, ['mula', 'start'], true))) {
            return;
        }
        $ids = Outbox::withoutGlobalScope('team')->where('channel', 'wa')->where('to', $from)->distinct()->pluck('user_id');
        foreach (User::whereKey($ids)->get()->filter(fn ($u) => $u->waNumber() === $from) as $u) {
            if ($stop) {
                $u->update(['wa_on' => false, 'wa_stopped_at' => now()]);
            } elseif ($u->wa_stopped_at) {
                $u->update(['wa_on' => true, 'wa_stopped_at' => null]);
            }
        }
    }
}
