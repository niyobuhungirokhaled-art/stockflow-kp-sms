<?php

namespace Tests\Unit;

use App\Services\StockFlowKP\StockHistoryBalanceService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class StockHistoryBalanceTest extends TestCase
{
    private function movement(int $id, string $type, float $quantity, float $before, float $after): object
    {
        return (object) ['id' => $id, 'type' => $type, 'quantity' => $quantity, 'before_quantity' => $before, 'after_quantity' => $after];
    }

    public function test_repairs_stale_snapshots_without_changing_movement_quantities(): void
    {
        $rows = [
            $this->movement(1, 'opening_stock', 89, 0, 89),
            $this->movement(2, 'adjustment_reduce', 10, 89, 79),
            $this->movement(3, 'sale', 66, 93, 27),
            $this->movement(4, 'return_in', 66, 27, 93),
        ];
        $service = new StockHistoryBalanceService();
        $changes = $service->plan($rows, 79, 79);
        $this->assertSame([
            ['id' => 3, 'before_quantity' => 79.0, 'after_quantity' => 13.0],
            ['id' => 4, 'before_quantity' => 13.0, 'after_quantity' => 79.0],
        ], $changes);
        foreach ($changes as $change) {
            foreach ($rows as $row) {
                if ($row->id === $change['id']) {
                    $row->before_quantity = $change['before_quantity'];
                    $row->after_quantity = $change['after_quantity'];
                }
            }
        }
        $this->assertSame([], $service->plan($rows, 79, 79));
        $this->assertSame(66.0, $rows[2]->quantity);
    }

    public function test_rejects_stock_or_batch_disagreement(): void
    {
        $rows = [$this->movement(1, 'opening_stock', 89, 0, 89)];
        foreach ([[79, 89], [89, 79]] as [$stock, $batch]) {
            try {
                (new StockHistoryBalanceService())->plan($rows, $stock, $batch);
                $this->fail('Conflicting balances accepted.');
            } catch (InvalidArgumentException $error) {
                $this->assertStringContainsString('do not agree', $error->getMessage());
            }
        }
    }

    public function test_rejects_incomplete_history(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new StockHistoryBalanceService())->plan([$this->movement(1, 'return_in', 10, 0, 10)], 10, 10);
    }

    public function test_rejects_unknown_movement_types(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new StockHistoryBalanceService())->plan([
            $this->movement(1, 'opening_stock', 89, 0, 89),
            $this->movement(2, 'unknown', 10, 89, 79),
        ], 79, 79);
    }
}
