<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Groove;
use App\Models\Pattern;
use App\Models\Separation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** The public pages of the Qsounds website. */
class SiteController extends Controller
{
    public function home()
    {
        return view('site.home', [
            'stats'   => $this->stats(),
            'latest'  => config('site.releases')[0] ?? null,
            'grooves' => $this->demoGrooves(),
        ]);
    }

    public function pricing()
    {
        return view('site.pricing', ['plans' => config('site.plans')]);
    }

    public function downloads()
    {
        return view('site.downloads', ['stores' => config('site.stores'), 'latest' => config('site.releases')[0] ?? null]);
    }

    public function changelog()
    {
        return view('site.changelog', ['releases' => config('site.releases')]);
    }

    public function grooves(Request $request)
    {
        $genre = $request->query('genre');
        try {
            $q = Groove::published();
            if ($genre) $q->where('genre', $genre);
            $grooves = $q->orderBy('sort')->orderBy('name')->get();
            $genres  = Groove::published()->distinct()->orderBy('genre')->pluck('genre')->filter()->values();
        } catch (\Throwable) {
            $grooves = collect(); $genres = collect(); // before the database is set up
        }

        return view('site.grooves', ['grooves' => $grooves, 'genres' => $genres, 'genre' => $genre]);
    }

    public function help()
    {
        return view('site.help');
    }

    public function privacy()
    {
        return view('site.privacy');
    }

    public function contact(Request $request)
    {
        return view('site.contact', ['me' => $request->user()]);
    }

    public function sendContact(Request $request)
    {
        if (filled($request->input('website'))) return back()->with('notice', 'Thank you. We will get back to you soon.'); // a bot filled the hidden field

        $data = $request->validate([
            'name'    => 'required|string|max:120',
            'email'   => 'required|email|max:190',
            'topic'   => 'required|in:question,help,bug,idea,school',
            'subject' => 'required|string|max:190',
            'message' => 'required|string|min:10|max:5000',
        ]);

        $to = config('site.support_email');
        if ($to) {
            try {
                Mail::raw(
                    "From: {$data['name']} <{$data['email']}>\nAbout: {$data['topic']}\n\n{$data['message']}",
                    fn ($m) => $m->to($to)->replyTo($data['email'], $data['name'])->subject('[Qsounds] ' . $data['subject'])
                );
            } catch (\Throwable $e) {
                Log::warning('Contact message not sent', ['error' => $e->getMessage()]);
                return back()->withInput()->withErrors(['message' => 'Your message could not be sent just now. Please try again, or e-mail ' . $to . '.']);
            }
        } else {
            Log::info('Contact message (no SITE_SUPPORT_EMAIL set)', $data);
        }

        return redirect()->route('contact')->with('notice', 'Thank you, ' . $data['name'] . '. We will reply to ' . $data['email'] . ', usually within a day.');
    }

    /** Counters on the home page; each is null (shown as —) when it cannot be read. */
    protected function stats(): array
    {
        return Cache::remember('site:stats', now()->addMinutes(10), function () {
            $count = function (callable $fn) { try { return (int) $fn(); } catch (\Throwable) { return null; } };
            return [
                'players'  => $count(fn () => User::count()),
                'grooves'  => $count(fn () => Groove::where('is_published', true)->count()),
                'patterns' => $count(fn () => Pattern::count()),
                'stems'    => $count(fn () => Separation::where('status', 'done')->count()),
            ];
        });
    }

    /**
     * Grooves for the hero's sequencer: voice code => [step => velocity], 16 steps.
     * Written here so the home page never depends on the database.
     */
    protected function demoGrooves(): array
    {
        $row = fn (array $steps, int $v = 100) => array_fill_keys($steps, $v);
        return [
            ['name' => 'Afrobeat', 'bpm' => 112, 'tracks' => [
                'kick'  => $row([0, 6, 10]),
                'snare' => $row([4, 12]) + $row([7, 15], 40),
                'hat'   => $row([0, 2, 4, 6, 8, 10, 12, 14], 96) + $row([1, 5, 9, 13], 50),
                'perc'  => $row([3, 8, 11, 14], 80),
            ]],
            ['name' => 'Amapiano', 'bpm' => 113, 'tracks' => [
                'kick'  => $row([0, 4, 8, 12]),
                'snare' => $row([7, 15], 70),
                'hat'   => $row([2, 6, 10, 14], 110),
                'perc'  => $row([3, 6, 9, 11, 13], 85),
            ]],
            ['name' => 'Highlife', 'bpm' => 124, 'tracks' => [
                'kick'  => $row([0, 7, 8]),
                'snare' => $row([4, 12]),
                'hat'   => $row(range(0, 15, 2), 90),
                'perc'  => $row([0, 3, 6, 10, 12], 90),
            ]],
            ['name' => 'Gospel shuffle', 'bpm' => 96, 'tracks' => [
                'kick'  => $row([0, 3, 8, 11]),
                'snare' => $row([4, 12], 120) + $row([10, 14], 38),
                'hat'   => $row([0, 2, 3, 4, 6, 7, 8, 10, 11, 12, 14, 15], 80),
                'perc'  => $row([15], 90),
            ]],
        ];
    }
}
