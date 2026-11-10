<?php

use App\Support\Form;

test('form normaliser handles browser-shaped payloads', function () {
    $n = Form::normalize(['a' => '', 'b' => '12', 'c' => '٣٫٥', 'd' => 'on', 'e' => '0', 'm' => '01012345670', 'f' => '  x '], ['d'], ['m']);
    expect($n)->toBe(['a' => null, 'b' => 12, 'c' => 3.5, 'd' => true, 'e' => 0, 'm' => '01012345670', 'f' => 'x']);
    expect(Form::normalize(['m' => '01012345670'])['m'])->toBe('01012345670'); // leading zero kept as string
});
