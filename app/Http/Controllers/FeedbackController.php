<?php

namespace App\Http\Controllers;

use App\Services\Feedback\FeedbackService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

/** UPDATE-08 W5: POST works without JS (multipart); with JS the page sends a shrunk photo, or queues it offline (outbox → /sync). */
class FeedbackController extends Controller
{
    public function store(Request $r, FeedbackService $svc)
    {
        if ($r->filled('website')) {
            return redirect()->route('feedback.show')->with('status', 'وصلت رسالتك ✓ — شكرًا'); // bots: silently nothing
        }
        $key = 'feedback:'.($r->user()?->id ?? $r->ip());
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return back()->withInput()->withErrors(['message' => 'بعت رسايل كتير — جرّب بعد ساعة.']);
        }
        $r->validate(['type' => 'required|in:'.implode(',', array_keys(FeedbackService::TYPES)), 'message' => 'required|string|min:3|max:3000',
            'name' => 'nullable|string|max:80', 'contact' => 'nullable|string|max:120', 'image' => 'nullable|file|max:5120',
            'image_data' => 'nullable|string|max:7400000', 'uuid' => 'nullable|uuid'],
            ['image.max' => 'الصورة أكبر من ٥ ميجا.'], ['message' => 'الرسالة', 'type' => 'النوع', 'image' => 'الصورة']);
        $bytes = $r->hasFile('image') ? (string) file_get_contents($r->file('image')->getRealPath()) : FeedbackService::fromDataUrl($r->input('image_data'));
        $svc->create(['type' => $r->input('type'), 'message' => $r->input('message'), 'name' => $r->input('name'), 'contact' => $r->input('contact'),
            'uuid' => $r->input('uuid'), 'meta' => ['page' => $r->input('page') ?: $r->headers->get('referer'), 'viewport' => $r->input('viewport'),
                'net' => $r->input('net')]], $r->user(), $bytes, $r->ip());
        RateLimiter::hit($key, 3600);
        if ($r->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('feedback.show')->with('status', 'وصلت رسالتك ✓ — شكرًا، هنشوفها ونرد عليك.');
    }

    /** The photo: the owner, or the sender himself. */
    public function image(Request $r, int $id)
    {
        $f = DB::table('feedback')->where('id', $id)->first() ?? abort(404);
        $u = $r->user();
        abort_unless($u && ($u->isOwner() || (int) $f->user_id === (int) $u->id), 403);
        abort_unless($f->image_path && Storage::disk('local')->exists($f->image_path), 404);

        return response()->file(Storage::disk('local')->path($f->image_path), ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=3600', 'X-Robots-Tag' => 'noindex']);
    }
}
