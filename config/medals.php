<?php

/*
 * UPDATE-07 W5 «أوسمة خُطى» — the approved board (docs/inbox/update-07-ref/design/Medals.png). Texts / on-off can be
 * changed by the platform owner (setting medal_overrides, all groups) and by a group manager (group setting
 * medal_overrides). rule + value decide when it is earned (MedalService::check). Prior balance never earns a medal.
 */
return [
    'tiers' => [
        'bronze' => ['name' => 'برونزي', 'stops' => ['#F0C08C', '#C98A4B', '#8C5A2B'], 'ribbon' => ['#1E6B47', '#123B2E'], 'chip' => ['#F0C08C', '#8C5A2B']],
        'silver' => ['name' => 'فضي', 'stops' => ['#EEF3F6', '#AEB9C0', '#6E7A82'], 'ribbon' => ['#1E6B47', '#123B2E'], 'chip' => ['#EEF3F6', '#6E7A82']],
        'gold' => ['name' => 'ذهبي', 'stops' => ['#FBE3A1', '#E3A53A', '#9A6B12'], 'ribbon' => ['#1E6B47', '#123B2E'], 'chip' => ['#FBE3A1', '#9A6B12']],
        'diamond' => ['name' => 'ماسي', 'stops' => ['#DDF3FC', '#5FB3D9', '#1E5A7A'], 'ribbon' => ['#B8342D', '#8E211C'], 'chip' => ['#DDF3FC', '#1E5A7A']],
    ],
    'list' => [
        'first_step' => ['name' => 'أول خطوة', 'desc' => 'حفظ أول سورة كاملة', 'tier' => 'bronze', 'icon' => 'feet', 'rule' => 'first_surah', 'value' => 1],
        'week_star' => ['name' => 'نجم الأسبوع', 'desc' => '٧ أيام ورا بعض من غير ما يفوّت', 'tier' => 'silver', 'icon' => 'flame', 'rule' => 'streak', 'value' => 7],
        'diligent' => ['name' => 'المواظب', 'desc' => '٣٠ يوم متتالي على الخطة', 'tier' => 'gold', 'icon' => 'calendar', 'rule' => 'streak', 'value' => 30],
        'perfect' => ['name' => 'تسميع متقن', 'desc' => 'تسميع كامل من غير ولا غلطة', 'tier' => 'silver', 'icon' => 'mic', 'rule' => 'perfect', 'value' => 1],
        'juz30' => ['name' => 'حافظ جزء عمّ', 'desc' => '٣٧ سورة كاملة', 'tier' => 'gold', 'icon' => 'book', 'rule' => 'juz', 'value' => 30],
        'juz29' => ['name' => 'حافظ جزء تبارك', 'desc' => '١١ سورة كاملة', 'tier' => 'gold', 'icon' => 'mountain', 'rule' => 'juz', 'value' => 29],
        'retention' => ['name' => 'ثبات الحفظ', 'desc' => 'كل المحفوظ قوته فوق ٨٠٪ لمدة شهر', 'tier' => 'gold', 'icon' => 'shield', 'rule' => 'retention', 'value' => 30],
        'khatm' => ['name' => 'خاتم القرآن', 'desc' => 'إتمام حفظ القرآن الكريم كاملًا', 'tier' => 'diamond', 'icon' => 'crown', 'rule' => 'khatm', 'value' => 114],
    ],
];
