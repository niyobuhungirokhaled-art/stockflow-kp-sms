<?php

namespace Tests\Feature;

use Tests\TestCase;

class PurchaseDetailsTemplateTest extends TestCase
{
    public function test_device_edit_button_does_not_break_subsequent_return_sections(): void
    {
        $compiled = app('blade.compiler')->compileString(
            file_get_contents(resource_path('views/tenant/purchases/show.blade.php'))
        );

        // A raw PHP directive swallowed the subsequent loops and left purchaseReturn undefined.
        $this->assertStringNotContainsString('@php', $compiled);
        $this->assertStringNotContainsString('@foreach', $compiled);
        $this->assertStringNotContainsString('@endif', $compiled);
        $this->assertStringContainsString('$editingDevice = $errors->any()', $compiled);
        $this->assertStringContainsString('$purchaseReturn = $returnItems->first()->saleReturn;', $compiled);
        $this->assertStringContainsString('tenant.purchases.devices.identifiers.update', $compiled);
    }
}
