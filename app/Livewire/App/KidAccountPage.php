<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Services\Kid\KidAccount;
use App\Support\Ar;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * UPDATE-08 W4 «حساب للطفل» — the guardian (or teacher / group manager) opens a sign-in for the child WITHOUT a phone:
 * a username + 4-digit PIN, or a QR to show / print (change it = every device signed in by it is signed out; close it =
 * the child cannot sign in by QR). Every change audited. The PIN is shown once, right after it is made.
 */
class KidAccountPage extends Component
{
    public Child $child;

    public string $username = '';

    public string $pin = '';

    public ?string $shownPin = null;

    public function mount(Child $child): void
    {
        $this->child = $child;
        abort_unless(KidAccount::canManage(auth()->user(), $child), 403);
        $this->username = (string) $child->kid_username;
    }

    private function guard(): void
    {
        abort_unless(KidAccount::canManage(auth()->user(), $this->child), 403);
    }

    private function log(string $what, array $p = []): void
    {
        activity('kid')->causedBy(auth()->user())->performedOn($this->child)->withProperties($p)->log('kid account: '.$what);
    }

    public function enable(): void
    {
        $this->guard();
        $c = $this->child;
        $u = $c->kid_username ?: $this->suggest();
        $c->forceFill(['kid_account' => true, 'kid_username' => $u])->save();
        $this->username = $u;
        if (! $c->child_pin_hash) {
            $this->newPin();
        }
        if (! $c->kid_token_hash) {
            KidAccount::issueToken($c);
        }
        $this->log('enabled', ['username' => $u]);
        $this->dispatch('toast', msg: 'اتفتح حساب '.$this->first().' ✓');
    }

    public function disable(): void
    {
        $this->guard();
        $this->child->forceFill(['kid_account' => false])->save();
        KidAccount::revokeToken($this->child);
        $this->shownPin = null;
        $this->log('disabled');
        $this->dispatch('toast', msg: 'اتقفل حساب الطفل — أي جهاز داخل بيه خرج');
    }

    public function saveUsername(): void
    {
        $this->guard();
        $this->username = KidAccount::normalizeUsername($this->username);
        $this->validate(['username' => ['required', 'regex:'.KidAccount::USERNAME, Rule::unique('children', 'kid_username')->ignore($this->child->id)]],
            ['username.regex' => 'حروف إنجليزي صغيرة وأرقام بس (٣ لـ ٢٠)، ويبدأ بحرف — زي yousef9', 'username.unique' => 'الاسم ده مستخدم — جرّب اسم تاني'],
            ['username' => 'اسم الدخول']);
        $old = $this->child->kid_username;
        $this->child->forceFill(['kid_username' => $this->username])->save();
        $this->log('username changed', ['old' => $old, 'new' => $this->username]);
        $this->dispatch('toast', msg: 'اتحفظ ✓');
    }

    /** A new PIN: typed by the adult (4 digits) or random; shown once. Changing it signs out every device. */
    public function newPin(): void
    {
        $this->guard();
        $pin = Ar::toWestern(trim($this->pin));
        if ($pin !== '') {
            $this->validate(['pin' => 'regex:/^[0-9٠-٩]{4}$/'], ['pin.regex' => 'الرمز ٤ أرقام'], ['pin' => 'الرمز']);
            if (in_array($pin, ['0000', '1111', '1234', '4321', '2222', '9999'], true)) {
                $this->addError('pin', 'الرمز ده سهل قوي — اختار ٤ أرقام تانيين');

                return;
            }
        } else {
            do {
                $pin = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            } while (preg_match('/^(\d)\1{3}$/', $pin) || in_array($pin, ['1234', '4321'], true));
        }
        KidAccount::setPin($this->child, $pin);
        $this->shownPin = $pin;
        $this->pin = '';
        $this->log('pin changed');
    }

    public function rotateQr(): void
    {
        $this->guard();
        KidAccount::issueToken($this->child);
        $this->log('qr rotated');
        $this->dispatch('toast', msg: 'اتعمل كود جديد ✓ — القديم مبقاش شغال');
    }

    public function revokeQr(): void
    {
        $this->guard();
        KidAccount::revokeToken($this->child);
        $this->log('qr revoked');
        $this->dispatch('toast', msg: 'اتقفل الكود');
    }

    private function first(): string
    {
        return explode(' ', trim($this->child->name))[0];
    }

    /** A free username from the child's code: kid0007, kid0007a … */
    private function suggest(): string
    {
        $base = 'kid'.preg_replace('/\D/', '', (string) $this->child->code);
        $u = $base;
        for ($i = 0; Child::withoutGlobalScopes()->where('kid_username', $u)->where('id', '!=', $this->child->id)->exists(); $i++) {
            $u = $base.chr(97 + $i % 26).($i >= 26 ? $i : '');
        }

        return $u;
    }

    public function render()
    {
        $c = $this->child->fresh();
        $this->child = $c;
        $tok = $c->kid_account ? KidAccount::token($c) : null;

        return view('livewire.app.kid-account', ['c' => $c, 'first' => $this->first(), 'qr' => $tok ? KidAccount::qrSvg($tok) : null,
            'needConfirm' => KidAccount::needsConfirm($c)])
            ->layout('layouts.app', ['child' => $c, 'title' => 'حساب للطفل', 'tab' => 'eval']);
    }
}
