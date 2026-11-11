<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Support\GroupContext;
use App\Support\Protection;
use Illuminate\Database\Seeder;

/** UPDATE-02 W1: every seeder runs blind to onboard/protected rows and may not write to them. */
abstract class GuardedSeeder extends Seeder
{
    /** Seeders that write demo people/children set this (they run inside the demo group «دار النور»). */
    protected static bool $demoGroup = false;

    public function __invoke(array $parameters = [])
    {
        // UPDATE-02 W2: demo seeders work inside the demo group only (the protected groups are invisible to them)
        $demo = null;
        if (static::$demoGroup) {
            $demo = Group::where('type', 'dar')->where('protected', false)->orderBy('id')->first()
                ?? Group::create(['type' => 'dar', 'name' => 'دار النور', 'protected' => false]);
        }

        return GroupContext::run($demo?->id, fn () => Protection::guard(fn () => parent::__invoke($parameters)));
    }
}
