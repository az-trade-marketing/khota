<?php

namespace App\Livewire\Admin;

use App\Services\Brand;
use App\Services\BrandIcons;
use App\Services\Settings;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/** «هوية البرنامج» — OWNER ONLY (UPDATE-01 W8). */
#[Layout('layouts.admin', ['title' => 'هوية البرنامج'])]
class Identity extends Component
{
    use WithFileUploads;

    public string $nameAr = '';

    public string $nameEn = '';

    public string $primary = '';

    public $logo;

    public function mount(): void
    {
        abort_unless(auth()->user()->hasRole('owner'), 403);
        $this->nameAr = Brand::name();
        $this->nameEn = Brand::latin();
        $this->primary = Brand::primary();
    }

    public function save(Settings $s): void
    {
        abort_unless(auth()->user()->hasRole('owner'), 403);
        $this->validate(['nameAr' => 'required|string|max:30', 'nameEn' => 'required|string|max:30', 'primary' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo' => 'nullable|file|max:2048|mimes:png,svg'], [], ['nameAr' => 'الاسم بالعربي', 'nameEn' => 'الاسم باللاتيني', 'logo' => 'الشعار']);
        $vals = ['product_name_ar' => trim($this->nameAr), 'product_name_en' => trim($this->nameEn), 'product_primary' => strtoupper($this->primary)];
        if ($this->logo) {
            $ext = strtolower($this->logo->getClientOriginalExtension()) === 'svg' ? 'svg' : 'png';
            if ($ext === 'png') {
                [$w, $h] = getimagesize($this->logo->getRealPath()) ?: [0, 0];
                if (min($w, $h) < 512) {
                    $this->addError('logo', 'الشعار PNG لازم يكون ٥١٢ بكسل على الأقل.');

                    return;
                }
            } elseif (! str_contains((string) file_get_contents($this->logo->getRealPath()), '<svg')) {
                $this->addError('logo', 'ملف SVG مش صالح.');

                return;
            }
            $path = $this->logo->storeAs('brand', 'logo.'.$ext, 'public');
            try {
                BrandIcons::generate(storage_path('app/public/'.$path), $vals['product_primary']);
            } catch (\Throwable $e) {
                $this->addError('logo', 'معرفناش نقرا الشعار — جرّب PNG.');

                return;
            }
            $vals['product_logo'] = $path;
            $vals['product_logo_v'] = time();
        } elseif ($s->get('product_logo') && $s->get('product_primary') !== $vals['product_primary']) {
            BrandIcons::generate(storage_path('app/public/'.$s->get('product_logo')), $vals['product_primary']);
            $vals['product_logo_v'] = time();
        }
        $s->setMany($vals);
        activity('identity')->causedBy(auth()->user())->withProperties(collect($vals)->except('product_logo_v')->all())->log('product identity changed');
        $this->logo = null;
        $this->dispatch('toast', msg: 'اتحفظت هوية البرنامج ✓');
    }

    public function removeLogo(Settings $s): void
    {
        abort_unless(auth()->user()->hasRole('owner'), 403);
        Storage::disk('public')->deleteDirectory('brand');
        $s->setMany(['product_logo' => null, 'product_logo_v' => null]);
    }

    public function render()
    {
        return view('livewire.admin.identity');
    }
}
