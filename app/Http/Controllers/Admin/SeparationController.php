<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SeparateStems;
use App\Models\JobProgress;
use App\Models\Separation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Every song sent for stem separation: follow, retry a failed one, delete. */
class SeparationController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $list = Separation::with('user')
            ->when($status === 'working', fn ($w) => $w->whereIn('status', [Separation::QUEUED, Separation::RUNNING, Separation::UPLOADING]))
            ->when(in_array($status, [Separation::DONE, Separation::FAILED], true), fn ($w) => $w->where('status', $status))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.separations.index', ['separations' => $list, 'status' => $status]);
    }

    public function retry(Separation $separation)
    {
        if ($separation->status !== Separation::FAILED) {
            return back()->withErrors(['retry' => 'Only a failed song can be tried again.']);
        }
        if (!$separation->source_path || !Storage::disk('local')->exists($separation->source_path)) {
            return back()->withErrors(['retry' => 'The uploaded song is gone. Ask the player to send it again.']);
        }

        $job = JobProgress::start($separation->user_id, 'separation');
        $separation->update(['status' => Separation::QUEUED, 'error' => null, 'job_id' => $job->job_id]);
        SeparateStems::dispatch($separation->id);

        return back()->with('notice', "“{$separation->title}” is back in the queue.");
    }

    public function destroy(Separation $separation)
    {
        $separation->deleteFiles();
        $separation->delete();

        return back()->with('notice', "“{$separation->title}” and its stems are deleted.");
    }
}
