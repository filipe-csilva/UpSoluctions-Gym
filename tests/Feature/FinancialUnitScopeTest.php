<?php

use App\Enums\UserRole;
use App\Models\FinancialTransaction;
use App\Models\Unit;
use App\Models\User;
use App\Services\JwtTokenService;

beforeEach(function (): void {
    $this->ownUnit = Unit::factory()->create();
    $this->otherUnit = Unit::factory()->create();
    $this->ownTransaction = FinancialTransaction::factory()->create(['description' => 'Mensalidade Centro']);
    $this->ownTransaction->update(['unit_id' => $this->ownUnit->id]);
    $this->otherTransaction = FinancialTransaction::factory()->create(['description' => 'Mensalidade Norte']);
    $this->otherTransaction->update(['unit_id' => $this->otherUnit->id]);
});

function financialHeaders(User $user): array
{
    return ['Authorization' => 'Bearer '.app(JwtTokenService::class)->issue($user)];
}

it('refuses the financial list to teachers', function () {
    $teacher = User::factory()->create(['role' => UserRole::TEACHER, 'unit_id' => $this->ownUnit->id]);

    $this->getJson('/api/v1/financial-transactions', financialHeaders($teacher))->assertForbidden();
    $this->getJson('/api/v1/financial-transactions/'.$this->ownTransaction->id, financialHeaders($teacher))->assertForbidden();
});

it('lists only the transactions of the unit for scoped staff', function (UserRole $role) {
    $staff = User::factory()->create(['role' => $role, 'unit_id' => $this->ownUnit->id]);

    $this->getJson('/api/v1/financial-transactions', financialHeaders($staff))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->ownTransaction->id);
})->with([UserRole::MANAGER, UserRole::FINANCIAL]);

it('limits the cash flow of the financial staff to its unit', function () {
    $this->ownTransaction->update(['status' => 'paid', 'paid_at' => now()]);
    $this->otherTransaction->update(['status' => 'paid', 'paid_at' => now()]);
    $financial = User::factory()->create(['role' => UserRole::FINANCIAL, 'unit_id' => $this->ownUnit->id]);

    $this->getJson('/api/v1/financial-transactions/cash-flow', financialHeaders($financial))
        ->assertOk()
        ->assertJsonPath('summary.movements', 1)
        ->assertJsonPath('movements.0.id', $this->ownTransaction->id);
});

it('prevents the financial staff from receiving a payment of another unit', function () {
    $financial = User::factory()->create(['role' => UserRole::FINANCIAL, 'unit_id' => $this->ownUnit->id]);

    $this->postJson('/api/v1/financial-transactions/'.$this->otherTransaction->id.'/pay', ['payment_method' => 'pix'], financialHeaders($financial))
        ->assertForbidden();

    expect($this->otherTransaction->fresh()->status)->toBe('pending');
});

it('reserves transactions without a unit to the administrator', function () {
    $manager = User::factory()->create(['role' => UserRole::MANAGER, 'unit_id' => $this->ownUnit->id]);

    $this->postJson('/api/v1/financial-transactions', [
        'description' => 'Receita avulsa',
        'amount' => 50,
        'due_date' => today()->toDateString(),
        'status' => 'pending',
        'transaction_type' => 'income',
        'cost_classification' => 'variable',
    ], financialHeaders($manager))->assertForbidden();

    expect(FinancialTransaction::where('description', 'Receita avulsa')->exists())->toBeFalse();
});
