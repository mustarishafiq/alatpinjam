<?php

namespace App\Support;

use App\Mail\AlertMail;
use App\Models\Item;
use App\Models\Loan;
use App\Models\Outbox;
use App\Models\ServicePlan;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Peringatan di luar app. Mesej dimasukkan ke peti keluar dulu, kemudian dihantar,
 * supaya gangguan sementara boleh dicuba lagi dan setiap mesej ada rekod.
 */
class Alerts
{
    /** Minit sebelum cubaan seterusnya. */
    private const WAIT = [1, 5, 30, 120];

    /** Peringatan yang terlambat berjam-jam cuma mengelirukan. */
    private const STALE_HOURS = 6;

    public static function mailReady(): bool
    {
        return ! in_array(config('mail.default'), ['log', null, ''], true);
    }

    /** Saluran yang akan dipakai untuk orang ni. @return array<string, string> saluran => alamat */
    public static function routes(User $u): array
    {
        $to = [];
        if (! $u->active) {
            return $to;
        }
        if (WhatsApp::ready() && $u->wa_on && ($n = $u->waNumber()) && preg_match('/^\d{10,15}$/', $n)) {
            $to['wa'] = $n;
        }
        if (self::mailReady() && $u->mail_on && $u->email) {
            $to['mail'] = $u->email;
        }

        return $to;
    }

    /** @param Collection<int, Loan> $loans */
    public static function due(User $u, Collection $loans): void
    {
        $u->loadMissing('team');
        $rows = $loans->map(fn ($l) => [self::label($l->item), $l->dueText(), $l->isLate()])->all();
        $n = count($rows);
        self::push($u, 'pulang', 'pulang-'.today()->toDateString(), [$u->name, $u->team->name, self::list($rows)], [
            'subject' => $n === 1 ? "{$rows[0][0]}: ".lcfirst($rows[0][1]) : "$n alat perlu dipulangkan",
            'intro' => $n === 1 ? 'Alat ni perlu dipulangkan.' : 'Alat ni semua perlu dipulangkan.', 'rows' => $rows,
            'button' => 'Pulangkan alat', 'url' => $n === 1 ? route('items.show', $loans->first()->item_id) : route('home'),
        ]);
    }

    /** @param Collection<int, Loan> $loans */
    public static function late(User $admin, Collection $loans): void
    {
        $admin->loadMissing('team');
        $rows = $loans->map(fn ($l) => [self::label($l->item)." pada {$l->user->name}", $l->dueText(), true])->all();
        self::push($admin, 'lewat', 'lewat-'.today()->toDateString(), [$admin->name, $admin->team->name, self::list($rows)], [
            'subject' => count($rows).' alat lewat dipulangkan', 'intro' => 'Alat ni belum dipulangkan.', 'rows' => $rows,
            'button' => 'Lihat alat lewat', 'url' => route('items', ['status' => 'lewat']),
        ]);
    }

    /** @param Collection<int, ServicePlan> $plans */
    public static function service(User $admin, Collection $plans): void
    {
        $admin->loadMissing('team');
        $rows = $plans->map(fn ($p) => [self::label($p->item).' '.lcfirst($p->name), $p->dueText($p->item->meter), $p->stage($p->item->meter) === 'due'])->values()->all();
        $n = count($rows);
        self::push($admin, 'servis', 'servis-'.today()->toDateString(), [$admin->name, $admin->team->name, self::list($rows)], [
            'subject' => $n === 1 ? "{$plans->first()->item->name} perlu diservis" : "$n servis alat perlu dibuat",
            'intro' => 'Ini servis yang dah sampai masa atau dah dekat.', 'rows' => $rows,
            'button' => 'Lihat jadual servis', 'url' => $n === 1 ? route('items.show', $plans->first()->item_id) : route('service'),
        ]);
    }

    /** @return list<string> saluran yang dipakai */
    public static function ask(User $u, User $by, Loan $loan, Item $item): array
    {
        $name = self::label($item);
        $u->loadMissing('team');

        return self::push($u, 'minta', "minta-{$loan->id}-".today()->toDateString(), [$u->name, $by->name, $u->team->name, $name], [
            'subject' => "{$by->name} minta kau pulangkan {$item->name}", 'intro' => "{$by->name} perlukan alat ni.",
            'rows' => [[$name, $loan->dueText(), $loan->isLate()]], 'button' => 'Pulangkan alat', 'url' => route('items.show', $item->id),
        ]);
    }

    public static function ready(User $u, Item $item, ?string $dedupe = null): void
    {
        $item = $item->fresh(['openLoan', 'location']);
        $u->loadMissing('team');
        $name = self::label($item);
        self::push($u, 'sedia', $dedupe, [$u->name, $u->team->name, $name], [
            'subject' => "{$item->name} dah boleh diambil", 'intro' => 'Alat yang kau tunggu dah sedia.',
            'rows' => [[$name, $item->place(), false]], 'button' => 'Lihat alat', 'url' => route('items.show', $item->id),
        ]);
    }

    public static function test(User $u, string $channel): bool
    {
        return self::push($u, 'ujian', null, [$u->name, $u->team->name, 'Mesej ujian, abaikan'], [
            'subject' => 'Mesej ujian', 'intro' => 'E-mel peringatan dah berfungsi.', 'rows' => [], 'button' => 'Buka app', 'url' => route('home'),
        ], $channel) !== [];
    }

    private static function push(User $u, string $kind, ?string $dedupe, array $values, array $mail, ?string $only = null): array
    {
        $used = [];
        foreach (self::routes($u) as $ch => $to) {
            if ($only && $only !== $ch) {
                continue;
            }
            $now = now();
            $new = Outbox::withoutGlobalScope('team')->toBase()->insertOrIgnore([
                'team_id' => $u->team_id, 'user_id' => $u->id, 'channel' => $ch, 'kind' => $kind, 'to' => $to, 'dedupe' => $dedupe,
                'data' => json_encode($ch === 'wa' ? $values : $mail, JSON_THROW_ON_ERROR), 'status' => 'queued', 'next_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            if ($new) {
                $used[] = $ch;
            }
        }
        if ($used && (! app()->runningInConsole() || app()->runningUnitTests())) {
            // Hantar selepas skrin dipaparkan, supaya orang tak perlu tunggu Meta atau server e-mel.
            defer(fn () => self::flush(20, 20), 'alerts');
        }

        return $used;
    }

    /** Sehari sebelum, hari pulang, kemudian 1, 3, 7 hari lewat dan setiap minggu. Notis dalam app tetap setiap hari. */
    public static function remindToday(Loan $l): bool
    {
        $d = (int) today()->diffInDays($l->due_on, false);

        return in_array($d, [1, 0, -1, -3], true) || ($d < 0 && $d % 7 === 0);
    }

    /** Hantar yang menunggu. Selamat dijalankan serentak. */
    public static function flush(int $max = 500, int $seconds = 50): int
    {
        $end = microtime(true) + $seconds;
        $all = fn () => Outbox::withoutGlobalScope('team');
        // Proses terhenti separuh jalan. Tak pasti sampai atau tidak, jadi jangan ulang.
        $all()->where('status', 'sending')->where('updated_at', '<', now()->subMinutes(10))->update(['status' => 'failed', 'error' => 'Terhenti separuh jalan. Tak pasti sama ada mesej sampai.']);
        $all()->where('status', 'queued')->where('created_at', '<', now()->subHours(self::STALE_HOURS))->update(['status' => 'failed', 'error' => 'Terlalu lewat untuk dihantar.']);
        $sent = 0;
        foreach ($all()->where('status', 'queued')->where('next_at', '<=', now())->orderBy('id')->limit($max)->pluck('id') as $id) {
            if (microtime(true) > $end) {
                break;
            }
            // Siapa yang berjaya tukar status, dialah yang hantar.
            if (! $all()->whereKey($id)->where('status', 'queued')->update(['status' => 'sending', 'updated_at' => now()])) {
                continue;
            }
            $sent += (int) self::deliver($all()->with(['user', 'user.team'])->find($id));
        }

        return $sent;
    }

    private static function deliver(Outbox $m): bool
    {
        try {
            if ((self::routes($m->user)[$m->channel] ?? null) !== $m->to) {
                throw new SendFailed('Penerima dah tutup peringatan ni atau tukar alamat.');
            }
            $id = $m->channel === 'wa' ? WhatsApp::send($m->to, $m->kind === 'ujian' ? 'sedia' : $m->kind, $m->data, "ap-{$m->id}") : self::mail($m);
            // Webhook "sampai" kadang tiba dulu. Jangan undurkan statusnya.
            Outbox::withoutGlobalScope('team')->whereKey($m->id)->update(['external_id' => $id, 'error' => null, 'attempts' => $m->attempts + 1]);
            Outbox::withoutGlobalScope('team')->whereKey($m->id)->where('status', 'sending')->update(['status' => 'sent']);

            return true;
        } catch (SendFailed $e) {
            $again = $e->retry && isset(self::WAIT[$m->attempts]);
            $m->update(['status' => $again ? 'queued' : 'failed', 'error' => Str::limit($e->getMessage(), 250), 'attempts' => $m->attempts + 1,
                'next_at' => $again ? now()->addMinutes(self::WAIT[$m->attempts]) : null]);
        } catch (\Throwable $e) {
            report($e);
            $m->update(['status' => 'failed', 'error' => 'Ralat dalam sistem. Lihat log server.', 'attempts' => $m->attempts + 1]);
        }

        return false;
    }

    private static function mail(Outbox $m): ?string
    {
        try {
            return Mail::to($m->to)->send(new AlertMail($m->user, $m->data))?->getMessageId();
        } catch (TransportExceptionInterface $e) {
            // SMTP 5xx ialah penolakan tetap, contohnya alamat tak wujud.
            $code = (int) $e->getCode();
            throw new SendFailed($code >= 500 && $code < 600 ? "Server e-mel tolak alamat atau tetapan ni (kod $code)." : 'Server e-mel tak dapat dihubungi.', ! ($code >= 500 && $code < 600));
        }
    }

    private static function label(Item $i): string
    {
        return "{$i->name} {$i->code}";
    }

    private static function list(array $rows): string
    {
        $t = implode(', ', array_map(fn ($r) => "{$r[0]} ({$r[1]})", array_slice($rows, 0, 5)));

        return count($rows) > 5 ? $t.' dan '.(count($rows) - 5).' lagi' : $t;
    }
}
