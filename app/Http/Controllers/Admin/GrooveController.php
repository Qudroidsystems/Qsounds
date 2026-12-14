<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Groove;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The groove library the apps download (same rules as the admin API). */
class GrooveController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $grooves = Groove::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('genre', 'like', "%{$q}%")))
            ->orderBy('genre')->orderBy('sort')->orderBy('name')
            ->paginate(50)->withQueryString();

        return view('admin.grooves.index', ['grooves' => $grooves, 'q' => $q]);
    }

    public function create()
    {
        return view('admin.grooves.form', ['groove' => new Groove([
            'difficulty' => 'beginner', 'bpm' => 100, 'bpm_min' => 70, 'bpm_max' => 130, 'is_published' => true, 'sort' => 0,
            'pattern' => ['steps' => 16, 'tracks' => (object) []],
        ])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);
        $groove = Groove::create($data);

        return redirect()->route('admin.grooves.edit', $groove)->with('notice', "“{$groove->name}” added to the library.");
    }

    public function edit(Groove $groove)
    {
        return view('admin.grooves.form', ['groove' => $groove]);
    }

    public function update(Request $request, Groove $groove)
    {
        $groove->update($this->validated($request, $groove));

        return redirect()->route('admin.grooves.edit', $groove)->with('notice', 'Saved. The apps pick it up on their next sync.');
    }

    public function destroy(Groove $groove)
    {
        $groove->delete();

        return redirect()->route('admin.grooves.index')->with('notice', "“{$groove->name}” deleted.");
    }

    protected function validated(Request $request, ?Groove $groove = null): array
    {
        $pattern = json_decode((string) $request->input('pattern_json'), true);
        $request->merge(['pattern' => is_array($pattern) ? $pattern : null, 'is_published' => $request->boolean('is_published')]);

        return $request->validate([
            'name'           => 'required|string|max:120',
            'genre'          => 'required|string|max:60',
            'difficulty'     => ['required', Rule::in(Groove::LEVELS)],
            'bpm'            => 'required|integer|between:30,300',
            'bpm_min'        => 'required|integer|between:30,300',
            'bpm_max'        => 'required|integer|between:30,300|gte:bpm_min',
            'notes'          => 'nullable|string|max:2000',
            'pattern'        => 'required|array',
            'pattern.tracks' => 'required|array',
            'is_published'   => 'boolean',
            'sort'           => 'nullable|integer|min:0',
        ], [
            'pattern.required'        => 'The pattern must be valid JSON.',
            'pattern.tracks.required' => 'The pattern needs a "tracks" object.',
        ]) + ['sort' => 0];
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
