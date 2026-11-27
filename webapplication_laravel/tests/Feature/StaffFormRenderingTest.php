<?php

namespace Tests\Feature;

use App\Models\{Branch, Business, User};
use App\Models\EmployeeSalary;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class StaffFormRenderingTest extends TestCase
{
    public function test_custom_job_title_is_used_as_the_display_role(): void
    {
        $staff = (new User)->forceFill([
            'role' => 'business_owner',
            'job_title' => 'Director of Procurement',
        ]);

        $this->assertSame('Director of Procurement', $staff->display_role);
    }

    public function test_accountant_forms_include_multiple_branches_and_preserve_edit_assignments(): void
    {
        $business = (new Business)->forceFill(['id' => 1])->setRelation('category', null);
        $owner = (new User)->forceFill(['id' => 1, 'role' => 'business_owner'])->setRelation('business', $business);
        $this->actingAs($owner);
        $branches = collect([
            (new Branch)->forceFill(['id' => 10, 'business_id' => 1, 'name' => 'Dodoma']),
            (new Branch)->forceFill(['id' => 11, 'business_id' => 1, 'name' => 'Arusha']),
        ]);
        $staff = (new User)->forceFill([
            'id' => 2, 'name' => 'Accountant', 'email' => 'accountant@example.test', 'role' => 'accountant',
            'status' => 'active', 'branch_id' => 10, 'business_id' => 1,
        ]);
        $staff->syncOriginal();
        $staff->setRelation('managedBranches', $branches)->setRelation('permissions', collect());
        foreach (['create', 'edit'] as $form) {
            $source = str_replace("@extends('layouts.business')", '', file_get_contents(resource_path('views/tenant/staff/'.$form.'.blade.php')));
            $data = [
                'branches' => $branches, 'errors' => new ViewErrorBag,
                'permissions' => collect(), 'roleDefaults' => collect(),
            ];
            if ($form === 'edit') $data['staff'] = $staff;
            $html = Blade::render($source."\n@yield('content') @stack('scripts')", $data);
            $dom = new \DOMDocument();
            @$dom->loadHTML($html);
            $xpath = new \DOMXPath($dom);
            $this->assertCount(2, $xpath->query('//input[@name="branch_ids[]"]'));
            $this->assertCount($form === 'edit' ? 2 : 0, $xpath->query('//input[@name="branch_ids[]" and @checked]'));
            if ($form === 'edit') {
                $this->assertCount(1, $xpath->query('//select[@name="role"]/option[@value="accountant" and @selected]'));
            }
            if ($directory = getenv('STAFF_BRANCH_UI_DIRECTORY')) {
                if (!is_dir($directory)) mkdir($directory, 0700, true);
                file_put_contents($directory.'/'.$form.'.html', $html);
            }
        }
    }

    public function test_user_details_render_below_role_on_create_and_edit_with_and_without_role_errors(): void
    {
        $business = (new Business)->forceFill(['id' => 1]);
        $business->setRelation('category', null);
        $owner = (new User)->forceFill(['id' => 1, 'role' => 'business_owner']);
        $owner->setRelation('business', $business);
        $this->actingAs($owner);
        $staff = (new User)->forceFill(['id' => 2, 'name' => 'Test Manager', 'email' => 'manager@example.test', 'phone' => '0712345678', 'role' => 'manager', 'status' => 'active', 'branch_id' => 10]);
        $staff->syncOriginal();
        $staff->setRelation('managedBranches', collect());
        $staff->setRelation('permissions', collect());
        $branches = collect([(new Branch)->forceFill(['id' => 10, 'name' => 'Dodoma'])]);

        foreach (['create', 'edit'] as $form) {
            foreach ([[], ['role' => ['Select a valid role.']]] as $messages) {
                $errors = new ViewErrorBag();
                $errors->put('default', new \Illuminate\Support\MessageBag($messages));
                // Render the actual form body; the site layout has independent database dependencies.
                $source = str_replace("@extends('layouts.business')", '', file_get_contents(resource_path('views/tenant/staff/'.$form.'.blade.php')));
                $html = Blade::render($source."\n@yield('content')", [
                    'staff' => $staff, 'branches' => $branches, 'errors' => $errors,
                    'permissions' => collect(), 'roleDefaults' => collect(),
                ]);
                $dom = new \DOMDocument();
                @$dom->loadHTML($html);
                $xpath = new \DOMXPath($dom);
                foreach (['role', 'name', 'email', 'phone', 'branch_id', 'status', 'password', 'password_confirmation'] as $field) {
                    $nodes = $xpath->query('//form//*[@name="'.$field.'"]');
                    $this->assertCount(1, $nodes, $form.' missing '.$field);
                    $this->assertSame(0, $xpath->query('ancestor::*[@hidden or contains(@class, "invalid-feedback")]', $nodes->item(0))->length);
                }
                $this->assertLessThan(strpos($html, 'name="name"'), strpos($html, 'name="role"'));
                $jobTitle = $xpath->query('//form//input[@name="job_title"]');
                $this->assertCount(1, $jobTitle, $form.' missing job title');
                $this->assertSame(0, $xpath->query('ancestor::*[contains(@class, "invalid-feedback")]', $jobTitle->item(0))->length);
                $this->assertStringContainsString('name="branch_ids[]"', $html);
            }
        }
    }

    public function test_staff_edit_salary_actions_are_limited_to_authorized_users(): void
    {
        $business = (new Business)->forceFill(['id' => 1])->setRelation('category', null);
        $owner = (new User)->forceFill(['id' => 1, 'role' => 'business_owner']);
        $owner->setRelation('business', $business);
        $this->actingAs($owner);

        $staff = (new User)->forceFill([
            'id' => 2, 'name' => 'Amina Seller', 'email' => 'amina@example.test',
            'role' => 'seller', 'status' => 'active', 'branch_id' => 10,
        ]);
        $staff->syncOriginal();
        $staff->setRelation('managedBranches', collect())->setRelation('permissions', collect());
        $branches = collect([(new Branch)->forceFill(['id' => 10, 'name' => 'Main Branch'])]);
        $source = str_replace(
            "@extends('layouts.business')",
            '',
            file_get_contents(resource_path('views/tenant/staff/edit.blade.php'))
        );
        $baseData = [
            'staff' => $staff, 'branches' => $branches, 'errors' => new ViewErrorBag,
            'permissions' => collect(), 'roleDefaults' => collect(), 'jobTitles' => collect(),
        ];

        $manageHtml = Blade::render($source."\n@yield('content')", array_merge($baseData, [
            'canManageStaffSalary' => true,
            'canViewStaffSalary' => true,
            'currentSalary' => null,
        ]));
        $this->assertStringContainsString(
            route('tenant.hr.salaries.create', ['employee_id' => $staff->id]),
            $manageHtml
        );

        $salary = (new EmployeeSalary)->forceFill(['id' => 7]);
        $viewHtml = Blade::render($source."\n@yield('content')", array_merge($baseData, [
            'canManageStaffSalary' => false,
            'canViewStaffSalary' => true,
            'currentSalary' => $salary,
        ]));
        $this->assertStringContainsString(route('tenant.hr.salaries.show', $salary), $viewHtml);

        $unauthorizedHtml = Blade::render($source."\n@yield('content')", array_merge($baseData, [
            'canManageStaffSalary' => false,
            'canViewStaffSalary' => false,
            'currentSalary' => null,
        ]));
        $this->assertStringNotContainsString('tenant.hr.salaries', $unauthorizedHtml);
    }
}
