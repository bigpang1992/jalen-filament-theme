<?php

namespace Tests\Unit;

use Jalen\FilamentTheme\Foundation\Support\ServerSnapshot;
use Tests\TestCase;

class ServerSnapshotTest extends TestCase
{
    public function test_collect_returns_structure_without_secrets(): void
    {
        $snapshot = ServerSnapshot::collect();

        $this->assertSame(['items', 'meters'], array_keys($snapshot));
        $this->assertNotEmpty($snapshot['items']);

        $values = [];

        foreach ($snapshot['items'] as $item) {
            $this->assertIsArray($item);
            $this->assertSame(['label', 'value'], array_keys($item));
            $this->assertIsString($item['label']);
            $this->assertIsString($item['value']);
            $this->assertNotSame('', $item['label']);
            $values[] = $item['value'];
        }

        foreach ($snapshot['meters'] as $meter) {
            $this->assertIsArray($meter);
            $this->assertArrayHasKey('label', $meter);
            $this->assertArrayHasKey('value', $meter);
            $this->assertArrayHasKey('foot', $meter);
            $this->assertIsString($meter['label']);
            $this->assertIsInt($meter['value']);
            $this->assertGreaterThanOrEqual(0, $meter['value']);
            $this->assertLessThanOrEqual(100, $meter['value']);
            $this->assertIsString($meter['foot']);
            $values[] = (string) $meter['value'];
            $values[] = $meter['foot'];
        }

        $blob = implode("\n", $values);
        $appKey = (string) config('app.key');

        if ($appKey !== '') {
            $this->assertStringNotContainsString($appKey, $blob);
        }

        $adminPassword = (string) config('jalen-foundation.admin_password', '');

        if (strlen($adminPassword) >= 8) {
            $this->assertStringNotContainsString($adminPassword, $blob);
        }

        foreach (['password', 'APP_KEY', 'DB_PASSWORD', 'SECRET'] as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $blob);
        }
    }
}
