<?php
declare(strict_types=1);

namespace OneShell\StockCheck\Test\Unit;

use OneShell\StockCheck\Model\Signer;
use PHPUnit\Framework\TestCase;

class SignerTest extends TestCase
{
    private const SECRET = '0123456789abcdef0123456789abcdef';

    /** Same vector is asserted on OneShell's server (StockCheckSignerTest.java). */
    public function testKnownVectorMatchesOneShellServer(): void
    {
        self::assertSame(
            '96737bd8a9036aeb9d30b7a18c7c73c783deb7a68bbc495aa8978824c7089f5c',
            (new Signer())->sign(self::SECRET, 'acer', 'NX.KABSI.001', 1893456000)
        );
    }

    public function testPopupUrlCarriesSignedFields(): void
    {
        $signer = new Signer();
        $url = $signer->popupUrl('https://api.oneshell.in/', self::SECRET, 'acer', 'NX.KABSI.001', 1800, 'Aspire 7 & more', 1893454200);

        self::assertStringStartsWith('https://api.oneshell.in/v1/vendor/stockcheck/popup?', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        self::assertSame('acer', $q['account']);
        self::assertSame('NX.KABSI.001', $q['sku']);
        self::assertSame('1893456000', $q['expires']);
        self::assertSame('Aspire 7 & more', $q['name']);
        self::assertSame($signer->sign(self::SECRET, 'acer', 'NX.KABSI.001', 1893456000), $q['sig']);
    }

    public function testTtlIsCappedToOneHour(): void
    {
        $url = (new Signer())->popupUrl('https://api.oneshell.in', self::SECRET, 'acer', 'SKU', 99999, '', 1000);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        self::assertSame((string) (1000 + Signer::MAX_TTL_SECONDS), $q['expires']);
        self::assertArrayNotHasKey('name', $q);
    }
}
