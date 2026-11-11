<?php

namespace Database\Seeders;

use App\Support\Protection;
use Illuminate\Database\Seeder;

/** UPDATE-02 W1: every seeder runs blind to onboard/protected rows and may not write to them. */
abstract class GuardedSeeder extends Seeder
{
    public function __invoke(array $parameters = [])
    {
        return Protection::guard(fn () => parent::__invoke($parameters));
    }
}
