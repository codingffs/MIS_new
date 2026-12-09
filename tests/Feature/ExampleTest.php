<?php

namespace Tests\Feature;

use App\Imports\SubsidyFilesImport;
use App\Models\Firm;
use App\Models\SubsidyFile;
use App\Models\User;
use Maatwebsite\Excel\Facades\Excel;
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

    public function test_excel_import_creates_firm_and_subsidy_file_records(): void
    {
        $tempCsv = tempnam(sys_get_temp_dir(), 'mis_import_') . '.csv';
        $csvContent = implode("\n", [
            'Sr No.,File No.,Inward Date,Firm Name,Main Stage,Sub-Stage,Handling Person,Scheme,Bank,Loan Amount,Project Cost,Govt. Office,Owner Name,Contact No.',
            '999,999/2026,01-Jan-2026,Test Import Firm Pvt Ltd,Application,Outward,Harshita Shukla,ANMSME-2022,HDFC Bank,"15,00,000","25,00,000",Surat DIC,Test Owner,9999999999',
        ]);
        file_put_contents($tempCsv, $csvContent);

        try {
            $import = new SubsidyFilesImport;
            Excel::import($import, $tempCsv);

            $this->assertEquals(1, $import->createdCount);

            $firm = Firm::where('name', 'Test Import Firm Pvt Ltd')->first();
            $this->assertNotNull($firm);
            $this->assertEquals('Test Owner', $firm->owner_name);
            $this->assertEquals('2500000.00', $firm->project_cost);

            $file = SubsidyFile::where('file_no', '999/2026')->first();
            $this->assertNotNull($file);
            $this->assertEquals($firm->id, $file->firm_id);
            $this->assertEquals('ANMSME-2022', $file->scheme);
            $this->assertEquals('1500000.00', $file->loan_amount);
            $this->assertEquals('2500000.00', $file->project_cost_lakhs);
        } finally {
            SubsidyFile::where('file_no', '999/2026')->delete();
            Firm::where('name', 'Test Import Firm Pvt Ltd')->delete();
            @unlink($tempCsv);
        }
    }
}
