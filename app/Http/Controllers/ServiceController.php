<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ServiceLog;
use App\Models\ServicePlan;
use App\Support\Photos;
use App\Support\ToolDesk;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ServiceController extends Controller
{
    private const HOURS = 'nullable|integer|min:0|max:9999999';

    public function __construct(private ToolDesk $desk) {}

    public function index()
    {
        $plans = ServicePlan::with(['item.openLoan', 'item.location'])->whereHas('item', fn ($q) => $q->inUse())
            ->orderByRaw('case when due_on is null then 1 else 0 end')->orderBy('due_on')->orderBy('id')->get()
            ->groupBy(fn ($p) => $p->stage($p->item->meter) ?? 'later');

        return view('service', [
            'groups' => ['due' => 'Perlu servis sekarang', 'soon' => 'Dah dekat', 'later' => 'Akan datang'], 'plans' => $plans,
            'cost' => ServiceLog::whereDate('done_on', '>=', today()->startOfYear())->sum('cost'),
            'logs' => ServiceLog::with('item.openLoan')->latest('done_on')->latest('id')->simplePaginate(20),
        ]);
    }

    public function plan(Request $r, Item $item)
    {
        [$d, $on, $hours] = $this->planInput($r, $item);
        $items = $r->boolean('all') ? Item::inUse()->where('name', $item->name)->get() : collect([$item]);
        DB::transaction(function () use ($items, $item, $d, $on, $hours) {
            foreach ($items as $i) {
                // Setiap unit ada meter sendiri, jadi bacaan yang ditaip hanya untuk unit yang dibuka.
                $at = $i->is($item) ? $hours : ($i->meter ?? $hours);
                (new ServicePlan($d + ['item_id' => $i->id]))->startFrom($on, $d['every_hours'] ? $at : null)->save();
                if ($d['every_hours'] && ($i->meter ?? -1) < $at) {
                    $i->update(['meter' => $at]);
                }
            }
        });

        return redirect()->to(route('items.show', $item).'#kad-servis')->with('ok', $items->count() > 1 ? "Jadual dah ditambah untuk {$items->count()} {$item->name}." : 'Jadual servis dah ditambah.');
    }

    public function savePlan(Request $r, ServicePlan $plan)
    {
        $item = $plan->item;
        [$d, $on, $hours] = $this->planInput($r, $item);
        $plan->fill($d)->startFrom($on, $d['every_hours'] ? $hours : null)->save();
        if ($d['every_hours'] && ($item->meter ?? -1) < $hours) {
            $item->update(['meter' => $hours]);
        }

        return redirect()->to(route('items.show', $item).'#kad-servis')->with('ok', 'Jadual servis dah dikemas kini.');
    }

    public function dropPlan(ServicePlan $plan)
    {
        $plan->delete();

        return redirect()->to(route('items.show', $plan->item_id).'#kad-servis')->with('ok', 'Jadual dah dibuang. Rekod servis lama masih ada.');
    }

    public function record(Request $r, Item $item)
    {
        $d = $r->validate([
            'plans' => 'nullable|array|max:50', 'plans.*' => 'integer', 'other' => 'nullable|string|max:120',
            'done_on' => 'required|date_format:Y-m-d|before_or_equal:today|after:1990-01-01', 'hours' => self::HOURS,
            'cost' => 'nullable|numeric|min:0|max:9999999', 'vendor' => 'nullable|string|max:80', 'note' => 'nullable|string|max:500', 'photo' => Photos::RULES,
        ], ['done_on.before_or_equal' => 'Tarikh servis tak boleh selepas hari ini.']);
        $d['photo'] = Photos::store($r->file('photo'));
        $this->desk->service($item, $r->user(), $d, $r->boolean('ready'));

        return redirect()->to(route('items.show', $item).'#kad-servis')->with('ok', "Servis {$item->name} dah direkod.");
    }

    public function dropLog(ServiceLog $log)
    {
        $log->delete();
        Photos::drop($log->photo);

        return back()->with('ok', 'Rekod servis dah dipadam. Semak tarikh servis terakhir dalam jadual.');
    }

    /** Admin boleh betulkan bacaan yang tersalah taip, ke atas atau ke bawah. */
    public function meter(Request $r, Item $item)
    {
        $item->update($r->validate(['meter' => 'required|integer|min:0|max:9999999']));

        return redirect()->to(route('items.show', $item).'#kad-servis')->with('ok', 'Meter jam dah dikemas kini.');
    }

    public function csv()
    {
        return HomeController::sheet('servis', ['Tarikh', 'Kod', 'Alat', 'Kerja', 'Meter (jam)', 'Kos (RM)', 'Dibuat oleh', 'Nota', 'Direkod oleh'],
            ServiceLog::with(['item', 'user'])->lazyById(500)->map(fn ($l) => [
                $l->done_on->format('Y-m-d'), $l->item->code, $l->item->name, $l->work, $l->hours, $l->cost, $l->vendor, $l->note, $l->user->name,
            ]));
    }

    /** @return array{0: array, 1: Carbon, 2: ?int} */
    private function planInput(Request $r, Item $item): array
    {
        $d = $r->validate([
            'name' => 'required|string|max:80', 'every' => 'nullable|required_without:every_hours|integer|min:1|max:999',
            'unit' => ['required', Rule::in(array_keys(ServicePlan::UNITS))], 'every_hours' => 'nullable|integer|min:1|max:99999',
            'last_on' => 'required|date_format:Y-m-d|before_or_equal:today|after:1990-01-01', 'last_hours' => self::HOURS,
        ], ['every.required_without' => 'Isi berapa kerap perlu diservis, ikut masa atau ikut jam.', 'last_on.before_or_equal' => 'Tarikh servis terakhir tak boleh selepas hari ini.']);
        $hours = isset($d['last_hours']) ? (int) $d['last_hours'] : $item->meter;
        if (! empty($d['every_hours']) && $hours === null) {
            throw ValidationException::withMessages(['last_hours' => 'Isi bacaan meter jam, supaya servis seterusnya boleh dikira.']);
        }

        return [['name' => $d['name'], 'every' => isset($d['every']) ? (int) $d['every'] : null, 'unit' => $d['unit'],
            'every_hours' => isset($d['every_hours']) ? (int) $d['every_hours'] : null, 'block' => $r->boolean('block')], Carbon::parse($d['last_on']), $hours];
    }
}
