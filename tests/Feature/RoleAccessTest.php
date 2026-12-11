<?php

use App\Models\DailyLog;
use App\Models\MediaAttachment;
use App\Models\SiteRequest;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\ConstructionDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        AdminUserSeeder::class,
        ConstructionDataSeeder::class,
    ]);
});

function roleUser(string $email): User
{
    return User::where('email', $email)->firstOrFail();
}

test('site manager dashboard is role-scoped', function (): void {
    $this->actingAs(roleUser('tariq.m@odconstruction.local'))
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Site Operations Dashboard')
        ->assertSee('My Workload');
});

test('site manager only accesses demands, utilizations, and requests modules', function (): void {
    $sm = roleUser('tariq.m@odconstruction.local');
    $this->actingAs($sm);

    // Allowed modules
    $this->get('/dashboard')->assertOk();
    $this->get('/demands')->assertOk();
    $this->get('/utilizations')->assertOk();
    $this->get('/requests')->assertOk();

    // Everything else is forbidden (including ledgers)
    foreach (['/sites', '/projects', '/daily-logs', '/media', '/documents', '/stages', '/timelines', '/reports', '/approvals', '/users', '/settings', '/export/daily-logs', '/demands/ledger', '/utilizations/ledger'] as $uri) {
        $this->get($uri)->assertForbidden();
    }
});

test('site manager is blocked from management modules', function (string $uri): void {
    $this->actingAs(roleUser('tariq.m@odconstruction.local'))
        ->get($uri)
        ->assertForbidden();
})->with([
    'settings' => '/settings',
    'users' => '/users',
    'reports' => '/reports',
    'approvals queue' => '/approvals',
    'csv export' => '/export/daily-logs',
    'pdf report' => '/reports/pdf',
]);

test('site manager cannot submit a request for an unauthorized site', function (): void {
    $this->actingAs(roleUser('tariq.m@odconstruction.local'))
        ->post(route('requests.store'), [
            'site_id' => 2,
            'category' => 'Equipment',
            'title' => 'Out-of-scope request',
            'priority' => 'high',
            'description' => 'Attempting to submit for a site the manager cannot access.',
        ]);

    $this->assertDatabaseMissing('site_requests', ['title' => 'Out-of-scope request']);
});

test('site manager cannot read another site\'s daily log', function (): void {
    $logOnSiteTwo = DailyLog::where('site_id', 2)->firstOrFail();

    $this->actingAs(roleUser('tariq.m@odconstruction.local'))
        ->get(route('daily-logs.show', $logOnSiteTwo->id))
        ->assertForbidden();
});

test('site manager cannot fetch media outside their sites', function (): void {
    $attachment = MediaAttachment::where('site_id', 2)->firstOrFail();

    $this->actingAs(roleUser('tariq.m@odconstruction.local'))
        ->get(route('media.file', $attachment->id))
        ->assertForbidden();
});

test('hod sees all sites and approvals but not admin modules', function (): void {
    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/sites')
        ->assertOk()
        ->assertSee('Site Alpha')
        ->assertSee('Commercial Tower B')
        ->assertSee('Capital Heights');

    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/approvals')
        ->assertOk();

    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/reports')
        ->assertOk();

    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/settings')
        ->assertForbidden();

    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/users')
        ->assertForbidden();
});

test('project manager is isolated to assigned projects', function (): void {
    $pm = User::factory()->create([
        'name' => 'Test PM',
        'email' => 'pm.test@odconstruction.local',
        'role' => 'Project Manager',
        'status' => 'active',
    ]);
    $pm->projects()->sync([1]);

    $this->actingAs($pm)
        ->get('/projects')
        ->assertOk()
        ->assertSee('Lahore Civic Complex')
        ->assertDontSee('Gulberg Commercial Plaza');

    $this->actingAs($pm)
        ->get('/sites/1')
        ->assertOk();

    $this->actingAs($pm)
        ->get('/sites/2')
        ->assertForbidden();

    $this->actingAs($pm)
        ->get('/settings')
        ->assertForbidden();
});

test('project manager cannot approve operational records', function (): void {
    $pm = User::factory()->create([
        'name' => 'Test PM 2',
        'email' => 'pm.test2@odconstruction.local',
        'role' => 'Project Manager',
        'status' => 'active',
    ]);
    $pm->projects()->sync([1]);

    $request = SiteRequest::create([
        'site_id' => 1,
        'requested_by_user_id' => roleUser('tariq.m@odconstruction.local')->id,
        'code' => 'REQ-TEST-001',
        'category' => 'Safety',
        'title' => 'PM approval attempt',
        'priority' => 'medium',
        'description' => 'Should not be reviewable by a project manager.',
        'status' => 'pending',
    ]);

    $this->actingAs($pm)
        ->post(route('requests.review', $request->id), [
            'decision' => 'approved',
            'hod_remarks' => 'Attempted approval.',
        ])
        ->assertForbidden();
});

test('admin retains full access', function (): void {
    $this->actingAs(roleUser('admin@mail.com'))
        ->get('/settings')
        ->assertOk();

    $this->actingAs(roleUser('admin@mail.com'))
        ->get('/users')
        ->assertOk();

    $this->actingAs(roleUser('admin@mail.com'))
        ->get('/sites/2')
        ->assertOk();
});

test('upper roles can access ledgers', function (): void {
    // HOD
    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/demands/ledger')
        ->assertOk();

    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/utilizations/ledger')
        ->assertOk();

    // Administrator
    $this->actingAs(roleUser('admin@mail.com'))
        ->get('/demands/ledger')
        ->assertOk();

    $this->actingAs(roleUser('admin@mail.com'))
        ->get('/utilizations/ledger')
        ->assertOk();
});

test('progress report is accessible to upper roles only', function (): void {
    // HOD
    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/reports/progress')
        ->assertOk();

    // Administrator
    $this->actingAs(roleUser('admin@mail.com'))
        ->get('/reports/progress')
        ->assertOk();

    // Site Manager - forbidden
    $this->actingAs(roleUser('tariq.m@odconstruction.local'))
        ->get('/reports/progress')
        ->assertForbidden();
});
