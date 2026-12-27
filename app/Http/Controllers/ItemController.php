<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Kit;
use App\Models\Location;
use App\Models\Tag;
use App\Models\User;
use App\Models\Wait;
use App\Support\Photos;
use App\Support\ToolDesk;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ItemController extends Controller
{
    public const STATES = ['' => 'All', 'available' => 'Available', 'on-loan' => 'On loan', 'late' => 'Late', 'repair' => 'In repair', 'service' => 'Needs service', 'lost' => 'Lost'];

    public function index(Request $r)
    {
        $state = is_string($r->query('status')) ? $r->query('status') : '';
        if (in_array($r->query('view'), ['cards', 'list'], true)) {
            session(['tools_view' => $r->query('view')]);
        }
        $place = $r->query('place') ? Location::find((int) $r->query('place')) : null;
        $from = fn (string $s) => self::filter(Item::query(), $s)->when($place, fn ($q) => $q->where('location_id', $place->id));

        return view('items.index', [
            'items' => $from($state)->with(['openLoan.user', 'location'])->search($r->query('search'))->orderBy('name')->orderBy('code')->paginate(30)->appends($r->except('view', 'page')),
            'counts' => $r->query('search') ? [] : collect(self::STATES)->map(fn ($n, $s) => $from((string) $s)->count())->all(),
            'state' => $state, 'place' => $place, 'kits' => Kit::with('items')->orderBy('name')->get(), 'cards' => session('tools_view', 'cards') === 'cards',
        ]);
    }

    private static function filter(Builder $q, string $state): Builder
    {
        match ($state) {
            'available' => $q->free(),
            'on-loan' => $q->whereHas('openLoan'),
            'late' => $q->whereHas('openLoan', fn ($q) => $q->late()),
            'repair' => $q->where('status', 'repair'),
            'lost' => $q->inUse()->whereNotNull('lost_at'),
            'service' => $q->inUse()->whereHas('plans', fn ($q) => $q->where(fn ($q) => $q->whereDate('service_plans.due_on', '<=', today())->orWhereColumn('service_plans.due_hours', '<=', 'items.meter'))),
            'retired' => $q->where('status', 'retired'),
            default => $q->inUse(),
        };

        return $q;
    }

    public function show(Request $r, Item $item)
    {
        $item->load(['openLoan.user', 'openLoan.location', 'location', 'home', 'tags', 'bookings.user', 'bookings.kit', 'plans', 'kits']);

        return view('items.show', [
            'item' => $item, 'loan' => $item->openLoan,
            'history' => $item->activities()->with(['item', 'user', 'from', 'by', 'location'])->limit(30)->get(),
            'logs' => $item->serviceLogs()->limit(10)->get(), 'spent' => $r->user()->isAdmin() ? (float) $item->serviceLogs()->sum('cost') : 0,
            'same' => $r->user()->isAdmin() ? Item::inUse()->where('name', $item->name)->count() : 1,
            'places' => Location::orderBy('name')->get(),
            'people' => $r->user()->isAdmin() ? User::ours()->where('active', true)->orderBy('name')->get() : collect(),
            'waiting' => Wait::where('item_id', $item->id)->where('user_id', $r->user()->id)->exists(),
            'qr' => $r->user()->isAdmin() && ($t = $item->tags->firstWhere('ours', true)) ? self::qr($t->url()) : null,
        ]);
    }

    public function create()
    {
        return view('items.form', ['item' => new Item(['status' => 'ready']), 'places' => Location::orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $d = $this->input($r);
        $n = (int) ($r->validate(['count' => 'nullable|integer|min:1|max:50'])['count'] ?? 1);
        $d['photo'] = Photos::store($r->file('photo'));
        $item = DB::transaction(function () use ($d, $n) {
            $first = null;
            for ($k = 0; $k < $n; $k++) {
                $code = $k === 0 && $d['code'] ? $d['code'] : Item::nextCode($d['name']);
                $i = Item::create(['code' => $code, 'location_id' => $d['home_id'], 'seen_at' => now()] + $d);
                $i->tags()->create(['value' => Tag::freshValue()]);
                $first ??= $i;
            }

            return $first;
        });

        return $n > 1
            ? redirect()->route('items', ['search' => $d['name']])->with('ok', __(':n :d added.', ['n' => $n, 'd' => $d['name']]))
            : redirect()->route('items.show', $item)->with('ok', __(':item added.', ['item' => $item->name]));
    }

    public function edit(Item $item)
    {
        return view('items.form', ['item' => $item->load('openLoan'), 'places' => Location::orderBy('name')->get()]);
    }

    public function update(Request $r, Item $item)
    {
        $d = $this->input($r, $item);
        $d['code'] = $d['code'] ?: $item->code;
        $retire = $r->boolean('retire');
        if ($retire && $item->openLoan()->exists()) {
            return back()->withInput()->withErrors(['alat' => __('This tool is still on loan. Return it before retiring it.')]);
        }
        $d['status'] = $retire ? 'retired' : ($item->status === 'retired' ? 'ready' : $item->status);
        if ($new = Photos::store($r->file('photo'))) {
            // Beberapa alat yang ditambah serentak boleh berkongsi gambar yang sama.
            if (! Item::where('photo', $item->photo)->where('id', '!=', $item->id)->exists()) {
                Photos::drop($item->photo);
            }
            $d['photo'] = $new;
        }
        $item->update($d);
        if ($retire) {
            $item->bookings()->update(['status' => 'cancelled']);
        }

        return redirect()->route('items.show', $item)->with('ok', __('Saved.'));
    }

    public function scan(Request $r)
    {
        $v = self::clean($r->query('q'));
        if ($v !== '' && ($item = self::find($v))) {
            return redirect()->route('items.show', $item);
        }
        if ($v !== '' && ($kit = Kit::where('tag', $v)->first())) {
            return redirect()->route('kits.show', $kit);
        }

        return view('scan', ['q' => $v, 'items' => $v !== '' && $r->user()->isAdmin() ? Item::inUse()->orderBy('name')->orderBy('code')->get() : collect()]);
    }

    public function tag(string $value)
    {
        return redirect()->route('scan', ['q' => $value]);
    }

    /** Ganti tag yang hilang. Tag lama terus mati, kod dan sejarah alat kekal. */
    public function newTag(Item $item)
    {
        DB::transaction(function () use ($item) {
            $item->tags()->where('ours', true)->delete();
            $item->tags()->create(['value' => Tag::freshValue()]);
        });

        return back()->with('ok', __('The new tag is ready. The old one no longer works.'));
    }

    public function pair(Request $r)
    {
        $d = $r->validate(['value' => 'required|string|max:120', 'item_id' => 'required|integer']);
        $item = Item::findOrFail($d['item_id']);
        $value = self::clean($d['value']);
        if ($value === '' || self::find($value) || Kit::where('tag', $value)->exists()) {
            return back()->withErrors(['alat' => __('This tag is already used by another tool.')]);
        }
        $item->tags()->create(['value' => $value, 'ours' => false]);

        return redirect()->route('items.show', $item)->with('ok', __('Tag paired with :item.', ['item' => $item->name]));
    }

    public function labels(Request $r)
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $r->query('id'))));
        $items = Item::inUse()->with('tags')->when($ids, fn ($q) => $q->whereIn('id', $ids))->orderBy('code')->limit(300)->get();

        return view('items.labels', ['labels' => $items->map(fn ($i) => ['code' => $i->code, 'name' => $i->name, 'qr' => ($t = $i->tags->firstWhere('ours', true)) ? self::qr($t->url()) : null])]);
    }

    /** Terima URL tag, nilai barkod, atau kod ukiran. */
    public static function clean(mixed $v): string
    {
        $v = trim(is_string($v) ? $v : '');
        if (preg_match('#/t/([^/?\#]+)#', $v, $m)) {
            $v = urldecode($m[1]);
        }

        return Str::limit($v, 120, '');
    }

    public static function find(string $v): ?Item
    {
        return Tag::with('item')->where('value', $v)->first()?->item ?? Item::where('code', Str::upper($v))->first();
    }

    public static function qr(string $text): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(180, 0), new SvgImageBackEnd)))->writeString($text);

        return substr($svg, strpos($svg, '<svg'));
    }

    private function input(Request $r, ?Item $item = null): array
    {
        $r->merge(['code' => Str::upper(trim((string) $r->input('code')))]);
        $d = $r->validate([
            'name' => 'required|string|max:80',
            'code' => ['nullable', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9.\-]*$/', Rule::unique('items')->where('team_id', $r->user()->team_id)->ignore($item?->id)],
            'icon' => ['nullable', Rule::in(array_keys(Item::ICONS))],
            'serial' => 'nullable|string|max:80', 'notes' => 'nullable|string|max:1000', 'shelf' => 'nullable|string|max:40',
            'price' => 'nullable|numeric|min:0|max:9999999', 'home_id' => 'nullable|integer', 'photo' => Photos::RULES,
        ]);
        unset($d['photo']);
        $d['home_id'] = ToolDesk::placeId($d['home_id'] ?? null);

        return $d;
    }
}
