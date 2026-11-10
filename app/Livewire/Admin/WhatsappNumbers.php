<?php

namespace App\Livewire\Admin;

use App\Models\WhatsappNumber;
use App\Services\WhatsApp\Sender;
use App\Support\Form;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** «ربط واتساب» (CLAUDE.md §8): several numbers (Cloud API, Coexistence), each assigned to services with an approved template. */
#[Layout('layouts.admin', ['title' => 'ربط واتساب'])]
class WhatsappNumbers extends Component
{
    public bool $showForm = false;

    public ?int $editing = null;

    public array $f = [];

    public string $testTo = '';

    public const SERVICES = ['reports' => 'التقارير الأسبوعية', 'alerts' => 'التنبيهات', 'otp' => 'لينكات الدخول'];

    public function mount(): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);
    }

    public function create(): void
    {
        $this->editing = null;
        $this->f = ['label' => '', 'display_number' => '', 'phone_number_id' => '', 'token' => '', 'services' => [], 'templates' => ['reports' => '', 'alerts' => '', 'otp' => ''], 'lang' => 'ar', 'active' => true];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $n = WhatsappNumber::findOrFail($id);
        $this->editing = $id;
        $this->f = ['label' => $n->label, 'display_number' => $n->display_number, 'phone_number_id' => $n->phone_number_id, 'token' => '',
            'services' => $n->services ?? [], 'templates' => array_merge(['reports' => '', 'alerts' => '', 'otp' => ''], $n->templates ?? []), 'lang' => $n->lang, 'active' => $n->active];
        $this->showForm = true;
    }

    public function save(): void
    {
        $d = Form::normalize($this->f, ['active'], ['label', 'display_number', 'phone_number_id', 'token', 'lang']);
        $this->f = $d;
        $this->validate(['f.label' => 'required|string|max:60', 'f.display_number' => 'required|string|max:20', 'f.phone_number_id' => 'required|string|max:40',
            'f.token' => ($this->editing ? 'nullable' : 'required').'|string|max:1000', 'f.services' => 'array', 'f.lang' => 'required|string|max:10']);
        $data = ['label' => $d['label'], 'display_number' => Phone::normalize($d['display_number']) ?? $d['display_number'], 'phone_number_id' => $d['phone_number_id'],
            'services' => array_values(array_intersect($d['services'] ?? [], array_keys(self::SERVICES))), 'templates' => array_filter($d['templates'] ?? []), 'lang' => $d['lang'], 'active' => $d['active']];
        if (! empty($d['token'])) {
            $data['token'] = $d['token'];
        }
        $n = $this->editing ? tap(WhatsappNumber::findOrFail($this->editing))->update($data) : WhatsappNumber::create($data);
        activity('whatsapp')->causedBy(auth()->user())->performedOn($n)->withProperties(['services' => $data['services']])->log('whatsapp number saved');
        $this->showForm = false;
    }

    public function test(int $id, Sender $s): void
    {
        $n = WhatsappNumber::findOrFail($id);
        $svc = ($n->services ?? [])[0] ?? null;
        $ok = $svc && $this->testTo && $s->sendTemplate($svc, $this->testTo, [auth()->user()->name, 'تجربة', '١', '١٠'], auth()->id());
        $this->dispatch('toast', msg: $ok ? 'اتبعتت رسالة التجربة ✓' : 'الإرسال فشل — راجع سجل الرسائل تحت.');
    }

    public function render()
    {
        return view('livewire.admin.whatsapp', [
            'rows' => WhatsappNumber::orderBy('id')->get(),
            'log' => DB::table('message_log')->latest('id')->limit(15)->get(),
        ]);
    }
}
