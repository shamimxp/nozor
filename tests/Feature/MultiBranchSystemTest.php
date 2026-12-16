<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Branch\BranchUser;
use App\Models\BranchProduct;
use App\Models\Category;
use App\Models\InventoryPurchase;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockTransfer;
use App\Models\Unit;
use App\Models\Vendor;
use App\Services\StockService;
use App\Services\StockTransferService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MultiBranchSystemTest extends TestCase
{
    use DatabaseTransactions;

    protected StockService $stockService;
    protected StockTransferService $transferService;
    protected Branch $mainBranch;
    protected Branch $branchB;
    protected Branch $branchC;
    protected Category $category;
    protected Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stockService = app(StockService::class);
        $this->transferService = app(StockTransferService::class);

        $this->mainBranch = Branch::findOrFail(Branch::MAIN_BRANCH_ID);

        $this->branchB = Branch::create([
            'name' => 'Dhaka Test Branch',
            'code' => 'DHK-TST-' . uniqid(),
            'is_main' => false,
            'status' => true,
        ]);

        $this->branchC = Branch::create([
            'name' => 'Chittagong Test Branch',
            'code' => 'CTG-TST-' . uniqid(),
            'is_main' => false,
            'status' => true,
        ]);

        $this->category = Category::create([
            'name' => 'Test Cat ' . uniqid(),
            'slug' => 'test-cat-' . uniqid(),
            'status' => 1,
        ]);

        $this->unit = Unit::create([
            'name' => 'TestUnit-' . uniqid(),
            'status' => 1,
        ]);
    }

    protected function makeProduct(array $overrides = []): Product
    {
        $uid = uniqid();
        $product = Product::create(array_merge([
            'branch_id' => Branch::MAIN_BRANCH_ID,
            'name' => 'Test Product ' . $uid,
            'slug' => 'test-product-' . $uid,
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'cost_price' => 100,
            'selling_price' => 150,
            'stock' => 20,
            'is_manufacturer' => 0,
            'dealer_show' => 1,
            'customer_show' => 1,
            'status' => 1,
        ], $overrides));

        return $product;
    }

    public function test_stock_transfer_main_to_branch_and_branch_to_branch_strict_workflow(): void
    {
        // Manufacture product in Main Branch with 15 physical stock
        $mfgProduct = $this->makeProduct([
            'is_manufacturer' => 1,
            'stock' => 15,
        ]);

        // 1. Branch B requests 10 units from Main Branch -> default status = pending, NO stock moved
        $transfer = $this->transferService->createRequest(
            fromBranchId: $this->mainBranch->id,
            toBranchId: $this->branchB->id,
            items: [['product_id' => $mfgProduct->id, 'requested_qty' => 10]],
            note: 'Need mfg stock',
            adminId: null,
            branchUserId: null
        );

        $this->assertEquals(StockTransfer::STATUS_PENDING, $transfer->status);
        $this->assertEquals(15.0, $this->stockService->getAvailableStock($mfgProduct->id, $this->mainBranch->id));
        $this->assertEquals(0.0, $this->stockService->getAvailableStock($mfgProduct->id, $this->branchB->id));

        $item = $transfer->items->first();

        // 2a. Approving MORE than available source stock (16 > 15) MUST fail
        try {
            $this->transferService->approve($transfer, [$item->id => 16], null, 1, null, $this->mainBranch->id);
            $this->fail('Expected ValidationException when approving more than available stock.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }

        // 2b. Approving adjusted qty (increased from 10 to 12, within 15 available) succeeds -> status = approved, STILL NO stock moved!
        $transfer = $this->transferService->approve($transfer, [$item->id => 12], 'Approved 12', 1, null, $this->mainBranch->id);
        $this->assertEquals(StockTransfer::STATUS_APPROVED, $transfer->status);
        $this->assertEquals(12.0, (float) $transfer->items->first()->approved_qty);
        $this->assertEquals(15.0, $this->stockService->getAvailableStock($mfgProduct->id, $this->mainBranch->id));
        $this->assertEquals(0.0, $this->stockService->getAvailableStock($mfgProduct->id, $this->branchB->id));

        // 3a. Receiving LESS than approved (11 != 12) MUST fail
        try {
            $this->transferService->receive($transfer, [$item->id => 11], null, null, null, $this->branchB->id);
            $this->fail('Expected ValidationException when receiving less than approved qty.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }

        // 3b. Receiving MORE than approved (13 != 12) MUST fail
        try {
            $this->transferService->receive($transfer, [$item->id => 13], null, null, null, $this->branchB->id);
            $this->fail('Expected ValidationException when receiving more than approved qty.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }

        // 3c. Receiving EXACT approved qty (12 == 12) transfers stock atomically!
        $transfer = $this->transferService->receive($transfer, [$item->id => 12], 'Received all 12', null, null, $this->branchB->id);
        $this->assertEquals(StockTransfer::STATUS_RECEIVED, $transfer->status);
        $this->assertEquals(3.0, $this->stockService->getAvailableStock($mfgProduct->id, $this->mainBranch->id));
        $this->assertEquals(12.0, $this->stockService->getAvailableStock($mfgProduct->id, $this->branchB->id));

        // Verify ledger entries written for both branches
        $this->assertTrue(Stock::where('branch_id', $this->mainBranch->id)->where('source_type', 'stock_transfer_out')->where('source_id', $transfer->id)->exists());
        $this->assertTrue(Stock::where('branch_id', $this->branchB->id)->where('source_type', 'stock_transfer_in')->where('source_id', $transfer->id)->exists());

        // 4. Cannot cancel an already received transfer
        try {
            $this->transferService->cancel($transfer, 'Too late', 1, null, $this->mainBranch->id, true);
            $this->fail('Expected ValidationException when cancelling received transfer.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }

        // 5. Sub-Branch to Sub-Branch Transfer: Branch C requests 5 from Branch B (Branch B approves decreased qty = 4)
        $bToC = $this->transferService->createRequest(
            fromBranchId: $this->branchB->id,
            toBranchId: $this->branchC->id,
            items: [['product_id' => $mfgProduct->id, 'requested_qty' => 5]]
        );
        $bToCItem = $bToC->items->first();
        $bToC = $this->transferService->approve($bToC, [$bToCItem->id => 4], 'Only 4 available to spare', null, null, $this->branchB->id);
        $bToC = $this->transferService->receive($bToC, [$bToCItem->id => 4], 'Received 4', null, null, $this->branchC->id);

        $this->assertEquals(StockTransfer::STATUS_RECEIVED, $bToC->status);
        $this->assertEquals(8.0, $this->stockService->getAvailableStock($mfgProduct->id, $this->branchB->id));
        $this->assertEquals(4.0, $this->stockService->getAvailableStock($mfgProduct->id, $this->branchC->id));
    }

    public function test_stock_transfer_can_be_cancelled_when_pending_or_approved(): void
    {
        $product = $this->makeProduct(['stock' => 10]);

        $t1 = $this->transferService->createRequest($this->mainBranch->id, $this->branchB->id, [['product_id' => $product->id, 'requested_qty' => 3]]);
        $t1 = $this->transferService->cancel($t1, 'Not needed', null, null, $this->branchB->id);
        $this->assertEquals(StockTransfer::STATUS_CANCELLED, $t1->status);

        $t2 = $this->transferService->createRequest($this->mainBranch->id, $this->branchB->id, [['product_id' => $product->id, 'requested_qty' => 3]]);
        $t2 = $this->transferService->approve($t2, [$t2->items->first()->id => 3], null, 1, null, $this->mainBranch->id);
        $t2 = $this->transferService->cancel($t2, 'Changed mind', null, null, $this->branchB->id);
        $this->assertEquals(StockTransfer::STATUS_CANCELLED, $t2->status);
        $this->assertEquals(10.0, $this->stockService->getAvailableStock($product->id, $this->mainBranch->id));
    }

    public function test_branch_can_sell_manufacture_product_only_with_transferred_stock_and_cannot_add_manufacture_product(): void
    {
        $branchUser = BranchUser::create([
            'branch_id' => $this->branchB->id,
            'code' => $this->branchB->code,
            'name' => 'Branch Admin B',
            'email' => 'branchb_' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'status' => true,
            'email_verified_at' => now(),
        ]);

        $role = new Role();
        $role->name = 'Branch Admin';
        $role->guard_name = 'branch';
        $role->branch_id = $this->branchB->id;
        $role->save();
        $role->syncPermissions(Permission::where('guard_name', 'branch')->pluck('name')->all());
        $branchUser->assignRole($role);

        // 1. Branch CANNOT add manufacture product
        $resp = $this->actingAs($branchUser, 'branch')->post(route('branch.product.store'), [
            'name' => 'Illegal Mfg Product',
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'cost_price' => 50,
            'selling_price' => 100,
            'is_manufacturer' => 1,
        ]);
        $resp->assertSessionHasErrors('is_manufacturer');

        // 2. Branch CAN add standard product and it does NOT leak to public website/dealer scopes
        $stdName = 'Branch Private Item ' . uniqid();
        $resp2 = $this->actingAs($branchUser, 'branch')->post(route('branch.product.store'), [
            'name' => $stdName,
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'cost_price' => 50,
            'selling_price' => 100,
            'status' => 1,
        ]);
        $resp2->assertRedirect(route('branch.product.index'));
        $created = Product::where('name', $stdName)->firstOrFail();
        $this->assertEquals($this->branchB->id, (int) $created->branch_id);
        $this->assertEquals(0, (int) $created->is_manufacturer);
        $this->assertFalse(Product::website()->where('id', $created->id)->exists());
        $this->assertFalse(Product::forDealer()->where('id', $created->id)->exists());

        // 3. Branch CANNOT sell manufacture product without transferred stock
        $mfg = $this->makeProduct(['is_manufacturer' => 1, 'stock' => 10, 'selling_price' => 200]);
        $posFail = $this->actingAs($branchUser, 'branch')->postJson(route('branch.pos.store-order'), [
            'items' => [['id' => $mfg->id, 'name' => $mfg->name, 'price' => 200, 'quantity' => 2]],
            'paid_amount' => 400,
        ]);
        $posFail->assertStatus(422);

        // 4. Transfer 5 units from Main Branch -> Branch B, then Branch B sells 2 units via POS
        $t = $this->transferService->createRequest($this->mainBranch->id, $this->branchB->id, [['product_id' => $mfg->id, 'requested_qty' => 5]]);
        $t = $this->transferService->approve($t, [$t->items->first()->id => 5], null, 1, null, $this->mainBranch->id);
        $t = $this->transferService->receive($t, [$t->items->first()->id => 5], null, null, $branchUser->id, $this->branchB->id);

        $posOk = $this->actingAs($branchUser, 'branch')->postJson(route('branch.pos.store-order'), [
            'items' => [['id' => $mfg->id, 'name' => $mfg->name, 'price' => 200, 'quantity' => 2]],
            'paid_amount' => 400,
        ]);
        $posOk->assertStatus(200)->assertJson(['success' => true]);

        // Main branch has 5 left, Branch B has 3 left!
        $this->assertEquals(5.0, $this->stockService->getAvailableStock($mfg->id, $this->mainBranch->id));
        $this->assertEquals(3.0, $this->stockService->getAvailableStock($mfg->id, $this->branchB->id));
    }

    public function test_branch_purchase_updates_only_that_branch_stock_and_same_role_name_works_across_branches(): void
    {
        $branchUser = BranchUser::create([
            'branch_id' => $this->branchB->id,
            'code' => $this->branchB->code,
            'name' => 'Branch Manager B',
            'email' => 'branchmgr_' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'status' => true,
            'email_verified_at' => now(),
        ]);

        // Same role name 'Cashier' can exist in both Branch B and Branch C without unique collision
        $roleB = new Role();
        $roleB->name = 'Cashier';
        $roleB->guard_name = 'branch';
        $roleB->branch_id = $this->branchB->id;
        $roleB->save();

        $roleC = new Role();
        $roleC->name = 'Cashier';
        $roleC->guard_name = 'branch';
        $roleC->branch_id = $this->branchC->id;
        $roleC->save();
        $this->assertNotEquals($roleB->id, $roleC->id);

        $roleB->syncPermissions(Permission::where('guard_name', 'branch')->pluck('name')->all());
        $branchUser->assignRole($roleB);

        $product = $this->makeProduct(['stock' => 10]);
        BranchProduct::create(['branch_id' => $this->branchB->id, 'product_id' => $product->id, 'stock' => 0, 'status' => true]);

        $vendor = Vendor::first() ?? Vendor::create(['name' => 'Test Vendor', 'phone' => '01700000000', 'status' => 1]);

        $storeResp = $this->actingAs($branchUser, 'branch')->post(route('branch.purchase.store'), [
            'vendor_id' => $vendor->id,
            'purchase_date' => date('Y-m-d'),
            'paid_amount' => 500,
            'items' => [['product_id' => $product->id, 'quantity' => 5, 'unit_cost' => 100]],
        ]);
        $storeResp->assertRedirect();

        $purchase = InventoryPurchase::where('branch_id', $this->branchB->id)->latest('id')->firstOrFail();
        $this->assertEquals('pending', $purchase->status);
        $this->assertEquals(0.0, $this->stockService->getAvailableStock($product->id, $this->branchB->id));

        $recvResp = $this->actingAs($branchUser, 'branch')->post(route('branch.purchase.receive', $purchase->id));
        $recvResp->assertRedirect();

        // Branch B stock increased to 5, Main Branch stock untouched at 10!
        $this->assertEquals(5.0, $this->stockService->getAvailableStock($product->id, $this->branchB->id));
        $this->assertEquals(10.0, $this->stockService->getAvailableStock($product->id, $this->mainBranch->id));
    }

    public function test_admin_can_login_as_branch_and_return_to_admin(): void
    {
        $admin = \App\Models\Admin\Admin::firstOrFail();

        $branchUser = BranchUser::create([
            'branch_id' => $this->branchB->id,
            'code' => $this->branchB->code,
            'name' => 'Branch B Owner',
            'email' => 'impersonate_' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'status' => true,
            'email_verified_at' => now(),
        ]);

        $role = new Role();
        $role->name = 'Branch Admin';
        $role->guard_name = 'branch';
        $role->branch_id = $this->branchB->id;
        $role->save();
        $role->syncPermissions(Permission::where('guard_name', 'branch')->pluck('name')->all());
        $branchUser->assignRole($role);

        // 1. Admin clicks "Login as Branch"
        $resp = $this->actingAs($admin, 'admin')->post(route('admin.branch.login-as', $this->branchB->id));
        $resp->assertRedirect(route('branch.dashboard'));
        $this->assertAuthenticatedAs($branchUser, 'branch');
        $this->assertAuthenticatedAs($admin, 'admin');

        // 2. Branch dashboard loads cleanly
        $dash = $this->get(route('branch.dashboard'));
        $dash->assertStatus(200);

        // 3. Return to Admin logs out branch guard while keeping admin logged in
        $ret = $this->post(route('branch.return-to-admin'));
        $ret->assertRedirect(route('admin.branch.index'));
        $this->assertGuest('branch');
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_concurrent_approved_stock_transfers_cannot_overcommit_source_branch_stock(): void
    {
        $product = $this->makeProduct(['stock' => 12]);

        $t1 = $this->transferService->createRequest($this->mainBranch->id, $this->branchB->id, [['product_id' => $product->id, 'requested_qty' => 10]]);
        $t2 = $this->transferService->createRequest($this->mainBranch->id, $this->branchC->id, [['product_id' => $product->id, 'requested_qty' => 5]]);

        // Approve 10 for Branch B (10 reserved out of 12, only 2 net left)
        $this->transferService->approve($t1, [$t1->items->first()->id => 10], null, 1, null, $this->mainBranch->id);

        // Approving 5 for Branch C MUST fail (only 2 net available!)
        try {
            $this->transferService->approve($t2, [$t2->items->first()->id => 5], null, 1, null, $this->mainBranch->id);
            $this->fail('Expected ValidationException when over-committing reserved stock across concurrent approvals.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }

        // Approving 2 (exact net available) MUST succeed!
        $t2 = $this->transferService->approve($t2, [$t2->items->first()->id => 2], null, 1, null, $this->mainBranch->id);
        $this->assertEquals(StockTransfer::STATUS_APPROVED, $t2->status);
    }
}
