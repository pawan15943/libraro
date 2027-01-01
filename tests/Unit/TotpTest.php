<?php

namespace Tests\Unit;

use App\Support\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'; // "12345678901234567890", RFC 6238 appendix B

    public function test_codes_match_the_rfc_vectors(): void
    {
        foreach ([59 => '287082', 1111111109 => '081804', 1234567890 => '005924', 2000000000 => '279037'] as $time => $code) {
            $this->assertSame($code, Totp::at(self::SECRET, intdiv($time, 30)));
        }
    }

    public function test_one_step_early_or_late_is_accepted_but_not_two(): void
    {
        $this->assertSame(1, Totp::match(self::SECRET, '287082', 59 + 30));
        $this->assertNull(Totp::match(self::SECRET, '287082', 59 + 60));
        $this->assertNull(Totp::match(self::SECRET, '000000', 59));
    }
}
