<?php

namespace Tests\Feature\Modules;

use App\Modules\ModuleManager;
use App\Support\Authorization;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class ModuleSystemTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();

        // Point the manager at a throwaway statuses file, so the tests never
        // change modules/statuses.json in the project.
        $this->tmp = sys_get_temp_dir().'/modules-test-'.uniqid();
        mkdir($this->tmp);
        $this->useModules(base_path('modules'));

        $this->seedRoles();
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->tmp);

        parent::tearDown();
    }

    public function test_the_sample_modules_are_found_and_enabled()
    {
        $modules = $this->modules();

        $this->assertSame(['Users', 'Roles', 'Salons', 'Catalog', 'Staff', 'Audit'], array_keys($modules->all()));

        foreach (array_keys($modules->all()) as $name) {
            $this->assertTrue($modules->isEnabled($name), "{$name} should be on.");
        }
    }

    public function test_a_disabled_module_answers_404_and_leaves_the_menu()
    {
        $this->modules()->setEnabled('Users', false);

        $this->actingAs($this->superAdmin())
            ->get(route('admin.users.index'))
            ->assertNotFound();

        $this->actingAs($this->superAdmin())
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('navigation', fn ($groups) => collect($groups)
                ->flatMap(fn ($group) => $group['items'])
                ->pluck('title')
                ->all() === ['Roles & permissions', 'Salons', 'Branches', 'Team', 'Services', 'Staff', 'Activity log']));
    }

    public function test_the_menu_only_shows_what_the_user_may_open()
    {
        $this->actingAs($this->member())
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('navigation', []));
    }

    public function test_a_disabled_module_takes_its_permissions_off_the_roles_page()
    {
        $this->modules()->setEnabled('Users', false);

        $groups = array_keys(Authorization::permissionGroups());

        $this->assertNotContains('users', $groups);
        $this->assertContains('roles', $groups);
    }

    public function test_modules_can_be_forced_off_per_server()
    {
        $modules = new ModuleManager(new Filesystem, base_path('modules'), $this->tmp.'/statuses.json', ['Users']);

        $modules->setEnabled('Users', true);

        $this->assertFalse($modules->isEnabled('Users'));
    }

    public function test_modules_can_be_switched_off_and_on_from_artisan()
    {
        $this->artisan('module:disable', ['name' => 'Users'])->assertSuccessful();
        $this->assertFalse($this->modules()->isEnabled('Users'));
        $this->assertSame(['Users' => false], json_decode((string) file_get_contents($this->tmp.'/statuses.json'), true));

        $this->artisan('module:enable', ['name' => 'Users'])->assertSuccessful();
        $this->assertTrue($this->modules()->isEnabled('Users'));

        $this->artisan('module:enable', ['name' => 'Missing'])->assertFailed();
    }

    public function test_a_module_cannot_be_disabled_while_another_needs_it()
    {
        $path = $this->tmp.'/modules';
        $this->copyModule('Users', $path);
        file_put_contents($path.'/Reports/module.json', json_encode([
            'name' => 'Reports',
            'enabled' => true,
            'requires' => ['Users'],
        ]));
        $this->useModules($path);

        $this->artisan('module:disable', ['name' => 'Users'])->assertFailed();
        $this->assertTrue($this->modules()->isEnabled('Users'));
    }

    public function test_make_module_writes_a_switched_off_module()
    {
        $path = $this->tmp.'/modules';
        mkdir($path);
        $this->useModules($path);

        $this->artisan('module:make', ['name' => 'Invoices'])->assertSuccessful();

        foreach ([
            'module.json',
            'Providers/InvoicesServiceProvider.php',
            'Models/Invoice.php',
            'Repositories/Contracts/InvoiceRepository.php',
            'Repositories/EloquentInvoiceRepository.php',
            'Services/InvoiceService.php',
            'Http/Controllers/InvoiceController.php',
            'routes/web.php',
            'resources/js/pages/invoices/index.tsx',
            'Tests/Feature/InvoicesModuleTest.php',
        ] as $file) {
            $this->assertFileExists("{$path}/Invoices/{$file}");
        }

        $this->assertCount(1, glob("{$path}/Invoices/database/migrations/*_create_invoices_table.php") ?: []);
        $this->assertFalse($this->modules()->isEnabled('Invoices'));

        $this->artisan('module:make', ['name' => 'Invoices'])->assertFailed();
        $this->artisan('module:make', ['name' => 'bad-name!'])->assertFailed();
    }

    private function modules(): ModuleManager
    {
        return $this->app->make(ModuleManager::class);
    }

    private function useModules(string $path): void
    {
        $this->app->instance(ModuleManager::class, new ModuleManager(
            new Filesystem,
            $path,
            $this->tmp.'/statuses.json',
        ));
    }

    private function copyModule(string $name, string $path): void
    {
        (new Filesystem)->ensureDirectoryExists($path.'/Reports');
        (new Filesystem)->copyDirectory(base_path("modules/{$name}"), "{$path}/{$name}");
    }
}
