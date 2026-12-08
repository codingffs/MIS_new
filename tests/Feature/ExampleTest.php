<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_redirects_to_admin_panel(): void
    {
        $this->get('/')->assertRedirect('/admin');
    }

    public function test_admin_auth_and_error_pages_load(): void
    {
        $this->get('/admin/login')->assertStatus(200);
        $this->get('/admin/password-reset/request')->assertStatus(200);
        $this->get('/this-page-does-not-exist-404')->assertStatus(404);
    }

    public function test_authenticated_admin_can_access_all_mis_pages(): void
    {
        $admin = User::where('can_access_users', true)->first();
        $this->assertNotNull($admin);

        $this->actingAs($admin);

        foreach ([
            '/admin',
            '/admin/profile',
            '/admin/firms',
            '/admin/firms/create',
            '/admin/firms/1/edit',
            '/admin/subsidy-files',
            '/admin/subsidy-files/create',
            '/admin/subsidy-files/1/edit',
            '/admin/users',
            '/admin/users/create',
            '/admin/users/1/edit',
        ] as $url) {
            $this->get($url)->assertStatus(200);
        }
    }

    public function test_module_permissions_enforce_403_when_disabled(): void
    {
        $staff = User::where('can_access_users', false)->first();
        $this->assertNotNull($staff);

        $this->actingAs($staff);

        $this->get('/admin/users')->assertStatus(403);
        $this->get('/admin/firms')->assertStatus(200);
        $this->get('/admin/subsidy-files')->assertStatus(200);
    }
}
