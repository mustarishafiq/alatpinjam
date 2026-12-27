<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** WhatsApp Cloud API rasmi Meta. Di luar 24 jam perbualan, hanya templat yang diluluskan boleh dihantar. */
class WhatsApp
{
    /** Templat yang perlu diluluskan Meta, dalam setiap bahasa. Nombor dalam {{ }} ialah susunan nilai dalam Alerts. */
    public const TEMPLATES = [
        'en' => [
            'pulang' => ["Hi {{1}}, this is a return reminder from {{2}}.\n\n{{3}}.\n\nReply STOP if you do not want these reminders.", ['Ali', 'Jaya Workshop', 'Hammer HMR-001 (Due tomorrow)']],
            'lewat' => ["Hi {{1}}, some tools at {{2}} are overdue.\n\n{{3}}.\n\nOpen the app to see their last location. Reply STOP if you do not want these reminders.", ['Farid', 'Jaya Workshop', 'Hammer HMR-001 with Ali (2 days late)']],
            'minta' => ["Hi {{1}}, {{2}} from {{3}} asked you to return this tool: {{4}}.\n\nReply STOP if you do not want these reminders.", ['Ali', 'Farid', 'Jaya Workshop', 'Hammer HMR-001']],
            'servis' => ["Hi {{1}}, some tools at {{2}} need service.\n\n{{3}}.\n\nOpen the app to record the service. Reply STOP if you do not want these reminders.", ['Farid', 'Jaya Workshop', 'Generator GEN-001 oil change (Service due tomorrow)']],
            'sedia' => ["Hi {{1}}, the tool you were waiting for at {{2}} is ready: {{3}}.\n\nReply STOP if you do not want these reminders.", ['Ali', 'Jaya Workshop', 'Hammer HMR-001']],
        ],
        'ms' => [
            'pulang' => ["Hai {{1}}, ini peringatan pulang alat daripada {{2}}.\n\n{{3}}.\n\nBalas BERHENTI kalau tak mahu terima peringatan lagi.", ['Ali', 'Bengkel Jaya', 'Hammer HMR-001 (Pulang esok)']],
            'lewat' => ["Hai {{1}}, ada alat {{2}} yang lewat dipulangkan.\n\n{{3}}.\n\nBuka app untuk lihat lokasi terakhir. Balas BERHENTI kalau tak mahu terima peringatan lagi.", ['Farid', 'Bengkel Jaya', 'Hammer HMR-001 pada Ali (Lewat 2 hari)']],
            'minta' => ["Hai {{1}}, {{2}} dari {{3}} minta kau pulangkan alat ini: {{4}}.\n\nBalas BERHENTI kalau tak mahu terima peringatan lagi.", ['Ali', 'Farid', 'Bengkel Jaya', 'Hammer HMR-001']],
            'servis' => ["Hai {{1}}, ada alat {{2}} yang perlu diservis.\n\n{{3}}.\n\nBuka app untuk rekod servis. Balas BERHENTI kalau tak mahu terima peringatan lagi.", ['Farid', 'Bengkel Jaya', 'Genset GEN-001 tukar minyak (Servis esok)']],
            'sedia' => ["Hai {{1}}, alat yang kau tunggu di {{2}} dah sedia: {{3}}.\n\nBalas BERHENTI kalau tak mahu terima peringatan lagi.", ['Ali', 'Bengkel Jaya', 'Hammer HMR-001']],
        ],
    ];

    /** Had kadar atau gangguan sementara di pihak Meta. */
    private const RETRY = [1, 2, 4, 80007, 130429, 131000, 131016, 131056, 133004];

    private const WHY = [
        10 => 'The token lacks the whatsapp_business_messaging permission.', 190 => 'The WhatsApp token has expired or is invalid.', 368 => 'The WhatsApp account is blocked by Meta.',
        131026 => 'This number cannot receive messages. It may not have WhatsApp.', 131030 => 'This number is not in the Meta test list yet.',
        131031 => 'The WhatsApp account is locked by Meta.', 131042 => 'There is a payment problem on the Meta account.', 131049 => 'Meta held this message back so the receiver does not get too many.',
        131050 => 'The receiver has stopped receiving messages.', 132000 => 'The number of template values does not match.', 132001 => 'The template does not exist or is not approved yet.',
        132015 => 'The template is paused by Meta.', 132016 => 'The template was disabled by Meta.', 133010 => 'The WhatsApp number is not registered yet.',
    ];

    public static function ready(): bool
    {
        return filled(config('services.whatsapp.token')) && filled(config('services.whatsapp.phone_id'));
    }

    public static function template(string $kind): string
    {
        return config('services.whatsapp.prefix').$kind;
    }

    /** @param list<string> $values */
    public static function send(string $to, string $kind, string $lang, array $values, string $ref): string
    {
        try {
            $r = self::http()->post(config('services.whatsapp.phone_id').'/messages', [
                'messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $to, 'type' => 'template',
                'template' => [
                    'name' => self::template($kind), 'language' => ['code' => $lang],
                    'components' => [['type' => 'body', 'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => self::value($v)], $values)]],
                ],
                'biz_opaque_callback_data' => $ref,
            ]);
        } catch (ConnectionException $e) {
            // cURL 6 dan 7: tak sempat sambung langsung. Selain tu mesej mungkin dah diterima, jadi jangan hantar dua kali.
            $never = (bool) preg_match('/cURL error [67]:/', $e->getMessage());
            throw new SendFailed($never ? 'Could not connect to Meta.' : 'The connection dropped. It is not clear whether the message arrived.', $never);
        }
        if ($r->failed() || ! ($id = $r->json('messages.0.id'))) {
            throw self::problem($r);
        }

        return (string) $id;
    }

    public static function http(): PendingRequest
    {
        return Http::baseUrl('https://graph.facebook.com/'.config('services.whatsapp.version'))
            ->withToken((string) config('services.whatsapp.token'))->acceptJson()->asJson()->connectTimeout(5)->timeout(15);
    }

    public static function why(int $code, ?string $title = null): string
    {
        return Str::limit((self::WHY[$code] ?? 'Meta rejected this message'.($title ? ": $title" : '.')).($code ? " (code $code)" : ''), 250);
    }

    public static function problem(Response $r): SendFailed
    {
        $code = (int) $r->json('error.code');

        return new SendFailed(self::why($code, $r->json('error.message')), in_array($code, self::RETRY, true) || ($code === 0 && $r->serverError()) || $r->status() === 429);
    }

    /** Meta tolak nilai kosong, baris baru, tab dan jarak berganda. */
    private static function value(string $v): string
    {
        return Str::limit(Str::squish($v), 600) ?: '-';
    }
}
