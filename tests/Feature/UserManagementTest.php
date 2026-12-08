<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Instructor;
use App\Models\Tenant;
use App\Models\User;
use App\Support\CountryProfile;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch1;
    protected Branch $branch2;
    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->tenant = Tenant::create([
            'name' => config('branding.name'),
            'slug' => 'driving-school-suite',
            'email' => CountryProfile::demoEmail('admin'),
            'phone' => CountryProfile::phone(),
            'status' => 'active',
            'subscription_plan' => 'Enterprise',
            'subscription_status' => 'active',
        ]);

        $this->branch1 = Branch::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Main Branch',
            'code' => 'HQ-01',
            'is_main_branch' => true,
            'status' => 'active',
        ]);

        $this->branch2 = Branch::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'East Branch',
            'code' => 'BR-02',
            'is_main_branch' => false,
            'status' => 'active',
        ]);

        $this->owner = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch1->id,
            'name' => 'Owner Admin',
            'email' => CountryProfile::demoEmail('owner'),
            'password' => bcrypt('password123'),
            'role_slug' => 'business_owner',
            'is_active' => true,
        ]);
        $this->owner->syncRoles(['business_owner']);
    }

    public function test_business_owner_can_view_users_directory(): void
    {
        $response = $this->actingAs($this->owner)->get('/users');

        $response->assertStatus(200);
        $response->assertSeeText('Staff & User Management');
        $response->assertSee('Owner Admin');
        $response->assertSee('Total Users');
    }

    public function test_business_owner_can_create_new_staff_user(): void
    {
        $staffEmail = CountryProfile::demoEmail('pooja.sharma');
        $userData = [
            'name' => 'Pooja Sharma',
            'email' => $staffEmail,
            'phone' => '9888877777',
            'role_slug' => 'branch_manager',
            'branch_id' => $this->branch1->id,
            'branches' => [$this->branch1->id, $this->branch2->id],
            'password' => 'secret123',
            'is_active' => '1',
        ];

        $response = $this->actingAs($this->owner)->post('/users', $userData);

        $response->assertRedirect('/users');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'tenant_id' => $this->tenant->id,
            'name' => 'Pooja Sharma',
            'email' => $staffEmail,
            'role_slug' => 'branch_manager',
            'is_active' => true,
        ]);

        $createdUser = User::where('email', $staffEmail)->first();
        $this->assertNotNull($createdUser);
        $this->assertTrue(Hash::check('secret123', $createdUser->password));
        $this->assertCount(2, $createdUser->branches);
    }

    public function test_creating_instructor_user_automatically_creates_instructor_record(): void
    {
        $instEmail = CountryProfile::demoEmail('ravi.instructor');
        $userData = [
            'name' => 'Ravi Instructor',
            'email' => $instEmail,
            'phone' => '9811122233',
            'role_slug' => 'instructor',
            'branch_id' => $this->branch1->id,
            'branches' => [$this->branch1->id],
            'password' => 'instructor123',
            'license_number' => 'DL-2024-9988',
            'is_active' => '1',
        ];

        $response = $this->actingAs($this->owner)->post('/users', $userData);

        $response->assertRedirect('/users');
        $this->assertDatabaseHas('users', [
            'email' => $instEmail,
            'role_slug' => 'instructor',
        ]);

        $createdUser = User::where('email', $instEmail)->first();
        $this->assertNotNull($createdUser);

        // Verify Instructor table entry
        $this->assertDatabaseHas('instructors', [
            'tenant_id' => $this->tenant->id,
            'user_id' => $createdUser->id,
            'name' => 'Ravi Instructor',
            'email' => $instEmail,
        ]);
    }

    public function test_business_owner_can_update_user_and_toggle_status(): void
    {
        $staff = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch1->id,
            'name' => 'Arun Staff',
            'email' => CountryProfile::demoEmail('arun'),
            'phone' => '9123456789',
            'role_slug' => 'admission_executive',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        // 1. Update User
        $updatedEmail = CountryProfile::demoEmail('arun.updated');
        $response = $this->actingAs($this->owner)->post("/users/{$staff->id}", [
            'name' => 'Arun Kumar Updated',
            'email' => $updatedEmail,
            'phone' => '9999988888',
            'role_slug' => 'branch_manager',
            'branch_id' => $this->branch2->id,
            'branches' => [$this->branch2->id],
            'is_active' => '1',
        ]);

        $response->assertRedirect('/users');
        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'name' => 'Arun Kumar Updated',
            'email' => $updatedEmail,
            'role_slug' => 'branch_manager',
            'branch_id' => $this->branch2->id,
        ]);

        // 2. Toggle Status
        $toggleResponse = $this->actingAs($this->owner)->post("/users/{$staff->id}/toggle");
        $toggleResponse->assertSessionHas('success');
        $this->assertFalse((bool)$staff->fresh()->is_active);

        // 3. Reset Password
        $passResponse = $this->actingAs($this->owner)->post("/users/{$staff->id}/password", [
            'password' => 'newSecretPass456',
            'password_confirmation' => 'newSecretPass456',
        ]);
        $passResponse->assertSessionHas('success');
        $this->assertTrue(Hash::check('newSecretPass456', $staff->fresh()->password));
    }
}
