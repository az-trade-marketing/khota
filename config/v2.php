<?php

/*
 * UPDATE-09 «خُطى v2» — the simple path. Numbers here are documented in DECISIONS.md (UPDATE-09 W2/W3).
 */
return [
    // Result screen: the pre-selected answer to «إيه رأيك في حفظه؟» from the words the listener tapped.
    // 0 marks → ممتاز · up to `good_per_3` marks per ~3 ayat (at least 1 «block» of 3) → كويس · more → يعيده بكرة.
    'rating' => [
        'good_per_3' => 2,
    ],
    // Each tapped word = one «نسيان» error (cost from error_types, normally 1) → auto score = 10 − Σ cost (§5.2).
    // The three answers are quality bands on the SAME 0..10 score that feeds strength, plan and evaluation:
    //   ممتاز  → final = clamp(auto, 9, 10)      (grade ممتاز; q ≥ 9.5 when nothing was marked → stability × 2.5)
    //   كويس   → final = clamp(auto, 6.5, 8.75)  (memorised; q ≥ 6 → × 1.3, q ≥ 8 → × 2.2)
    //   يعيده  → final = min(auto, 5)            (q < 6 → NOT memorised → the same part is tomorrow's part, the rest shifts)
    'bands' => [
        'excellent' => [9.0, 10.0],
        'good' => [6.5, 8.75],
        'again' => [0.0, 5.0],
    ],
    // Reading a stored score back as one of the three words (schedule «past day», «إمبارح: … · كويس»).
    'labels' => [[9.0, 'ممتاز'], [6.0, 'كويس'], [0.0, 'يعيده بكرة']],
    // «الجدول»: how far the finish-date projection looks ahead (days).
    'horizon_days' => 1100,
    // W4 «؟» on every v2 screen: 2–3 short lines + the ONE gesture that matters there (tiny looping CSS/SVG, no network).
    'help' => [
        'today' => ['النهارده', ['دوس «ابدأ» وهنمشي معاك ٣ خطوات: اسمع، احفظ، سمّع.', 'بعد الحفظ فيه مراجعة صغيرة — دوس «راجع».', 'لو عندك أكتر من طفل، اختار اسمه من فوق.'], 'tap'],
        'listen' => ['اسمع', ['الآيات الملوّنة في المصحف هي حفظ النهارده.', 'اختار يتكرر كام مرة، واسمع وبص في المصحف.', 'لما تحس إنك سمعت كفاية دوس «التالي».'], 'listen'],
        'memorise' => ['احفظ', ['دوس «خبّي الكلام» وجرّب تقول من غير ما تبص.', 'لو نسيت، المس الآية تظهر لحظة.', 'لما تحفظ دوس «حفظت — التالي».'], 'tap'],
        'recite' => ['سمّع', ['خلّيه يقول الآيات وإنت متابع في المصحف.', 'لو غلط في كلمة، المسها — تتلوّن أحمر. المسها تاني تشيلها.', 'في الآخر دوس «خلّص التسميع».'], 'word'],
        'result' => ['النتيجة', ['اخترنالك تقييم على حسب الغلطات — غيّره لو شايف غير كده.', '«يعيده بكرة» يخلّي نفس الجزء بكرة، والباقي يتأخر يوم.', 'دوس «تمام، احفظ».'], 'tap'],
        'schedule' => ['الجدول', ['كل يوم هيحفظ إيه ويراجع إيه.', 'دوس على أي يوم جاي عشان تغيّره: أكتر، أقل، إجازة، أو مراجعة بس.', 'باقي الأيام بتتظبط لوحدها.'], 'plusminus'],
    ],
    // Undo toast after a schedule edit (seconds).
    'undo_seconds' => 10,
];
