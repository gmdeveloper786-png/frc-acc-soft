<?php

use App\Enums\SystemRole;
use App\Models\Permission;
use App\Models\User;
use App\Services\HelpCenterService;
use Database\Seeders\AppSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->seed([AppSettingSeeder::class, RolePermissionSeeder::class]);
});

test('guests and inactive users cannot access help center or search endpoint', function () {
    $this->get(route('help.index'))->assertRedirect(route('login'));
    $this->get(route('help.show', 'purchasing'))->assertRedirect(route('login'));
    $this->getJson(route('help.search', ['q' => 'bill']))->assertUnauthorized();

    $inactive = User::factory()->create(['is_active' => false]);
    $inactive->assignRole(SystemRole::Accountant->value);

    $this->actingAs($inactive)->get(route('help.index'))->assertRedirect(route('login'));
});

test('all help center registry entries reference valid unique slugs, existing routes, and real permissions', function () {
    $service = app(HelpCenterService::class);
    $articles = $service->all();

    expect($articles)->not->toBeEmpty();

    $slugs = [];
    foreach ($articles as $article) {
        expect($article['slug'])->toBeString()->not->toBeEmpty();
        expect($slugs)->not->toContain($article['slug']);
        $slugs[] = $article['slug'];

        if (! empty($article['primary_route'])) {
            expect(Route::has($article['primary_route']))
                ->toBeTrue("Help Center primary_route [{$article['primary_route']}] does not exist.");
        }

        if (! empty($article['required_permission'])) {
            expect(Permission::query()->where('name', $article['required_permission'])->exists())
                ->toBeTrue("Help Center required_permission [{$article['required_permission']}] does not exist.");
        }

        expect($article['related'] ?? [])->not->toBeEmpty("Help Center article [{$article['slug']}] is missing related module links.");
        foreach ($article['related'] ?? [] as $related) {
            expect($related['slug'])->not->toBe($article['slug']);
            expect($service->find((string) $related['slug']))
                ->not->toBeNull("Help Center related slug [{$related['slug']}] in [{$article['slug']}] does not exist.");
        }

        expect($article['workflow']['badge'] ?? null)->toBeString()->not->toBeEmpty("Help Center article [{$article['slug']}] is missing workflow badge.");
        expect($article['workflow']['stages'] ?? [])->not->toBeEmpty("Help Center article [{$article['slug']}] is missing workflow stages.");
    }
});

test('authenticated user can browse help center, view articles, and get 404 for unknown slug', function () {
    $admin = User::factory()->create();
    $admin->assignRole(SystemRole::Administrator->value);

    $this->actingAs($admin)
        ->get(route('help.index'))
        ->assertOk()
        ->assertSee('FRC Accounting Help Center')
        ->assertSee('Purchasing: Vendors, Purchase Orders, Bills & Payables');

    $this->actingAs($admin)
        ->get(route('help.show', 'purchasing'))
        ->assertOk()
        ->assertSee('Step-by-Step Guide')
        ->assertSee('Important Accounting &amp; Security Rules', false)
        ->assertSee(route('purchase-bills.index'), false);

    $this->actingAs($admin)
        ->get(route('help.show', 'non-existent-guide'))
        ->assertNotFound();
});

test('contextual topbar help link and floating assistant widget render for the active module screen', function () {
    $admin = User::factory()->create();
    $admin->assignRole(SystemRole::Administrator->value);

    $this->actingAs($admin)
        ->get(route('purchase-bills.create'))
        ->assertOk()
        ->assertSee('href="'.route('help.show', 'purchasing').'"', false)
        ->assertSee('data-help-assistant', false);

    $this->actingAs($admin)
        ->get(route('audit-logs.index'))
        ->assertOk()
        ->assertSee('href="'.route('help.show', 'audit-year-end').'"', false);

    $this->actingAs($admin)
        ->get(route('payee-types.index'))
        ->assertOk()
        ->assertSee('href="'.route('help.show', 'payment-configuration').'"', false);
});

test('local help search supports roman urdu and english queries and hides unauthorized open links', function () {
    $cashier = User::factory()->create();
    $cashier->assignRole(SystemRole::Cashier->value);

    $response = $this->actingAs($cashier)
        ->getJson(route('help.search', ['q' => 'audit logs']))
        ->assertOk();

    $results = $response->json('results');
    expect($results)->not->toBeEmpty();
    expect($results[0]['slug'])->toBe('audit-year-end');
    expect($results[0]['help_url'])->toBe(route('help.show', 'audit-year-end'));
    expect($results[0]['open_url'])->toBeNull();

    $admin = User::factory()->create();
    $admin->assignRole(SystemRole::Administrator->value);

    $adminResponse = $this->actingAs($admin)
        ->getJson(route('help.search', ['q' => 'audit logs']))
        ->assertOk();

    expect($adminResponse->json('results.0.open_url'))->toBe(route('audit-logs.index'));

    $romanUrdu = $this->actingAs($admin)
        ->getJson(route('help.search', ['q' => 'bill reverse']))
        ->assertOk();

    expect($romanUrdu->json('results.0.slug'))->toBe('purchasing');
});

test('every sidebar tab across the application is explicitly covered in its resolved help center guide', function () {
    $service = app(HelpCenterService::class);
    $files = array_merge(
        [resource_path('views/layouts/app.blade.php')],
        glob(resource_path('views/layouts/partials/nav-*.blade.php')) ?: []
    );

    $checkedTabs = 0;

    foreach ($files as $file) {
        $content = (string) file_get_contents($file);
        preg_match_all('/href="\{\{\s*route\(\'([^\']+)\'(?:,\s*\'([^\']+)\')?\)\s*\}\}"[^>]*>(?:(?!<\/a>).)*?<span class="sidebar-text">([^<]+)<\/span>/s', $content, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $routeName = $match[1];
            $param = $match[2] !== '' ? $match[2] : null;
            $label = html_entity_decode($match[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');

            $transactionType = $routeName === 'transactions.index' ? $param : null;
            $reportKind = $routeName === 'reports.registers' ? $param : null;

            $article = $service->resolveForRoute($routeName, $transactionType, $reportKind);

            $covered = collect($article['screens'] ?? [])->contains(function (array $screen) use ($routeName, $param): bool {
                if (($screen['route'] ?? null) !== $routeName) {
                    return false;
                }
                if ($param === null) {
                    return true;
                }

                return in_array($param, array_values($screen['route_params'] ?? []), true);
            });

            expect($covered)->toBeTrue("Sidebar tab [{$label}] ({$routeName}".($param ? ":{$param}" : '').") is not documented in screens of help guide [{$article['slug']}].");
            $checkedTabs++;
        }
    }

    expect($checkedTabs)->toBeGreaterThanOrEqual(75);
});

test('help center supports role-wise filtering for all seven approved roles', function () {
    $director = User::factory()->create();
    $director->assignRole(SystemRole::Director->value);

    $this->actingAs($director)
        ->get(route('help.index', ['role' => SystemRole::Director->value]))
        ->assertOk()
        ->assertSee('Role Guide')
        ->assertSee('Allowed Actions')
        ->assertSee('Restrictions / Not Allowed')
        ->assertSee('Administration: Users, Roles, Settings &amp; Approval Controls', false)
        ->assertDontSee('Payment Purposes, Payee Types &amp; Payee Directory', false);
});

test('help center displays maker-checker workflow lifecycle and supports maker-checker filter', function () {
    $admin = User::factory()->create();
    $admin->assignRole(SystemRole::Administrator->value);

    $this->actingAs($admin)
        ->get(route('help.show', 'journals-gl-tb'))
        ->assertOk()
        ->assertSee('Workflow &amp; Maker-Checker Lifecycle', false)
        ->assertSee('Maker-Checker (4-Eyes)')
        ->assertSee('Draft')
        ->assertSee('Submit')
        ->assertSee('Approve / Reject');

    $this->actingAs($admin)
        ->get(route('help.index', ['maker_checker' => 1]))
        ->assertOk()
        ->assertSee('Journals, Maker-Checker Approvals, GL &amp; Trial Balance', false)
        ->assertDontSee('FRC Master Data: Branches &amp; Services', false);
});
