<?php

namespace App\Livewire\Admin;

use App\Models\Child;
use App\Models\Halaqa;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'لوحة التحكم'])]
class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.admin.dashboard', [
            'counts' => [
                'الأطفال' => Child::where('status', 'active')->count(),
                'الحلقات' => Halaqa::where('active', true)->count(),
                'المحفظين' => User::role('teacher')->count(),
                'أولياء الأمور' => User::role('parent')->count(),
            ],
            'setupNeeded' => ! app(\App\Services\Settings::class)->get('setup_done') && Halaqa::count() === 0,
        ]);
    }
}
