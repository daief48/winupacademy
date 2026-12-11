<?php

namespace Database\Seeders;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    use \Database\Seeders\Concerns\DemoDataOnly;

    public function run(): void
    {
        if (! $this->demoAllowed()) {
            return;
        }

        // DEMO coupon: 10% off. Disable or delete in admin before launch if not wanted.
        Coupon::firstOrCreate(['code' => 'WINUP10'], [
            'type' => CouponType::Percent,
            'value' => 10,
            'is_active' => true,
        ]);
    }
}
