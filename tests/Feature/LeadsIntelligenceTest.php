<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\IntelAgent;
use App\Models\IntelProperty;
use App\Models\IntelPropertyDemand;
use App\Models\Role;
use App\Models\User;
use App\Services\Intelligence\PriceNormalizationService;
use Database\Seeders\IntelLocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LeadsIntelligenceTest extends TestCase
{
    use RefreshDatabase;

    protected function makeSuperAdmin(): User
    {
        $role = Role::firstOrCreate(
            ['slug' => UserRole::SUPER_ADMIN->value],
            ['name' => 'Super Admin', 'scope' => 'global', 'is_system' => true]
        );

        $user = User::withoutGlobalScopes()->create([
            'name' => 'Super Admin',
            'email' => 'superadmin-intel@propertycruise.com',
            'password' => Hash::make('Password123!'),
            'user_type' => UserType::PLATFORM,
            'is_active' => true,
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_price_normalization_engine_calculations_and_suspicious_flags(): void
    {
        $svc = app(PriceNormalizationService::class);

        $lac = $svc->normalize('450 Lac', 450, 'Lac', 'PKR', 26, 'Marla');
        $this->assertSame(45000000.0, $lac['normalized_amount']);
        $this->assertSame('PKR', $lac['currency']);
        $this->assertFalse($lac['is_suspicious']);
        $this->assertNotNull($lac['price_per_sqft']);

        $crore = $svc->normalize('4.5 Crore', 4.5, 'Crore', 'PKR');
        $this->assertSame(45000000.0, $crore['normalized_amount']);

        $aed = $svc->normalize('15 Million AED', 15, 'Million', 'AED');
        $this->assertSame(15000000.0, $aed['normalized_amount']);
        $this->assertSame('AED', $aed['currency']);

        $unknown = $svc->normalize('450', 450, null, 'PKR');
        $this->assertNull($unknown['normalized_amount']);
        $this->assertTrue($unknown['is_suspicious']);
    }

    public function test_unauthorized_b2b_user_cannot_access_leads_intelligence(): void
    {
        $b2b = User::withoutGlobalScopes()->create([
            'name' => 'B2B Staff',
            'email' => 'staff-intel@propertycruise.com',
            'password' => Hash::make('Password123!'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
        ]);

        $this->actingAs($b2b)->get(route('admin.intel.dashboard'))->assertStatus(403);
    }

    public function test_ingest_duplicate_detection_and_demand_history_timeline(): void
    {
        $this->seed(IntelLocationSeeder::class);
        $admin = $this->makeSuperAdmin();

        $msg1 = "DHA Phase 7\nY-3601/18 @ 450 Lac (Corner 26 Marla)\nU-1290/15 @ 410 Lac (Possession)\nX-1552/58 @ 235 Lac Offer Required\nAli\n03214739748";
        $this->actingAs($admin)->post(route('admin.intel.ingest'), ['raw_message' => $msg1])->assertRedirect();

        $this->assertDatabaseCount('intel_properties', 3);
        $this->assertDatabaseCount('intel_agents', 1);

        $prop = IntelProperty::where('plot_number', '3601/18')->firstOrFail();
        $this->assertSame(45000000.0, (float) $prop->latest_demand_normalized);
        $this->assertTrue((bool) $prop->features->is_corner);
        $this->assertSame('26 Marla', $prop->size_raw);

        // Second message from another agent on the SAME plot with lower demand (440 Lac)
        $msg2 = "DHA 7 Y Block Plot 3601/18 Demand 440 Lac\nBilal\n03001234567";
        $this->actingAs($admin)->post(route('admin.intel.ingest'), ['raw_message' => $msg2])->assertRedirect();

        // Master property count stays 3 (merged into same master property!), 2 agents attached
        $this->assertDatabaseCount('intel_properties', 3);
        $this->assertDatabaseCount('intel_agents', 2);

        $prop->refresh();
        $this->assertSame(44000000.0, (float) $prop->latest_demand_normalized);
        $this->assertSame(2, $prop->agents()->count());

        $latestDemand = IntelPropertyDemand::where('intel_property_id', $prop->id)->latest('id')->firstOrFail();
        $this->assertSame(45000000.0, (float) $latestDemand->previous_amount);
        $this->assertSame(-1000000.0, (float) $latestDemand->change_amount);
    }

    public function test_search_dashboard_review_agents_locations_and_exports_work(): void
    {
        $this->seed(IntelLocationSeeder::class);
        $admin = $this->makeSuperAdmin();

        $this->actingAs($admin)->post(route('admin.intel.ingest'), [
            'raw_message' => "DHA Phase 7\nY-3601/18 @ 450 Lac\nAli 03214739748",
        ]);

        $this->actingAs($admin)->get(route('admin.intel.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.intel.search', ['plot_number' => '3601/18']))->assertOk()->assertSee('3601/18');
        $this->actingAs($admin)->get(route('admin.intel.review'))->assertOk();
        $this->actingAs($admin)->get(route('admin.intel.agents'))->assertOk()->assertSee('+923214739748');
        $this->actingAs($admin)->get(route('admin.intel.locations'))->assertOk()->assertSee('Pakistan');

        $this->actingAs($admin)->get(route('admin.intel.export_properties'))->assertOk();
        $this->actingAs($admin)->get(route('admin.intel.export_agents'))->assertOk();
        $this->actingAs($admin)->get(route('admin.intel.export_demands'))->assertOk();
    }
}
