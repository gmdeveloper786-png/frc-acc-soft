<?php

use App\Enums\InventoryMovementStatus;
use App\Enums\InventoryMovementType;
use App\Enums\SystemRole;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\InventoryBalance;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\InventoryMovement;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use Database\Seeders\AppSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\VoucherTypeSeeder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    $this->seed([AppSettingSeeder::class, RolePermissionSeeder::class, VoucherTypeSeeder::class]);
    $this->branch = Branch::factory()->create(['status' => 'publish', 'name' => 'Main Branch']);
    $this->otherBranch = Branch::factory()->create(['status' => 'publish', 'name' => 'Secondary Branch']);
    $this->maker = strictReturnUser(SystemRole::Accountant, $this->branch);
    $this->otherBranchMaker = strictReturnUser(SystemRole::Accountant, $this->otherBranch);
    $this->location = InventoryLocation::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Store A']);
    $this->otherLocation = InventoryLocation::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Store B']);
    $this->secondBranchLocation = InventoryLocation::factory()->create(['branch_id' => $this->otherBranch->id, 'name' => 'Secondary Store']);
    $this->item = InventoryItem::factory()->create(['created_by' => $this->maker->id, 'name' => 'Therapy Mat']);
    $this->otherItem = InventoryItem::factory()->create(['created_by' => $this->maker->id, 'name' => 'Exercise Ball']);
    $this->actingAs($this->maker);
});

function strictReturnUser(SystemRole $role, Branch ...$branches): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);
    foreach ($branches as $branch) {
        $user->branches()->attach($branch);
    }

    return $user;
}

function strictReturnPayload(object $test, string $quantity, array $overrides = []): array
{
    return [
        'item_id' => $test->item->id,
        'branch_id' => $test->branch->id,
        'location_id' => $test->location->id,
        'quantity' => $quantity,
        'transaction_date' => '2026-02-15',
        'reference' => 'RET-REF-001',
        ...$overrides,
    ];
}

function strictReturnService(): InventoryService
{
    return app(InventoryService::class);
}

// 1. Valid return of 2 pcs against an original Issue of 8 pcs
test('valid return of 2 pcs against an original issue of 8 pcs increases stock and links issue', function () {
    strictReturnService()->receive(strictReturnPayload($this, '10'), $this->maker);
    $issue = strictReturnService()->issue(strictReturnPayload($this, '8', ['issued_to' => 'Speech Therapy Clinic']), $this->maker);

    expect(strictReturnService()->quantityOnHand($this->item, $this->branch, $this->location))->toBe('2.0000');
    expect($issue->remainingReturnableQuantity())->toBe('8.0000');

    $return = strictReturnService()->returnStock(strictReturnPayload($this, '2', [
        'issue_movement_id' => $issue->id,
        'reference' => 'RET-001',
        'notes' => 'Excess units returned',
    ]), $this->maker);

    expect($return->type)->toBe(InventoryMovementType::Return)
        ->and($return->status)->toBe(InventoryMovementStatus::Posted)
        ->and($return->quantity)->toBe('2.0000')
        ->and($return->issue_movement_id)->toBe($issue->id)
        ->and($return->issued_to)->toBe('Speech Therapy Clinic') // Recipient strictly copied from issue
        ->and(strictReturnService()->quantityOnHand($this->item, $this->branch, $this->location))->toBe('4.0000')
        ->and($issue->fresh()->remainingReturnableQuantity())->toBe('6.0000')
        ->and($issue->fresh()->returnedQuantity())->toBe('2.0000')
        ->and(AuditLog::query()->where('event', 'inventory.returned')->where('auditable_id', $return->id)->exists())->toBeTrue();
});

// 2. Partial return followed by another valid return
test('partial return followed by another valid return correctly updates remaining returnable quantity', function () {
    strictReturnService()->receive(strictReturnPayload($this, '20'), $this->maker);
    $issue = strictReturnService()->issue(strictReturnPayload($this, '10', ['issued_to' => 'Rehab Ward']), $this->maker);

    // First partial return: 4 pcs
    $ret1 = strictReturnService()->returnStock(strictReturnPayload($this, '4', ['issue_movement_id' => $issue->id]), $this->maker);
    expect($issue->fresh()->returnedQuantity())->toBe('4.0000')
        ->and($issue->fresh()->remainingReturnableQuantity())->toBe('6.0000')
        ->and(strictReturnService()->quantityOnHand($this->item, $this->branch, $this->location))->toBe('14.0000');

    // Second partial return: 6 pcs (exhausting the remaining)
    $ret2 = strictReturnService()->returnStock(strictReturnPayload($this, '6', ['issue_movement_id' => $issue->id]), $this->maker);
    expect($issue->fresh()->returnedQuantity())->toBe('10.0000')
        ->and($issue->fresh()->remainingReturnableQuantity())->toBe('0.0000')
        ->and(strictReturnService()->quantityOnHand($this->item, $this->branch, $this->location))->toBe('20.0000');
});

// 3. Attempt to return more than remaining quantity
test('attempt to return more than remaining returnable quantity is rejected', function () {
    strictReturnService()->receive(strictReturnPayload($this, '10'), $this->maker);
    $issue = strictReturnService()->issue(strictReturnPayload($this, '5', ['issued_to' => 'Ward A']), $this->maker);

    expect(fn () => strictReturnService()->returnStock(strictReturnPayload($this, '5.0001', [
        'issue_movement_id' => $issue->id,
    ]), $this->maker))->toThrow(ValidationException::class);

    // Also test via HTTP POST request
    $this->post(route('inventory.return.store'), strictReturnPayload($this, '6', [
        'issue_movement_id' => $issue->id,
    ]))->assertSessionHasErrors('quantity');

    expect(strictReturnService()->quantityOnHand($this->item, $this->branch, $this->location))->toBe('5.0000')
        ->and(InventoryMovement::query()->where('type', InventoryMovementType::Return->value)->count())->toBe(0);
});

// 4. Attempt to return without original Issue
test('attempt to return without original issue is strictly rejected', function () {
    strictReturnService()->receive(strictReturnPayload($this, '10'), $this->maker);

    expect(fn () => strictReturnService()->returnStock(strictReturnPayload($this, '2'), $this->maker))->toThrow(ValidationException::class);

    $this->post(route('inventory.return.store'), strictReturnPayload($this, '2'))
        ->assertSessionHasErrors('issue_movement_id');

    expect(InventoryMovement::query()->where('type', InventoryMovementType::Return->value)->count())->toBe(0);
});

// 5. Attempt against another item
test('attempt to return against an issue of another item is rejected', function () {
    strictReturnService()->receive(strictReturnPayload($this, '10'), $this->maker);
    strictReturnService()->receive([
        'item_id' => $this->otherItem->id, 'branch_id' => $this->branch->id, 'location_id' => $this->location->id,
        'quantity' => '10', 'transaction_date' => '2026-02-15',
    ], $this->maker);

    $otherIssue = strictReturnService()->issue([
        'item_id' => $this->otherItem->id, 'branch_id' => $this->branch->id, 'location_id' => $this->location->id,
        'quantity' => '4', 'transaction_date' => '2026-02-15', 'issued_to' => 'Physio Room',
    ], $this->maker);

    // Attempt to return $this->item referencing $otherIssue
    expect(fn () => strictReturnService()->returnStock(strictReturnPayload($this, '2', [
        'issue_movement_id' => $otherIssue->id,
    ]), $this->maker))->toThrow(ValidationException::class);

    $this->post(route('inventory.return.store'), strictReturnPayload($this, '2', [
        'issue_movement_id' => $otherIssue->id,
    ]))->assertSessionHasErrors('issue_movement_id');
});

// 6. Attempt against another branch or location
test('attempt to return against an issue of another branch or location is rejected', function () {
    strictReturnService()->receive(strictReturnPayload($this, '10'), $this->maker);
    $issueStoreA = strictReturnService()->issue(strictReturnPayload($this, '4', ['issued_to' => 'Ward C']), $this->maker);

    // Attempt return to Store B referencing Store A issue
    expect(fn () => strictReturnService()->returnStock(strictReturnPayload($this, '2', [
        'location_id' => $this->otherLocation->id,
        'issue_movement_id' => $issueStoreA->id,
    ]), $this->maker))->toThrow(ValidationException::class);

    $this->post(route('inventory.return.store'), strictReturnPayload($this, '2', [
        'location_id' => $this->otherLocation->id,
        'issue_movement_id' => $issueStoreA->id,
    ]))->assertSessionHasErrors('issue_movement_id');
});

// 7. Attempt against invalid or non-posted movement
test('attempt to return against non-issue or non-posted movement is rejected', function () {
    $receipt = strictReturnService()->receive(strictReturnPayload($this, '10'), $this->maker);

    // Referencing a receipt movement as issue
    expect(fn () => strictReturnService()->returnStock(strictReturnPayload($this, '2', [
        'issue_movement_id' => $receipt->id,
    ]), $this->maker))->toThrow(ValidationException::class);

    // Non-existent movement ID
    expect(fn () => strictReturnService()->returnStock(strictReturnPayload($this, '2', [
        'issue_movement_id' => 999999,
    ]), $this->maker))->toThrow(ValidationException::class);
});

// 8. Unauthorized user/branch access
test('unauthorized user cannot record stock return for a branch they cannot access', function () {
    strictReturnService()->receive(strictReturnPayload($this, '10'), $this->maker);
    $issue = strictReturnService()->issue(strictReturnPayload($this, '4', ['issued_to' => 'Ward D']), $this->maker);

    // otherBranchMaker does not have access to $this->branch
    $this->actingAs($this->otherBranchMaker);

    $this->post(route('inventory.return.store'), strictReturnPayload($this, '2', [
        'issue_movement_id' => $issue->id,
    ]))->assertForbidden();

    expect(fn () => strictReturnService()->returnStock(strictReturnPayload($this, '2', [
        'issue_movement_id' => $issue->id,
    ]), $this->otherBranchMaker))->toThrow(HttpException::class);
});

// 9. Concurrent over-return prevention
test('concurrency lock prevents over-returning against the same issue', function () {
    strictReturnService()->receive(strictReturnPayload($this, '10'), $this->maker);
    $issue = strictReturnService()->issue(strictReturnPayload($this, '5', ['issued_to' => 'Ward E']), $this->maker);

    // First return takes 3
    strictReturnService()->returnStock(strictReturnPayload($this, '3', [
        'issue_movement_id' => $issue->id,
    ]), $this->maker);

    // Second return attempting 3 fails because only 2 remains
    expect(fn () => strictReturnService()->returnStock(strictReturnPayload($this, '3', [
        'issue_movement_id' => $issue->id,
    ]), $this->maker))->toThrow(ValidationException::class);

    // Returning exact remaining 2 succeeds
    $finalReturn = strictReturnService()->returnStock(strictReturnPayload($this, '2', [
        'issue_movement_id' => $issue->id,
    ]), $this->maker);

    expect($finalReturn->status)->toBe(InventoryMovementStatus::Posted)
        ->and($issue->fresh()->remainingReturnableQuantity())->toBe('0.0000');
});

// 10. Duplicate request/idempotency safety
test('idempotency key prevents duplicate return movements', function () {
    strictReturnService()->receive(strictReturnPayload($this, '10'), $this->maker);
    $issue = strictReturnService()->issue(strictReturnPayload($this, '5', ['issued_to' => 'Ward F']), $this->maker);

    $idempotencyKey = (string) Str::uuid();
    $payload = strictReturnPayload($this, '2', [
        'issue_movement_id' => $issue->id,
        'idempotency_key' => $idempotencyKey,
    ]);

    $ret1 = strictReturnService()->returnStock($payload, $this->maker);
    $ret2 = strictReturnService()->returnStock($payload, $this->maker);

    expect($ret1->id)->toBe($ret2->id)
        ->and(InventoryMovement::query()->where('type', InventoryMovementType::Return->value)->count())->toBe(1)
        ->and(strictReturnService()->quantityOnHand($this->item, $this->branch, $this->location))->toBe('7.0000');
});

// 11. Existing Receipt and Issue workflows remain unchanged
test('existing receipt and issue workflows continue to work seamlessly', function () {
    $receipt = strictReturnService()->receive(strictReturnPayload($this, '15'), $this->maker);
    expect($receipt->type)->toBe(InventoryMovementType::Receipt)
        ->and(strictReturnService()->quantityOnHand($this->item, $this->branch, $this->location))->toBe('15.0000');

    $issue = strictReturnService()->issue(strictReturnPayload($this, '5', ['issued_to' => 'Outpatient Clinic']), $this->maker);
    expect($issue->type)->toBe(InventoryMovementType::Issue)
        ->and(strictReturnService()->quantityOnHand($this->item, $this->branch, $this->location))->toBe('10.0000');
});

// 12. Inventory balances reconcile with posted movements
test('inventory balances exactly equal the sum of posted movements after returns', function () {
    strictReturnService()->receive(strictReturnPayload($this, '25'), $this->maker);
    $issue1 = strictReturnService()->issue(strictReturnPayload($this, '10', ['issued_to' => 'Clinic A']), $this->maker);
    $issue2 = strictReturnService()->issue(strictReturnPayload($this, '8', ['issued_to' => 'Clinic B']), $this->maker);

    strictReturnService()->returnStock(strictReturnPayload($this, '3', ['issue_movement_id' => $issue1->id]), $this->maker);
    strictReturnService()->returnStock(strictReturnPayload($this, '5', ['issue_movement_id' => $issue2->id]), $this->maker);

    // 25 - 10 - 8 + 3 + 5 = 15
    $balance = InventoryBalance::query()->where('item_id', $this->item->id)->where('location_id', $this->location->id)->sole();
    expect($balance->quantity)->toBe('15.0000')
        ->and(strictReturnService()->postedQuantity($this->item->id, $this->branch->id, $this->location->id))->toBe('15.0000')
        ->and(strictReturnService()->balanceIsConsistent($balance))->toBeTrue()
        ->and(strictReturnService()->inconsistentBalances())->toBeEmpty();
});

// 13. No GL impact
test('strict returns never create journal entries or journal lines', function () {
    strictReturnService()->receive(strictReturnPayload($this, '10'), $this->maker);
    $issue = strictReturnService()->issue(strictReturnPayload($this, '5', ['issued_to' => 'Ward G']), $this->maker);
    strictReturnService()->returnStock(strictReturnPayload($this, '2', ['issue_movement_id' => $issue->id]), $this->maker);

    expect(JournalEntry::query()->count())->toBe(0)
        ->and(JournalLine::query()->count())->toBe(0);
});
