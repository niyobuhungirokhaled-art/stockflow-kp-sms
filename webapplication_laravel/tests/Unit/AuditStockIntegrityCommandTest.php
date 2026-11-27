<?php

namespace Tests\Unit;

use App\Console\Commands\AuditStockIntegrity;
use App\Services\StockFlowKP\StockIntegrityService;
use Illuminate\Console\OutputStyle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Mockery;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

class AuditStockIntegrityCommandTest extends TestCase
{
    private function runAudit(array $scopes, array $results): array
    {
        // No database writes or connection: exercise the actual console output path.
        $query = Mockery::mock();
        DB::shouldReceive('table')->with('branches')->once()->andReturn($query);
        $query->shouldReceive('pluck')->with('name', 'id')->once()->andReturn(collect([1 => 'Tawi Kuu']));
        foreach (['product_stocks', 'stock_movements', 'purchase_items'] as $table) {
            DB::shouldReceive('table')->with($table)->once()->andReturn($query);
        }
        $query->shouldReceive('select')->times(3)->andReturnSelf();
        $query->shouldReceive('union')->twice()->andReturnSelf();
        DB::shouldReceive('query')->once()->andReturn($query);
        $query->shouldReceive('fromSub')->once()->andReturnSelf();
        $query->shouldReceive('when')->twice()->andReturnSelf();
        $query->shouldReceive('orderBy')->times(3)->andReturnSelf();
        $query->shouldReceive('cursor')->once()->andReturn(collect($scopes));

        $service = Mockery::mock(StockIntegrityService::class);
        foreach ($results as $result) {
            $service->shouldReceive('inspect')->with($result['business_id'], $result['product_id'], $result['branch_id'])
                ->once()->andReturn($result);
        }
        Log::shouldReceive('warning')->times(count(array_filter($results, fn ($r) => $r['issues']))
            + count(array_filter($scopes, fn ($s) => !$s->branch_id)));

        $command = new class extends AuditStockIntegrity {
            protected function parseVerbosity($level = null)
            {
                if ($level === null) {
                    throw new \LogicException('Console output must supply verbosity to avoid the PHP deprecation.');
                }
                return parent::parseVerbosity($level);
            }
        };
        $input = new ArrayInput([], $command->getDefinition());
        $output = new BufferedOutput();
        $command->setInput($input);
        $command->setOutput(new OutputStyle($input, $output));
        $status = $command->handle($service);
        return [$status, explode("\n", trim($output->fetch()))];
    }

    public function test_discrepancies_include_branch_names_and_missing_scopes_without_null_verbosity(): void
    {
        $scope = ['business_id' => 1, 'branch_id' => 1, 'product_id' => 2];
        $unknown = ['business_id' => 1, 'branch_id' => 99, 'product_id' => 3];
        $missing = ['business_id' => 1, 'branch_id' => null, 'product_id' => 4];
        [$status, $lines] = $this->runAudit(
            [(object) $scope, (object) $unknown, (object) $missing],
            [$scope + ['issues' => ['batch_balance']], $unknown + ['issues' => ['history_balance']]],
        );
        $this->assertSame(1, $status);
        $this->assertSame('Tawi Kuu', json_decode($lines[0], true)['branch_name']);
        $this->assertSame('Unknown', json_decode($lines[1], true)['branch_name']);
        $this->assertSame('Unknown', json_decode($lines[2], true)['branch_name']);
        $this->assertSame(['missing_stock_scope'], json_decode($lines[2], true)['issues']);
        $this->assertSame('3 stock records require review. No data changed.', $lines[3]);
    }

    public function test_consistent_stock_exits_successfully_without_discrepancy_lines(): void
    {
        $scope = ['business_id' => 1, 'branch_id' => 1, 'product_id' => 2];
        [$status, $lines] = $this->runAudit([(object) $scope], [$scope + ['issues' => []]]);
        $this->assertSame(0, $status);
        $this->assertSame(['0 stock records require review. No data changed.'], $lines);
    }
}
