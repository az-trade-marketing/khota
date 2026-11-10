<?php

namespace App\Livewire\Admin;

use App\Models\Child;
use App\Services\Settings;
use App\Support\Form;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Fees (optional module, CLAUDE.md §4): monthly amount per child, payments, unpaid list. No online gateway. */
#[Layout('layouts.admin', ['title' => 'الرسوم'])]
class Fees extends Component
{
    #[Url]
    public string $period = '';

    #[Url(except: 'all')]
    public string $show = 'all';

    public ?int $paying = null;

    public array $p = [];

    public string $defaultAmount = '';

    public bool $showPay = false;

    public const METHODS = ['cash' => 'كاش', 'instapay' => 'إنستاباي', 'wallet' => 'محفظة', 'other' => 'أخرى'];

    public function mount(Settings $s): void
    {
        abort_unless(auth()->user()->can('fees.manage') && $s->get('fees_enabled'), 403);
        $this->period = $this->period ?: now()->format('Y-m');
        $this->defaultAmount = (string) ($s->get('fee_default', 0) ?: '');
    }

    public function generate(Settings $s): void
    {
        $d = Form::normalize(['a' => $this->defaultAmount]);
        $amount = (float) ($d['a'] ?? 0);
        if ($amount <= 0) {
            $this->addError('defaultAmount', 'اكتب قيمة الاشتراك الشهري.');

            return;
        }
        $s->set('fee_default', $amount);
        foreach (Child::where('status', 'active')->pluck('id') as $id) {
            DB::table('fees')->insertOrIgnore(['child_id' => $id, 'period' => $this->period, 'amount' => $amount, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->dispatch('toast', msg: 'اتعملت رسوم الشهر ✓');
    }

    public function pay(int $feeId): void
    {
        $f = DB::table('fees')->find($feeId);
        $this->paying = $feeId;
        $this->p = ['amount' => (float) $f->amount - (float) $f->paid_amount, 'method' => 'cash', 'note' => ''];
        $this->showPay = true;
    }

    public function savePay(): void
    {
        $d = Form::normalize($this->p, [], ['method', 'note']);
        $this->p = $d;
        $this->validate(['p.amount' => 'required|numeric|min:0.01|max:100000', 'p.method' => 'required|in:cash,instapay,wallet,other', 'p.note' => 'nullable|string|max:200']);
        DB::transaction(function () use ($d) {
            $f = DB::table('fees')->lockForUpdate()->find($this->paying);
            $no = $f->receipt_no ?: 'RC-'.now()->format('ym').'-'.str_pad((string) (DB::table('fees')->whereNotNull('receipt_no')->count() + 1), 4, '0', STR_PAD_LEFT);
            DB::table('fees')->where('id', $f->id)->update(['paid_amount' => (float) $f->paid_amount + (float) $d['amount'], 'paid_at' => now(), 'method' => $d['method'],
                'receipt_no' => $no, 'collected_by' => auth()->id(), 'note' => $d['note'], 'updated_at' => now()]);
            activity('fees')->causedBy(auth()->user())->withProperties(['fee_id' => $f->id, 'amount' => $d['amount'], 'method' => $d['method']])->log('payment recorded');
        });
        $this->showPay = false;
    }

    public function render()
    {
        $q = DB::table('fees')->join('children', 'children.id', '=', 'fees.child_id')->leftJoin('halaqat', 'halaqat.id', '=', 'children.halaqa_id')
            ->where('fees.period', $this->period)->select(['fees.*', 'children.name as child', 'halaqat.name as halaqa'])->orderBy('children.name');
        if ($this->show === 'unpaid') {
            $q->whereColumn('fees.paid_amount', '<', 'fees.amount');
        }
        $rows = $q->get();
        $tot = DB::table('fees')->where('period', $this->period)->selectRaw('SUM(amount) a, SUM(paid_amount) p, COUNT(*) n, SUM(CASE WHEN paid_amount < amount THEN 1 ELSE 0 END) u')->first();

        return view('livewire.admin.fees', compact('rows', 'tot'));
    }
}
