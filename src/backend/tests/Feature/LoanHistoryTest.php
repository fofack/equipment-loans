<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Loan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoanHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function createLoan(): Loan
    {
        $category = Category::create(['name_fr' => 'Informatique', 'name_en' => 'IT']);
        $equipment = $category->equipments()->create(['name' => 'Portable', 'inventory_number' => 'INV-1']);

        return User::factory()->create()->loans()->create([
            'equipment_id' => $equipment->id,
            'borrowed_at' => now(),
            'due_at' => now()->addWeek(),
        ]);
    }

    /** @return array<string, array{string}> */
    public static function protectedRecords(): array
    {
        return ['user' => ['user'], 'equipment' => ['equipment'], 'category' => ['equipment.category']];
    }

    #[DataProvider('protectedRecords')]
    public function test_records_linked_to_a_loan_cannot_be_deleted(string $relation): void
    {
        $record = data_get($this->createLoan(), $relation);

        $this->expectException(QueryException::class);
        $record->delete();
    }

    public function test_loan_dates_are_cast(): void
    {
        $loan = $this->createLoan()->fresh();

        $this->assertInstanceOf(CarbonInterface::class, $loan->borrowed_at);
        $this->assertInstanceOf(CarbonInterface::class, $loan->due_at);
        $this->assertNull($loan->returned_at);
    }

    public function test_inventory_numbers_are_unique(): void
    {
        $equipment = $this->createLoan()->equipment;

        $this->expectException(UniqueConstraintViolationException::class);
        Equipment::create([
            'name' => 'Autre',
            'inventory_number' => $equipment->inventory_number,
            'category_id' => $equipment->category_id,
        ]);
    }
}
