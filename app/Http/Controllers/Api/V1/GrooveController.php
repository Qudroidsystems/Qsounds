<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Groove;
use Illuminate\Http\Request;

/** The groove library, as the apps browse it. */
class GrooveController extends ApiController
{
    public function index(Request $request)
    {
        $q = Groove::published()
            ->when($request->get('genre'), fn ($q, $g) => $q->where('genre', $g))
            ->when($request->get('difficulty'), fn ($q, $d) => $q->where('difficulty', $d))
            ->when($request->get('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('genre', 'like', "%{$s}%")))
            ->when($request->get('updated_since'), fn ($q, $t) => $q->where('updated_at', '>', $t))
            ->orderBy('genre')->orderBy('sort')->orderBy('name');

        $perPage = min(200, max(10, (int) $request->get('per_page', 50)));

        return $this->paged($q->paginate($perPage), fn (Groove $g) => $g->toApi(), [
            'genres' => Groove::published()->distinct()->orderBy('genre')->pluck('genre'),
        ]);
    }

    public function show(Groove $groove)
    {
        abort_unless($groove->is_published, 404);

        return $this->ok($groove->toApi());
    }
}
