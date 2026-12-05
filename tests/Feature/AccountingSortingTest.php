<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PortalWebsiteService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class AccountingSortingTest extends TestCase
{
    use RefreshDatabase;

    public function test_accounting_invoices_are_sorted_by_day_and_time_ascending(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $mockPortal = Mockery::mock(PortalWebsiteService::class);
        $mockPortal->shouldReceive('getBranches')->andReturn([
            ['id' => 5, 'name' => '5 Mərtəbə Filialı'],
        ]);
        $mockPortal->shouldReceive('getAccountingReport')->andReturn([
            'connected' => true,
            'sales' => [
                ['id' => 30, 'date' => '05.12.2026', 'time' => '18:30', 'game_name' => 'Oyun C', 'player_count' => 4, 'price_per_person' => 25, 'total_price' => 100],
                ['id' => 10, 'date' => '02.12.2026', 'time' => '14:00', 'game_name' => 'Oyun B', 'player_count' => 4, 'price_per_person' => 25, 'total_price' => 100],
                ['id' => 20, 'date' => '02.12.2026', 'time' => '9:30',  'game_name' => 'Oyun A', 'player_count' => 4, 'price_per_person' => 25, 'total_price' => 100],
                ['id' => 40, 'date' => '05.12.2026', 'time' => '12:00', 'game_name' => 'Oyun D', 'player_count' => 4, 'price_per_person' => 25, 'total_price' => 100],
            ],
            'summary' => ['total_sales' => 4],
        ]);
        $mockPortal->shouldReceive('enrichSalesWithIndividualDiscounts')
            ->andReturnUsing(fn (array $sales) => $sales);

        $this->app->instance(PortalWebsiteService::class, $mockPortal);

        $resp = $this->actingAs($admin)->get(route('accounting.index', [
            'branch_id' => 5,
            'month' => '2026-12',
        ]));

        $resp->assertOk();
        $sales = $resp->viewData('sales');

        $this->assertSame([20, 10, 40, 30], array_column($sales, 'id'));
        $this->assertSame([1, 2, 3, 4], array_column($sales, 'row_number'));
    }
}
