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
    /** Templat yang perlu diluluskan Meta. Nombor dalam {{ }} ialah susunan nilai dalam Alerts. */
    public const TEMPLATES = [
        'pulang' => ["Hai {{1}}, ini peringatan pulang alat daripada {{2}}.\n\n{{3}}.\n\nBalas BERHENTI kalau tak mahu terima peringatan lagi.", ['Ali', 'Bengkel Jaya', 'Hammer HMR-001 (Pulang esok)']],
        'lewat' => ["Hai {{1}}, ada alat {{2}} yang lewat dipulangkan.\n\n{{3}}.\n\nBuka app untuk lihat lokasi terakhir. Balas BERHENTI kalau tak mahu terima peringatan lagi.", ['Farid', 'Bengkel Jaya', 'Hammer HMR-001 pada Ali (Lewat 2 hari)']],
        'minta' => ["Hai {{1}}, {{2}} dari {{3}} minta kau pulangkan alat ini: {{4}}.\n\nBalas BERHENTI kalau tak mahu terima peringatan lagi.", ['Ali', 'Farid', 'Bengkel Jaya', 'Hammer HMR-001']],
        'servis' => ["Hai {{1}}, ada alat {{2}} yang perlu diservis.\n\n{{3}}.\n\nBuka app untuk rekod servis. Balas BERHENTI kalau tak mahu terima peringatan lagi.", ['Farid', 'Bengkel Jaya', 'Genset GEN-001 tukar minyak (Servis esok)']],
        'sedia' => ["Hai {{1}}, alat yang kau tunggu di {{2}} dah sedia: {{3}}.\n\nBalas BERHENTI kalau tak mahu terima peringatan lagi.", ['Ali', 'Bengkel Jaya', 'Hammer HMR-001']],
    ];

    /** Had kadar atau gangguan sementara di pihak Meta. */
    private const RETRY = [1, 2, 4, 80007, 130429, 131000, 131016, 131056, 133004];

    private const WHY = [
        10 => 'Token tiada kebenaran whatsapp_business_messaging.', 190 => 'Token WhatsApp dah tamat atau tak sah.', 368 => 'Akaun WhatsApp disekat Meta.',
        131026 => 'Nombor ni tak boleh terima mesej, mungkin tiada WhatsApp.', 131030 => 'Nombor ni belum ada dalam senarai ujian Meta.',
        131031 => 'Akaun WhatsApp dikunci Meta.', 131042 => 'Ada masalah bayaran pada akaun Meta.', 131049 => 'Meta tahan mesej ni supaya penerima tak terlalu banyak mesej.',
        131050 => 'Penerima dah berhenti menerima mesej.', 132000 => 'Bilangan nilai dalam templat tak sama.', 132001 => 'Templat belum wujud atau belum diluluskan.',
        132015 => 'Templat dihentikan sementara oleh Meta.', 132016 => 'Templat dah ditutup oleh Meta.', 133010 => 'Nombor WhatsApp belum didaftarkan.',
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
    public static function send(string $to, string $kind, array $values, string $ref): string
    {
        try {
            $r = self::http()->post(config('services.whatsapp.phone_id').'/messages', [
                'messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $to, 'type' => 'template',
                'template' => [
                    'name' => self::template($kind), 'language' => ['code' => config('services.whatsapp.lang')],
                    'components' => [['type' => 'body', 'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => self::value($v)], $values)]],
                ],
                'biz_opaque_callback_data' => $ref,
            ]);
        } catch (ConnectionException $e) {
            // cURL 6 dan 7: tak sempat sambung langsung. Selain tu mesej mungkin dah diterima, jadi jangan hantar dua kali.
            $never = (bool) preg_match('/cURL error [67]:/', $e->getMessage());
            throw new SendFailed($never ? 'Tak dapat sambung ke Meta.' : 'Sambungan terputus. Tak pasti sama ada mesej sampai.', $never);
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
        return Str::limit((self::WHY[$code] ?? 'Meta tolak mesej ni'.($title ? ": $title" : '.')).($code ? " (kod $code)" : ''), 250);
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
