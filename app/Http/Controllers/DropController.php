<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDropRequest;
use App\Models\Drop;
use App\Services\DropService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

class DropController extends Controller
{
    public function __construct(private readonly DropService $drops) {}

    public function index(): View
    {
        return view('drops.create');
    }

    public function store(StoreDropRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $expiresAt = match ($data['expiry'] ?? 'never') {
            '1h' => now()->addHour(),
            '24h' => now()->addDay(),
            '3d' => now()->addDays(3),
            '7d' => now()->addDays(7),
            default => null,
        };

        $drop = $this->drops->create($request->file('file'), [
            'max_downloads' => isset($data['max_downloads']) ? (int) $data['max_downloads'] : null,
            'expires_at' => $expiresAt,
            'password' => $data['password'] ?? null,
        ]);

        $mine = session('my_drops', []);
        $mine[] = $drop->token;
        session(['my_drops' => array_values(array_unique($mine))]);

        return redirect()->route('drops.success', $drop->token);
    }

    public function success(Request $request, string $token): View
    {
        $drop = Drop::where('token', $token)->firstOrFail();

        abort_unless(in_array($token, session('my_drops', []), true), 404);

        return view('drops.success', [
            'drop' => $drop,
            'shareUrl' => url('/d/'.$drop->token),
        ]);
    }

    public function landing(string $token): View|Response
    {
        $drop = Drop::where('token', $token)->first();

        if ($drop === null) {
            return response()->view('drops.expired', ['state' => 'not_found'], 404);
        }

        if (! $drop->isActive()) {
            $this->drops->deleteFile($drop);

            return response()->view('drops.expired', ['state' => $drop->status()], 410);
        }

        return view('drops.show', ['drop' => $drop]);
    }

    public function download(Request $request, string $token): Response
    {
        $drop = Drop::where('token', $token)->first();

        if ($drop === null) {
            return response()->view('drops.expired', ['state' => 'not_found'], 404);
        }

        $throttleKey = 'drop-download:'.$drop->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors(['password' => "Too many attempts. Please try again in {$seconds} seconds."])
                ->withInput();
        }

        $result = $this->drops->claimDownload(
            $drop,
            $request->input('password'),
            $request->ip(),
            $request->userAgent(),
        );

        if ($result['status'] === 'wrong_password') {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors(['password' => 'Incorrect password. Please try again.'])
                ->withInput();
        }

        RateLimiter::clear($throttleKey);

        if (in_array($result['status'], ['expired', 'exhausted'], true)) {
            $this->drops->deleteFile($drop);

            return response()->view('drops.expired', ['state' => $result['status']], 410);
        }

        /** @var Drop $fresh */
        $fresh = $result['drop'];
        $disk = Storage::disk(DropService::DISK);

        if (! $disk->exists($fresh->stored_path)) {
            return response()->view('drops.expired', ['state' => 'exhausted'], 410);
        }

        $contents = $disk->get($fresh->stored_path);

        if ($result['status'] === 'ok_final') {
            $disk->delete($fresh->stored_path);
        }

        $filename = $fresh->original_name;
        $fallback = preg_replace('/[^A-Za-z0-9._-]/', '_', Str::ascii($filename)) ?: 'download';

        return response($contents, 200, [
            'Content-Type' => $fresh->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $filename, $fallback),
            'Content-Length' => (string) strlen($contents),
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function mine(Request $request): View
    {
        $drops = Drop::query()
            ->whereIn('token', session('my_drops', []))
            ->withCount('downloads')
            ->withMax('downloads', 'created_at')
            ->latest()
            ->get();

        return view('drops.mine', ['drops' => $drops]);
    }

    public function destroy(Request $request, string $token): RedirectResponse
    {
        $drop = Drop::where('token', $token)->firstOrFail();

        abort_unless(in_array($token, session('my_drops', []), true), 404);

        $this->drops->deleteFile($drop);
        $drop->delete();

        session(['my_drops' => array_values(array_diff(session('my_drops', []), [$token]))]);

        return redirect()->route('drops.mine')->with('status', 'Drop deleted permanently.');
    }
}
