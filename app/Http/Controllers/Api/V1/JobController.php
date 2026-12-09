<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\JobProgress;
use Illuminate\Http\Request;

/** Background jobs of the signed-in user (stem separation and the like): list and progress. */
class JobController extends ApiController
{
    public function index(Request $request)
    {
        $q = $request->user()->jobs()->latest();
        if ($type = $request->get('type')) $q->where('type', $type);
        if ($request->boolean('active')) $q->whereIn('status', [JobProgress::PENDING, JobProgress::RUNNING]);

        return $this->paged($q->paginate(min(50, max(5, (int) $request->get('per_page', 20)))), fn (JobProgress $j) => $j->toApi());
    }

    public function show(Request $request, string $jobId)
    {
        $job = $request->user()->jobs()->where('job_id', $jobId)->firstOrFail();

        return $this->ok($job->toApi());
    }
}
