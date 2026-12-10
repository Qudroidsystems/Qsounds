<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\Groove;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Managing the groove library (admins only; see the role:admin middleware on the routes). */
class GrooveAdminController extends ApiController
{
    public function index(Request $request)
    {
        $q = Groove::query()->orderBy('genre')->orderBy('sort')->orderBy('name');

        return $this->paged($q->paginate(100), fn (Groove $g) => $g->toApi() + ['is_published' => $g->is_published, 'id' => $g->id]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $data['slug'] ?? $this->uniqueSlug($data['name']);
        $groove = Groove::create($data);

        return $this->ok($groove->toApi(), 'Groove added.', 201);
    }

    public function update(Request $request, Groove $groove)
    {
        $groove->update($this->validated($request, $groove));

        return $this->ok($groove->fresh()->toApi(), 'Groove updated.');
    }

    public function destroy(Groove $groove)
    {
        $groove->delete();

        return $this->ok(null, 'Groove deleted.');
    }

    protected function validated(Request $request, ?Groove $groove = null): array
    {
        $required = $groove ? 'sometimes|required' : 'required';

        return $request->validate([
            'slug'         => ['sometimes', 'alpha_dash', 'max:80', Rule::unique('grooves', 'slug')->ignore($groove?->id)],
            'name'         => "$required|string|max:120",
            'genre'        => "$required|string|max:60",
            'difficulty'   => ['sometimes', Rule::in(Groove::LEVELS)],
            'bpm'          => "$required|integer|between:30,300",
            'bpm_min'      => "$required|integer|between:30,300",
            'bpm_max'      => "$required|integer|between:30,300|gte:bpm_min",
            'notes'        => 'nullable|string|max:2000',
            'pattern'      => "$required|array",
            'pattern.tracks' => "$required|array",
            'is_published' => 'sometimes|boolean',
            'sort'         => 'sometimes|integer|min:0',
        ]);
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'groove';
        $slug = $base;
        for ($i = 2; Groove::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }
        return $slug;
    }
}
