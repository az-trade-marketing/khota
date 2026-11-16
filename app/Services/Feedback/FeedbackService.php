<?php

namespace App\Services\Feedback;

use App\Models\User;
use App\Notifications\SimpleNotice;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * UPDATE-08 W5 «اقتراح / شكوى / مشكلة»: anyone (guests too) sends a message + an optional photo (≤ 5 MB; the browser shrinks it
 * first, the server re-encodes it to JPEG ≤ 1600 px — strips EXIF / location). Version, page and device are attached. The owner
 * reads, sets جديد / بيتشاف / اتحل and replies (in-app notice + e-mail when the sender has one).
 */
class FeedbackService
{
    public const TYPES = ['suggestion' => 'اقتراح', 'complaint' => 'شكوى', 'problem' => 'مشكلة'];

    public const STATUS = ['new' => 'جديد', 'seen' => 'بيتشاف', 'solved' => 'اتحل'];

    public const MAX_BYTES = 5 * 1024 * 1024;

    /** @param array{type:string,message:string,name?:?string,contact?:?string,uuid?:?string,meta?:array} $d */
    public function create(array $d, ?User $u, ?string $imageBytes, ?string $ip): int
    {
        $type = array_key_exists($d['type'] ?? '', self::TYPES) ? $d['type'] : null;
        $msg = trim((string) ($d['message'] ?? ''));
        if (! $type || mb_strlen($msg) < 3 || mb_strlen($msg) > 3000) {
            throw ValidationException::withMessages(['message' => 'اكتب رسالتك (من ٣ لـ ٣٠٠٠ حرف) واختار النوع.']);
        }
        $uuid = isset($d['uuid']) && Str::isUuid($d['uuid']) ? $d['uuid'] : (string) Str::uuid();
        if ($id = DB::table('feedback')->where('uuid', $uuid)->value('id')) {
            return (int) $id; // the outbox sent it twice
        }
        $path = $imageBytes !== null && $imageBytes !== '' ? $this->storeImage($imageBytes) : null;
        $meta = array_filter([
            'version' => config('app.version'),
            'page' => mb_substr((string) ($d['meta']['page'] ?? ''), 0, 300) ?: null,
            'ua' => mb_substr((string) ($d['meta']['ua'] ?? request()?->userAgent() ?? ''), 0, 300) ?: null,
            'viewport' => mb_substr((string) ($d['meta']['viewport'] ?? ''), 0, 20) ?: null,
            'net' => mb_substr((string) ($d['meta']['net'] ?? ''), 0, 20) ?: null,
            'offline' => ! empty($d['meta']['offline']) ?: null,
        ]);
        $id = DB::table('feedback')->insertGetId(['uuid' => $uuid, 'user_id' => $u?->id, 'group_id' => $u ? GroupContext::id() : null, 'type' => $type,
            'message' => $msg, 'name' => $u ? null : (mb_substr(trim((string) ($d['name'] ?? '')), 0, 80) ?: null),
            'contact' => $u ? null : (mb_substr(trim((string) ($d['contact'] ?? '')), 0, 120) ?: null),
            'image_path' => $path, 'meta' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'status' => 'new', 'ip' => $ip,
            'created_at' => now(), 'updated_at' => now()]);
        activity('feedback')->causedBy($u)->withProperties(['feedback' => $id, 'type' => $type])->log('feedback sent');
        foreach ($this->owners() as $o) {
            $o->notify(new SimpleNotice('📩 '.self::TYPES[$type].' جديدة: '.Str::limit($msg, 80), route('admin.owner.feedback')));
        }

        return $id;
    }

    /** Re-encode to JPEG ≤ 1600 px (drops EXIF); only real images. */
    public function storeImage(string $bytes): string
    {
        if (strlen($bytes) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['image' => 'الصورة أكبر من ٥ ميجا.']);
        }
        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true) || $info[0] * $info[1] > 40_000_000) {
            throw ValidationException::withMessages(['image' => 'الملف ده مش صورة (JPG / PNG / WEBP).']);
        }
        $im = @imagecreatefromstring($bytes);
        if (! $im) {
            throw ValidationException::withMessages(['image' => 'معرفناش نقرا الصورة — جرّب صورة تانية.']);
        }
        [$w, $h] = [imagesx($im), imagesy($im)];
        $k = min(1, 1600 / max($w, $h));
        $out = imagecreatetruecolor(max(1, (int) round($w * $k)), max(1, (int) round($h * $k)));
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255)); // transparent PNG → white
        imagecopyresampled($out, $im, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);
        ob_start();
        imagejpeg($out, null, 82);
        $jpg = (string) ob_get_clean();
        imagedestroy($im);
        imagedestroy($out);
        $path = 'feedback/'.now()->format('Y/m').'/'.Str::random(24).'.jpg';
        $disk = Storage::disk('local');
        $disk->put($path, $jpg);
        // written by the web user, read by the backup (another user) → group-shared 0770 / 0660 like voice/ (never the 0700 default)
        for ($d = dirname($disk->path($path)); str_contains($d, '/feedback'); $d = dirname($d)) {
            @chmod($d, 0770);
        }
        @chmod($disk->path($path), 0660);

        return $path;
    }

    /** data:image/…;base64,… from the outbox → bytes */
    public static function fromDataUrl(?string $s): ?string
    {
        if (! $s || ! preg_match('#^data:image/(jpeg|png|webp|gif);base64,([A-Za-z0-9+/=\s]+)$#', $s, $m)) {
            return null;
        }
        $b = base64_decode($m[2], true);

        return $b === false ? null : $b;
    }

    public function reply(int $id, User $by, string $text): void
    {
        $f = DB::table('feedback')->where('id', $id)->first() ?? abort(404);
        $text = trim($text);
        abort_if($text === '', 422);
        DB::table('feedback')->where('id', $id)->update(['reply' => mb_substr($text, 0, 3000), 'replied_by' => $by->id, 'replied_at' => now(),
            'status' => $f->status === 'new' ? 'seen' : $f->status, 'updated_at' => now()]);
        activity('feedback')->causedBy($by)->withProperties(['feedback' => $id])->log('feedback replied');
        $url = route('feedback.show').'#mine';
        if ($f->user_id && ($u = User::withoutGlobalScopes()->find($f->user_id))) {
            $u->notify(new SimpleNotice('💬 رد على '.(self::TYPES[$f->type] ?? 'رسالتك').': '.Str::limit($text, 90), $url));
            try {
                app(\App\Services\Notify\Notifier::class)->notice($u, 'رد على رسالتك — خُطى', $text, $url);
            } catch (\Throwable $e) {
                report($e);
            }
        } elseif ($f->contact && filter_var($f->contact, FILTER_VALIDATE_EMAIL) && \App\Services\Notify\Notifier::mailReady()) {
            app(\App\Services\Notify\Notifier::class)->mail($f->contact, 'رد على رسالتك — خُطى', "رسالتك:\n".Str::limit($f->message, 300)."\n\nالرد:\n".$text);
        }
    }

    public function setStatus(int $id, User $by, string $status): void
    {
        abort_unless(array_key_exists($status, self::STATUS), 422);
        DB::table('feedback')->where('id', $id)->update(['status' => $status, 'updated_at' => now()]);
        activity('feedback')->causedBy($by)->withProperties(['feedback' => $id, 'status' => $status])->log('feedback status');
    }

    private function owners()
    {
        return User::withoutGlobalScopes()->whereIn('id', DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', 'owner')->where('model_type', User::class)->pluck('model_id'))->get();
    }
}
