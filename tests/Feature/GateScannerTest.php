<?php

namespace Tests\Feature;

use App\Models\CdoRecord;
use App\Models\Gate;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\VehiclePassService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GateScannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_signed_pass_is_granted_and_recorded(): void
    {
        $employee = CdoRecord::factory()->create(['status' => 'Active']);
        $vehicle = $this->createVehicle($employee);
        $gate = Gate::create(['name' => 'North Gate', 'is_active' => true]);
        $guard = User::factory()->create(['role' => 'Guard']);
        $code = app(VehiclePassService::class)->issue($vehicle);

        $this->actingAs($guard)
            ->postJson(route('gate-scanner.scan'), ['gate_id' => $gate->id, 'code' => $code])
            ->assertOk()
            ->assertJson([
                'access_status' => 'granted',
                'scan_result' => 'PASS',
                'plate_number' => $vehicle->plate_number,
                'employee_name' => $employee->name,
            ]);

        $this->assertDatabaseHas('gate_scans', [
            'vehicle_id' => $vehicle->id,
            'employee_id' => $employee->id,
            'gate_id' => $gate->id,
            'scanned_by' => $guard->id,
            'scan_result' => 'PASS',
            'access_status' => 'granted',
        ]);
    }

    public function test_invalid_or_revoked_pass_is_denied_and_logged_without_storing_code(): void
    {
        $gate = Gate::create(['name' => 'North Gate', 'is_active' => true]);
        $guard = User::factory()->create(['role' => 'Guard']);
        $invalidCode = 'CDO-QR:v1|1|'.str_repeat('a', 64).'|'.str_repeat('b', 64);

        $this->actingAs($guard)
            ->postJson(route('gate-scanner.scan'), ['gate_id' => $gate->id, 'code' => $invalidCode])
            ->assertOk()
            ->assertJson([
                'access_status' => 'denied',
                'scan_result' => 'FAIL_INVALID',
            ]);

        $this->assertDatabaseHas('gate_scans', [
            'vehicle_id' => null,
            'plate_number' => null,
            'gate_id' => $gate->id,
            'scan_result' => 'FAIL_INVALID',
            'access_status' => 'denied',
        ]);
        $this->assertDatabaseCount('gate_scans', 1);
    }

    public function test_expired_pass_is_denied_and_logged(): void
    {
        $this->travelTo('2026-12-09 12:00:00');
        $employee = CdoRecord::factory()->create(['status' => 'Active']);
        $vehicle = $this->createVehicle($employee, ['expiration_date' => '2026-12-08']);
        $gate = Gate::create(['name' => 'North Gate', 'is_active' => true]);
        $guard = User::factory()->create(['role' => 'Guard']);
        $code = app(VehiclePassService::class)->issue($vehicle);

        $this->actingAs($guard)
            ->postJson(route('gate-scanner.scan'), ['gate_id' => $gate->id, 'code' => $code])
            ->assertOk()
            ->assertJson([
                'access_status' => 'denied',
                'scan_result' => 'FAIL_EXPIRED',
            ]);

        $this->assertDatabaseHas('gate_scans', [
            'vehicle_id' => $vehicle->id,
            'scan_result' => 'FAIL_EXPIRED',
            'access_status' => 'denied',
        ]);
    }

    public function test_renewing_a_pass_invalidates_the_previous_qr_code(): void
    {
        $employee = CdoRecord::factory()->create(['status' => 'Active']);
        $vehicle = $this->createVehicle($employee);
        $gate = Gate::create(['name' => 'North Gate', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'Admin']);
        $passService = app(VehiclePassService::class);
        $oldCode = $passService->issue($vehicle);

        $this->actingAs($admin)
            ->post(route('vehicles.pass.issue', $vehicle))
            ->assertRedirect(route('vehicles.show', $vehicle));

        $vehicle->refresh();
        $newCode = $passService->payload($vehicle);
        $this->assertNotSame($oldCode, $newCode);

        $this->actingAs(User::factory()->create(['role' => 'Guard']))
            ->postJson(route('gate-scanner.scan'), ['gate_id' => $gate->id, 'code' => $oldCode])
            ->assertOk()
            ->assertJson(['access_status' => 'denied', 'scan_result' => 'FAIL_INVALID']);

        $this->actingAs($admin)
            ->get(route('vehicles.show', $vehicle))
            ->assertOk()
            ->assertSee('data:image/svg+xml;base64,', false);
    }

    public function test_inactive_gate_cannot_be_used_to_record_a_scan(): void
    {
        $inactiveGate = Gate::create(['name' => 'Closed Gate', 'is_active' => false]);
        $guard = User::factory()->create(['role' => 'Guard']);

        $this->actingAs($guard)
            ->postJson(route('gate-scanner.scan'), [
                'gate_id' => $inactiveGate->id,
                'code' => 'not-a-valid-code',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('gate_id');

        $this->assertDatabaseCount('gate_scans', 0);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createVehicle(CdoRecord $employee, array $overrides = []): Vehicle
    {
        return Vehicle::create(array_merge([
            'employee_id' => $employee->id,
            'plate_number' => 'QR-'.$employee->id,
            'make' => 'Honda',
            'model' => 'City',
            'color' => 'Blue',
            'vehicle_type' => 'Sedan',
            'registration_date' => '2025-01-01',
            'expiration_date' => '2030-01-01',
            'status' => 'Active',
        ], $overrides));
    }
}
