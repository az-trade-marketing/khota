<?php

use App\Http\Controllers\AudioController;
use App\Http\Controllers\Auth\InviteController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\ConsentController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\GroupRequestController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KidController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceWorkerController;
use App\Http\Controllers\SignupController;
use App\Http\Controllers\TasmeeController;
use App\Http\Controllers\WeeklyReportController;
use App\Livewire;
use App\Models\Child;
use App\Models\Group;
use App\Services\ChildDataService;
use App\Services\Individual\IndividualAccount;
use App\Services\Reports\PdfReports;
use App\Services\Settings;
use App\Support\GroupContext;
use App\Support\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/manifest.webmanifest', ManifestController::class)->name('manifest');
Route::get('/sw.js', ServiceWorkerController::class)->name('sw');
Route::view('/offline', 'pwa.offline')->name('offline');
// UPDATE-02 ADD1: keep-alive for long-open pages (fresh CSRF token + touches the session)
Route::get('/csrf-token', fn () => response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store'))->middleware('throttle:30,1')->name('csrf.token');
Route::get('/dar-logo', [FileController::class, 'darLogo'])->name('dar.logo');
Route::get('/privacy', [\App\Http\Controllers\LegalController::class, 'page'])->defaults('page', 'privacy')->name('privacy'); // UPDATE-08 W8 legal pages (AR + EN, versioned)
Route::get('/terms', [\App\Http\Controllers\LegalController::class, 'page'])->defaults('page', 'terms')->name('terms');
Route::get('/rights', [\App\Http\Controllers\LegalController::class, 'page'])->defaults('page', 'rights')->name('rights');
Route::get('/contact', [\App\Http\Controllers\LegalController::class, 'page'])->defaults('page', 'contact')->name('contact');
Route::get('/account/delete', [\App\Http\Controllers\LegalController::class, 'deletion'])->name('legal.delete');
Route::post('/account/delete', [\App\Http\Controllers\LegalController::class, 'deleteMine'])->middleware(['auth', 'throttle:5,10'])->name('legal.delete.mine');
Route::post('/account/delete/code', [\App\Http\Controllers\LegalController::class, 'sendCode'])->middleware('throttle:5,10')->name('legal.delete.code');
Route::post('/account/delete/confirm', [\App\Http\Controllers\LegalController::class, 'confirmCode'])->middleware('throttle:10,10')->name('legal.delete.confirm');
Route::post('/account/delete/restart', [\App\Http\Controllers\LegalController::class, 'restart'])->name('legal.delete.restart');
// UPDATE-02 W3: public group request (free platform; rate-limited, honeypot)
// UPDATE-08 W3: open sign-up replaced the approval request — old links land on «سجّل» (pending requests stay in the owner feed)
Route::get('/request-group', fn () => redirect()->route('signup.show', ['type' => 'mosque']))->name('group-request.show');
Route::post('/request-group', [GroupRequestController::class, 'store'])->middleware('throttle:5,10')->name('group-request.store');
Route::view('/about', 'pages.about')->name('about');
Route::post('/prefs/theme', function (Request $r) {
    $t = in_array($r->input('theme'), ['auto', 'light', 'dark'], true) ? $r->input('theme') : 'auto';
    $r->user()?->setPref('theme', $t);

    return back()->withCookie(cookie()->forever('khota_theme', $t, null, null, true, false));
})->middleware('throttle:30,1')->name('prefs.theme');

// Weekly report public link (signed, 14 days, read-only, noindex)
Route::get('/r/{report}', [WeeklyReportController::class, 'public'])->middleware('signed')->name('reports.public');

// Recitation audio (signed, cacheable, Range) + manifest/log for logged-in users or kid sessions
// UPDATE-06 W5: immutable files need no session — no Set-Cookie (≈ 0.6 KB) on every ayah / pack / silence response
$stateless = [\Illuminate\Session\Middleware\StartSession::class, \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \App\Http\Middleware\SetActiveGroup::class, \App\Http\Middleware\EnsurePasswordChanged::class, \App\Http\Middleware\EnsureTwoFactor::class];
Route::get('/audio/{slug}/{q}/{surah}/{ayah}.mp3', [AudioController::class, 'file'])->whereNumber(['surah', 'ayah'])->middleware(['throttle:audio'])->withoutMiddleware($stateless)->name('audio.file'); // access: signature OR per-surah token (W5)
Route::get('/audio-manifest/{surah}', [AudioController::class, 'manifest'])->whereNumber('surah')->middleware('throttle:audio')->name('audio.manifest');
// UPDATE-03 W3: the Mushaf for everyone (no login). Everything else stays behind login + permissions.
Route::middleware('throttle:public-mushaf')->group(function () {
    Route::get('/mushaf', Livewire\Public\Mushaf::class)->name('public.mushaf');
    Route::get('/mushaf/surah/{n}', Livewire\Public\Mushaf::class)->whereNumber('n')->name('public.mushaf.surah');
    Route::get('/mushaf/juz/{j}', Livewire\Public\Mushaf::class)->whereNumber('j')->name('public.mushaf.juz');
    Route::get('/mushaf/{p}', Livewire\Public\Mushaf::class)->whereNumber('p')->name('public.mushaf.page');
});
// UPDATE-03 W1: one continuous track per playback session (background / locked-screen safe)
Route::post('/audio-range', [AudioController::class, 'range'])->middleware('throttle:30,1')->name('audio.range');
// UPDATE-09 W5: the size of an audio download before it starts («جزء عمّ — العفاسي ≈ 45 م.ب»): ?s=67 · ?j=30 · ?r=67:1-5,68:1-3
Route::get('/audio-sizes', function (Request $r, \App\Services\Audio\AudioSizes $sz) {
    if ($r->query('r')) {
        $ranges = [];
        foreach (array_slice(explode(',', (string) $r->query('r')), 0, 12) as $p) {
            if (preg_match('/^(\d{1,3}):(\d{1,3})-(\d{1,3})$/', $p, $m)) {
                $ranges[] = ['surah' => (int) $m[1], 'from' => (int) $m[2], 'to' => (int) $m[3]];
            }
        }
        $map = $sz->forRanges($ranges);
    } else {
        $map = $sz->all()[$r->query('j') ? 'juz|'.(int) $r->query('j') : 'surah|'.(int) $r->query('s')] ?? [];
    }

    return response()->json(['def' => \Illuminate\Support\Facades\DB::table('reciters')->where('is_default', true)->value('slug'), 'sizes' => $map])
        ->header('Cache-Control', 'public, max-age=86400');
})->middleware('throttle:120,1')->name('audio.sizes');
Route::post('/sync', [\App\Http\Controllers\SyncController::class, 'push'])->middleware('throttle:120,1')->name('sync.push'); // UPDATE-06 W3 outbox (members + kid sessions)
// UPDATE-07 W5: public certificate check (QR) — initial of the name + achievement + date only
Route::get('/c/{code}', [\App\Http\Controllers\CertificateController::class, 'verify'])->where('code', 'KH-\d{4}-\d{5}')->middleware('throttle:60,1')->name('certificate.verify');
Route::get('/quran-pack/manifest.json', [\App\Http\Controllers\QuranPackController::class, 'manifest'])->withoutMiddleware($stateless)->name('quran.pack'); // UPDATE-06 W1
Route::get('/quran-pack/{v}/text.json', [\App\Http\Controllers\QuranPackController::class, 'text'])->where('v', 'q[0-9]+')->withoutMiddleware($stateless)->name('quran.pack.text');
Route::get('/quran-search', \App\Http\Controllers\QuranSearchController::class)->middleware('throttle:60,1')->name('quran.search'); // UPDATE-05-ADD1 (guests too)
Route::get('/audio-silence/{q}/{ms}.mp3', [AudioController::class, 'silence'])->whereNumber('ms')->middleware('throttle:120,1')->withoutMiddleware($stateless)->name('audio.silence');
Route::get('/audio-range/{hash}.mp3', [AudioController::class, 'rangeFile'])->middleware(['signed:relative', 'throttle:audio'])->withoutMiddleware($stateless)->name('audio.range.file');
Route::post('/audio-log', [AudioController::class, 'log'])->middleware('throttle:120,1')->name('audio.log');
Route::post('/audio-error', [AudioController::class, 'error'])->middleware('throttle:60,1')->name('audio.error');
Route::post('/audio-reciter', [AudioController::class, 'setReciter'])->name('audio.reciter');
Route::post('/audio-pause', [AudioController::class, 'setPause'])->middleware('throttle:60,1')->name('audio.pause');

Route::middleware('guest')->group(function () {
    // UPDATE-03 W4 «ابدأ لوحدك» (self sign-up, 16+)
    Route::get('/start', [SignupController::class, 'show'])->name('signup.show');
    Route::post('/start', [SignupController::class, 'store'])->middleware('throttle:5,10')->name('signup.store');
    Route::get('/start/verify', [SignupController::class, 'verifyForm'])->name('signup.verify'); // UPDATE-08 W3
    Route::post('/start/verify', [SignupController::class, 'verify'])->middleware('throttle:12,10')->name('signup.verify.post');
    // UPDATE-08 W2 «نسيت كلمة السر» by code (e-mail now, WhatsApp when configured)
    Route::get('/password/forgot', [\App\Http\Controllers\Auth\PasswordResetController::class, 'form'])->name('password.forgot');
    Route::post('/password/forgot', [\App\Http\Controllers\Auth\PasswordResetController::class, 'send'])->middleware('throttle:6,10')->name('password.forgot.send');
    Route::get('/password/forgot/code', [\App\Http\Controllers\Auth\PasswordResetController::class, 'codeForm'])->name('password.forgot.code');
    Route::post('/password/forgot/code', [\App\Http\Controllers\Auth\PasswordResetController::class, 'reset'])->middleware('throttle:12,10')->name('password.forgot.reset');
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:30,1');
});
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// One-time invite / reset links (72 h)
Route::get('/invite/{token}', [InviteController::class, 'show'])->name('invite.show')->middleware('throttle:30,1');
Route::post('/invite/{token}', [InviteController::class, 'accept'])->name('invite.accept')->middleware('throttle:10,1');

// Child (kid) mode: PIN login on a shared device, or entered from the parent account
Route::get('/kid', [KidController::class, 'loginForm'])->name('kid.login');
Route::post('/kid', [KidController::class, 'login'])->name('kid.login.post')->middleware('throttle:20,1');
Route::get('/feedback', Livewire\Pub\FeedbackPage::class)->name('feedback.show'); // UPDATE-08 W5 (guests too)
Route::post('/feedback', [\App\Http\Controllers\FeedbackController::class, 'store'])->name('feedback.store')->middleware('throttle:20,1');
Route::get('/feedback/{id}/image', [\App\Http\Controllers\FeedbackController::class, 'image'])->whereNumber('id')->name('feedback.image')->middleware('auth');
Route::get('/hl', function (\Illuminate\Http\Request $r) { // UPDATE-08 W7 «علّم ولوّن»: my layer + my groups' layers (child view: its groups, read-only)
    $u = $r->user();
    $kid = ! $u && $r->session()->get('kid_child_id') ? \App\Models\Child::withoutGlobalScopes()->find($r->session()->get('kid_child_id')) : null;
    abort_unless($u || $kid, 401);

    return response()->json(['items' => app(\App\Services\Quran\HighlightService::class)->visible($u, $kid), 'write' => (bool) $u,
        'share' => $u ? \App\Services\Quran\HighlightService::shareGroups($u) : []])->header('Cache-Control', 'private, no-store');
})->middleware('throttle:60,1')->name('highlights');
Route::get('/kid/q/{token}', [KidController::class, 'qr'])->name('kid.qr')->middleware('throttle:20,1'); // UPDATE-08 W4 QR sign-in
Route::middleware('kid')->prefix('kid/home')->group(function () {
    Route::get('/', [KidController::class, 'home'])->name('kid.home');
    Route::get('/garden', Livewire\Kid\Garden::class)->name('kid.garden');
    Route::get('/session', [\App\Http\Controllers\V2Controller::class, 'kidSession'])->name('kid.session'); // UPDATE-09 W2
    Route::get('/plan', Livewire\Kid\Plan::class)->name('kid.plan');
    Route::get('/mushaf', Livewire\Kid\Mushaf::class)->name('kid.mushaf');
    Route::get('/medals', Livewire\Kid\Medals::class)->name('kid.medals'); // UPDATE-08 W4
    Route::get('/voice', [KidController::class, 'voice'])->name('kid.voice');
    Route::post('/voice', [KidController::class, 'voiceStart'])->name('kid.voice.start')->middleware('throttle:20,1');
    Route::post('/voice/{voice}/chunk', [KidController::class, 'voiceChunk'])->name('kid.voice.chunk')->middleware('throttle:600,1');
    Route::post('/voice/{voice}/finish', [KidController::class, 'voiceFinish'])->name('kid.voice.finish')->middleware('throttle:20,1');
    Route::get('/voice/{voice}/status', [KidController::class, 'voiceStatus'])->name('kid.voice.status');
    Route::post('/exit', [KidController::class, 'exit'])->name('kid.exit');
});

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/password/change', [PasswordController::class, 'show'])->name('password.change');
    Route::post('/password/change', [PasswordController::class, 'save'])->name('password.change.save');
    Route::get('/2fa', [TwoFactorController::class, 'show'])->name('twofactor.show');
    Route::post('/2fa', [TwoFactorController::class, 'verify'])->name('twofactor.verify')->middleware('throttle:10,1');
    Route::get('/consent', [ConsentController::class, 'show'])->name('consent.show');
    Route::get('/help/{screen?}', fn (string $screen = 'home') => view('pages.help', ['screen' => array_key_exists($screen, config('help.screens')) ? $screen : 'home', 'title' => 'المساعدة']))->name('help');
    Route::get('/guide/{role}.pdf', function (string $role) {
        abort_unless(in_array($role, ['admin', 'teacher', 'parent'], true), 404);
        [$title, $screens, $lines] = config('help.guides.'.$role);
        $pdf = Pdf::make();
        $pdf->WriteHTML(view('pdf.guide', ['title' => $title, 'screens' => $screens, 'lines' => $lines, 'logo' => null, 'settings' => app(Settings::class)])->render());

        return response($pdf->Output('', 'S'), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="khota-guide-'.$role.'.pdf"']);
    })->name('guide.pdf');
    Route::post('/consent', [ConsentController::class, 'accept'])->name('consent.accept');
    // UPDATE-03 W5 reminders: settings, web-push subscription, tap tracking
    Route::get('/reminders', Livewire\App\Reminders::class)->name('reminders');
    Route::post('/push/subscribe', function (Request $r) {
        $d = $r->validate(['endpoint' => 'required|url|max:500', 'keys.p256dh' => 'required|string|max:255', 'keys.auth' => 'required|string|max:255']);
        $r->user()->updatePushSubscription($d['endpoint'], $d['keys']['p256dh'], $d['keys']['auth'], in_array($r->input('enc'), ['aes128gcm', 'aesgcm'], true) ? $r->input('enc') : 'aesgcm'); // UPDATE-05 W0: the browser's own encoding
        $p = (array) ($r->user()->pref('reminders') ?? []);
        $r->user()->setPref('reminders', array_merge($p, ['on' => true]));

        return response()->noContent();
    })->middleware('throttle:20,1')->name('push.subscribe');
    Route::post('/push/unsubscribe', function (Request $r) {
        if ($e = $r->input('endpoint')) {
            $r->user()->deletePushSubscription((string) $e);
        }

        return response()->noContent();
    })->middleware('throttle:20,1')->name('push.unsubscribe');
    Route::get('/reminder/{id}/open', function (Request $r, int $id) {
        $row = DB::table('reminder_log')->where('id', $id)->where('user_id', $r->user()->id)->first() ?? abort(404);
        DB::table('reminder_log')->where('id', $id)->whereNull('clicked_at')->update(['clicked_at' => now()]);

        return redirect()->to($row->url);
    })->whereNumber('id')->name('reminder.open');
    // UPDATE-03 W4 «حسابي» (individual learner) + join a group by its link (the record goes along)
    Route::get('/me', Livewire\App\Me::class)->name('me');
    // UPDATE-04 W4 «ملفي أنا»: any adult member memorises too — own private record (shared with a group only if he chooses)
    Route::get('/me/start', function (Request $r) {
        if ($c = IndividualAccount::selfChild($r->user())) {
            return redirect()->route('app.today', $c); // UPDATE-09 W1
        }
        abort_if($r->user()->getRoleNames()->isEmpty() && ! GroupContext::isOwner($r->user()), 403);

        return view('pages.me-start');
    })->name('me.start');
    Route::post('/me/start', function (Request $r, IndividualAccount $acc) {
        $r->merge(['birth_year' => \App\Support\Ar::toWestern(trim((string) $r->input('birth_year'))) ?: null]);
        $d = $r->validate(['gender' => 'required|in:boy,girl', 'birth_year' => 'nullable|integer|min:1930|max:'.(now()->year - 12)]);
        abort_if($r->user()->getRoleNames()->isEmpty() && ! GroupContext::isOwner($r->user()), 403);
        $c = $acc->enableSelf($r->user(), ['gender' => $d['gender'], 'birth_date' => ! empty($d['birth_year']) ? $d['birth_year'].'-07-01' : null]);

        return redirect()->route('app.plan.setup', $c)->with('status', 'ملفك جاهز — خاص بيك ومحدش شايفه ✓ نعمل خطتك؟');
    })->middleware('throttle:10,1')->name('me.start.save');
    Route::get('/me/export.json', function (Request $r, ChildDataService $svc) {
        $c = IndividualAccount::selfChild($r->user()) ?? abort(404);
        activity('individual')->causedBy($r->user())->performedOn($c)->log('self export');

        return response()->json($svc->export($c), 200, ['Content-Disposition' => 'attachment; filename="khota-my-data.json"'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    })->name('me.export');
    Route::get('/join/{token}', function (string $token) {
        $g = Group::where('join_token', $token)->where('status', 'active')->firstOrFail();

        return view('pages.join', ['g' => $g, 'self' => IndividualAccount::selfChild(auth()->user())]);
    })->where('token', '[A-Za-z0-9]{24,48}')->name('join.show');
    Route::post('/join/{token}', function (Request $r, string $token, IndividualAccount $acc) {
        $g = Group::where('join_token', $token)->where('status', 'active')->firstOrFail();
        $acc->join($r->user(), $g);
        $r->session()->put('group_id', $g->id);
        $r->user()->setPref('group_id', $g->id);

        return redirect()->route('home')->with('status', 'انضميت لـ«'.$g->name.'» وحفظك كله معاك ✓');
    })->where('token', '[A-Za-z0-9]{24,48}')->middleware('throttle:10,1')->name('join.accept');
    Route::get('/kid/enter/{child}', [KidController::class, 'enter'])->name('kid.enter');
    Route::get('/notifications', Livewire\App\Notifications::class)->name('notifications');
    Route::get('/my-halaqa-parents', Livewire\App\HalaqaParents::class)->name('halaqa.parents');
    Route::post('/prefs/hijri', function (Request $r) {
        $r->user()->setPref('hijri', ! $r->user()->pref('hijri', false));

        return back();
    })->name('prefs.hijri');
    Route::post('/prefs/tour/{role}', function (Request $r, string $role) {
        abort_unless(in_array($role, ['admin', 'teacher', 'parent'], true), 404);
        $r->user()->setPref('tour_'.$role, true);

        return response()->noContent();
    })->middleware('throttle:30,1')->name('prefs.tour');
    // UPDATE-02 W2: switch the active group (only groups the user belongs to; the owner: any active group)
    Route::post('/group/switch', function (Request $r) {
        $id = (int) $r->input('group_id');
        abort_unless(in_array($id, GroupContext::groupsFor($r->user()), true), 403);
        $r->session()->put('group_id', $id);
        $r->user()->setPref('group_id', $id);
        $r->user()->setPref('last_child_id', null);
        // UPDATE-07 W0: switching from the admin area stays in the admin area (owner «ادخل كمالك», the sidebar chip)
        if ($r->input('to') === 'admin' && $r->user()->isStaffWide()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('home');
    })->middleware('throttle:30,1')->name('group.switch');
    Route::post('/prefs/lite', function (Request $r) {
        // UPDATE-06 W4: explicit on/off (the automatic lite mode of a weak device is not a stored choice)
        $r->user()->setPref('lite', $r->has('on') ? $r->boolean('on') : ! $r->user()->pref('lite', false));

        return back();
    })->name('prefs.lite');

    // ---------- Admin (owner/admin/supervisor) ----------
    Route::prefix('admin')->name('admin.')->middleware('role:owner|admin|supervisor')->group(function () {
        Route::get('/', Livewire\Admin\Dashboard::class)->name('dashboard');
        Route::get('/groups', Livewire\Admin\Groups::class)->name('groups'); // UPDATE-02 W2 (platform owner)
        Route::get('/usage', Livewire\Admin\Usage::class)->name('usage'); // UPDATE-02 W3 (platform owner)
        // UPDATE-07 W0 «لوحة المالك» — platform owner only (checked in each component); never depends on the active group
        Route::get('/owner/users', Livewire\Owner\Users::class)->name('owner.users');
        Route::get('/owner/users/{user}', Livewire\Owner\UserShow::class)->whereNumber('user')->name('owner.user');
        Route::get('/owner/groups/{group}', Livewire\Owner\GroupShow::class)->whereNumber('group')->name('owner.group');
        Route::get('/owner/children', Livewire\Owner\Children::class)->name('owner.children');
        Route::get('/owner/signups', Livewire\Owner\Signups::class)->name('owner.signups'); // UPDATE-08 W3
        Route::get('/owner/feedback', Livewire\Owner\Feedback::class)->name('owner.feedback'); // UPDATE-08 W5
        Route::get('/features', Livewire\Admin\Features::class)->name('features');
        Route::get('/halaqat', Livewire\Admin\Halaqat::class)->name('halaqat');
        Route::get('/teachers', Livewire\Admin\Teachers::class)->name('teachers');
        Route::get('/children', Livewire\Admin\Children::class)->name('children');
        Route::get('/children/{child}', Livewire\Admin\ChildShow::class)->name('children.show');
        Route::get('/children-template', [FileController::class, 'childrenTemplate'])->name('children.template');
        Route::get('/children/{child}/export', [FileController::class, 'childExport'])->name('children.export');
        Route::get('/parents', Livewire\Admin\Parents::class)->name('parents');
        Route::get('/users', Livewire\Admin\Users::class)->name('users');
        Route::get('/settings', Livewire\Admin\Settings::class)->name('settings');
        Route::get('/audit', Livewire\Admin\Audit::class)->name('audit');
        Route::get('/adjusted', Livewire\Admin\Adjusted::class)->name('adjusted');
        Route::get('/rubric', Livewire\Admin\Rubric::class)->name('rubric');
        Route::get('/reports/halaqa.pdf', [ReportController::class, 'halaqa'])->name('evaluations.pdf');
        Route::get('/certificates', Livewire\Admin\Certificates::class)->name('certificates');
        // UPDATE-07 W5: certificates are issued records now (/app/{child}/certificates/{id}.pdf) — the old ad-hoc print route is gone
        Route::get('/reports', Livewire\Admin\Reports::class)->name('reports');
        Route::get('/export/{list}', ExportController::class)->name('export');
        Route::get('/audio', Livewire\Admin\AudioLibrary::class)->name('audio');
        Route::get('/whatsapp', Livewire\Admin\WhatsappNumbers::class)->name('whatsapp');
        Route::get('/fees', fn () => abort(404))->name('fees'); // UPDATE-02 W3: free platform — fees module hidden (data kept)
        Route::get('/deeds', Livewire\Admin\Deeds::class)->name('deeds');
        Route::get('/identity', Livewire\Admin\Identity::class)->name('identity');
        Route::get('/evaluations', Livewire\Admin\Evaluations::class)->name('evaluations');
        Route::get('/attendance', Livewire\Admin\AttendanceIndex::class)->name('attendance');
        Route::get('/recordings', fn () => redirect()->route('app.recordings'))->name('recordings');
    });

    // ---------- Teacher / parent mobile app ----------
    Route::middleware('consent')->group(function () {
        Route::get('/app', [HomeController::class, 'app'])->name('app.home');
        Route::get('/today', [\App\Http\Controllers\V2Controller::class, 'home'])->name('today'); // UPDATE-09 W1
        Route::get('/more', [\App\Http\Controllers\V2Controller::class, 'more'])->name('more'); // UPDATE-09 W1 «حسابي والمزيد»
        Route::post('/prefs/v2', [\App\Http\Controllers\V2Controller::class, 'prefs'])->name('prefs.v2')->middleware('throttle:30,1');
        Route::prefix('app/{child}')->name('app.')->middleware('can:view,child')->group(function () {
            Route::get('/', Livewire\App\SurahMap::class)->name('map');
            // UPDATE-09 «خُطى v2»: النهارده · الجلسة · الجدول
            Route::get('/today', [\App\Http\Controllers\V2Controller::class, 'today'])->name('today');
            Route::get('/session', [\App\Http\Controllers\V2Controller::class, 'session'])->name('session');
            Route::get('/schedule', [\App\Http\Controllers\V2Controller::class, 'schedule'])->name('schedule');
            Route::post('/schedule/day', [\App\Http\Controllers\V2Controller::class, 'scheduleEdit'])->name('schedule.day')->middleware('throttle:60,1');
            Route::get('/schedule.pdf', [\App\Http\Controllers\V2Controller::class, 'schedulePdf'])->name('schedule.pdf');
            Route::get('/mushaf', Livewire\App\Mushaf::class)->name('mushaf');
            Route::get('/split/{surah}', Livewire\App\SplitEditor::class)->whereNumber('surah')->name('split');
            Route::get('/plan', Livewire\App\Plan::class)->name('plan');
            Route::get('/plan-setup', Livewire\App\PlanSetup::class)->name('plan.setup'); // UPDATE-07 W3 «خطة الحفظ»
            Route::get('/split-simple/{surah}', Livewire\App\SplitSimple::class)->whereNumber('surah')->name('split.simple'); // UPDATE-07 W4 «قسّم السورة»
            Route::get('/split-simple', Livewire\App\SplitSimple::class)->name('split.today'); // today's new surah
            Route::get('/medals', Livewire\App\Medals::class)->name('medals'); // UPDATE-07 W5 «أوسمة» + certificates
            Route::get('/kid-account', Livewire\App\KidAccountPage::class)->name('kid-account'); // UPDATE-08 W4 «حساب للطفل»
            Route::get('/certificates/{cert}.pdf', [\App\Http\Controllers\CertificateController::class, 'pdf'])->whereNumber('cert')->name('certificate.pdf');
            Route::get('/prior', Livewire\App\PriorBalance::class)->name('prior'); // UPDATE-02 W1 «حافظ إيه قبل كده؟»
            Route::get('/deeds', function (Child $child) {
                abort_unless(auth()->user()->can('viewDeeds', $child), 403);

                return view('app.deeds', ['child' => $child, 'tab' => null, 'title' => 'طاعاتي']);
            })->name('deeds');
            Route::get('/reports', [WeeklyReportController::class, 'index'])->name('reports');
            Route::post('/reports', [WeeklyReportController::class, 'build'])->name('reports.build');
            Route::get('/reports/{report}', [WeeklyReportController::class, 'show'])->name('reports.show');
            Route::post('/reports/{report}/note', [WeeklyReportController::class, 'note'])->name('reports.note');
            Route::post('/reports/{report}/share', [WeeklyReportController::class, 'logShare'])->name('reports.share');
            Route::get('/evaluation', Livewire\App\EvaluationTab::class)->name('eval');
            Route::get('/home-recording', Livewire\App\Recordings::class)->name('record');
            Route::get('/tasmee', [TasmeeController::class, 'show'])->name('tasmee');
            Route::post('/tasmee', [TasmeeController::class, 'store'])->name('tasmee.store')->middleware('throttle:60,1');
            // UPDATE-04 W7 «سمّع بصوتك» (automatic tasmee): resumable upload → «asr» queue → human review
            Route::post('/voice', [\App\Http\Controllers\VoiceController::class, 'start'])->name('voice.start')->middleware('throttle:20,1');
            Route::post('/voice/{voice}/chunk', [\App\Http\Controllers\VoiceController::class, 'chunk'])->name('voice.chunk')->middleware('throttle:600,1');
            Route::post('/voice/{voice}/finish', [\App\Http\Controllers\VoiceController::class, 'finish'])->name('voice.finish')->middleware('throttle:20,1');
            Route::get('/voice/{voice}/status', [\App\Http\Controllers\VoiceController::class, 'status'])->name('voice.status');
            Route::get('/voice/{voice}', [\App\Http\Controllers\VoiceController::class, 'show'])->name('voice.show');
            Route::post('/voice/{voice}/review', [\App\Http\Controllers\VoiceController::class, 'review'])->name('voice.review')->middleware('throttle:60,1');
            Route::get('/tasmeeat', Livewire\App\Tasmeeat::class)->name('tasmeeat'); // UPDATE-05 W3
            Route::post('/voice-consent', [\App\Http\Controllers\VoiceController::class, 'consent'])->name('voice.consent');
        });
        Route::get('/parent', Livewire\Parent\Home::class)->name('parent.home');
        Route::get('/parent/children/new', Livewire\Parent\AddChild::class)->name('parent.children.new'); // UPDATE-02 W1
        Route::get('/attendance/{halaqa}', Livewire\App\AttendanceSheet::class)->name('attendance.sheet');
        Route::get('/attendance/{halaqa}/sheet.pdf', [ReportController::class, 'attendance'])->name('attendance.pdf');
        Route::get('/children/{child}/report.pdf', [ReportController::class, 'child'])->name('admin.children.pdf');
        Route::get('/recordings', Livewire\App\ReviewQueue::class)->name('app.recordings');
        Route::get('/tasmeeat', Livewire\App\Tasmeeat::class)->name('tasmeeat.inbox'); // UPDATE-05 W3 reviewer inbox «محتاج مراجعة»
        Route::get('/recordings/{recording}/audio', [FileController::class, 'recording'])->name('recordings.audio')->middleware('signed');
        Route::get('/voice-audio/{voice}', [\App\Http\Controllers\VoiceController::class, 'audio'])->name('voice.audio')->middleware('signed');
        Route::post('/app/recitations/{recitation}/adjust', [TasmeeController::class, 'adjust'])->name('app.recitations.adjust');
    });
});
