<?php

namespace Tests\Unit;

use App\Models\License;
use App\Services\LicenseKeyGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseKeyGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private const FORMAT_REGEX = '/^ARCM-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/';

    public function test_generated_keys_match_format_and_exclude_ambiguous_characters(): void
    {
        $generator = new LicenseKeyGenerator;
        $generated = [];

        for ($i = 0; $i < 100; $i++) {
            $key = $generator->generate();

            $this->assertMatchesRegularExpression(self::FORMAT_REGEX, $key);

            $body = substr($key, 5);
            $this->assertDoesNotMatchRegularExpression('/[0O1I]/', $body);

            $generated[] = $key;
        }

        $this->assertCount(100, array_unique($generated));
    }

    public function test_generator_avoids_existing_keys_in_database(): void
    {
        $existingKey = 'ARCM-ABCD-EFGH-JKLM';
        License::factory()->create(['license_key' => $existingKey]);

        $generator = new class($existingKey) extends LicenseKeyGenerator
        {
            private int $calls = 0;

            public function __construct(private readonly string $collidingKey) {}

            public function generateCandidate(): string
            {
                $this->calls++;

                if ($this->calls === 1) {
                    return $this->collidingKey;
                }

                return 'ARCM-2345-6789-NPQR';
            }
        };

        $key = $generator->generate();

        $this->assertSame('ARCM-2345-6789-NPQR', $key);
        $this->assertNotSame($existingKey, $key);
    }
}
