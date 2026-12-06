<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailMimeBehaviorMatrixTest extends TestCase
{
    private function call(string $method, mixed ...$args): mixed
    {
        return (new ReflectionMethod(\Email\Email_Driver::class, $method))->invoke(null, ...$args);
    }

    public static function payloads(): array
    {
        return [[''],['plain'],['0'],['Café'],['🔒'],["a\0b"],["a\r\nb"],[str_repeat('x',57)],[str_repeat('x',58)],[str_repeat('abc',100)]];
    }

    #[DataProvider('payloads')]
    public function testBase64RoundTrip(string $payload): void
    {
        $encoded = $this->call('encode_string', $payload, 'base64', "\r\n");
        self::assertSame($payload, base64_decode($encoded, true));
        foreach (explode("\r\n", $encoded) as $line) {
            self::assertLessThanOrEqual(76, strlen($line));
        }
    }

    #[DataProvider('payloads')]
    public function testQuotedPrintableRoundTrip(string $payload): void
    {
        $encoded = $this->call('encode_string', $payload, 'quoted-printable', "\r\n");
        self::assertSame($payload, quoted_printable_decode($encoded));
    }

    public static function newlineCases(): array
    {
        $cases = [];
        foreach (["\n","\r\n"] as $target) {
            foreach (["\n","\r","\r\n","\n\r",""] as $source) {
                $cases[] = ['a'.$source.'b', $target, 'a'.($source === '' ? '' : $target).'b'];
            }
        }
        return $cases;
    }

    #[DataProvider('newlineCases')]
    public function testNewlineNormalization(string $input, string $target, string $expected): void
    {
        self::assertSame($expected, $this->call('prep_newlines', $input, $target));
    }

    public static function alternatives(): array
    {
        return [
            ['<p>Hello</p>', 'Hello'],
            ['<b>Bold</b>', 'Bold'],
            ['<i>Italic</i>', 'Italic'],
            ['a<br>b', "a\nb"],
            ['a<br />b', "a\nb"],
            ['<head>hidden</head>visible', 'visible'],
            ['<script>hidden</script>visible', 'visible'],
            ['<style>hidden</style>visible', 'visible'],
            ['<title>hidden</title>visible', 'visible'],
            ['  a   b  ', 'a b'],
            ['<SCRIPT>hidden</SCRIPT>visible', 'visible'],
            ['<STYLE>hidden</STYLE>visible', 'visible'],
            ['<HEAD>hidden</HEAD>visible', 'visible'],
            ['<TITLE>hidden</TITLE>visible', 'visible'],
            ['a|b', 'a|b'],
            ['a||b', 'a||b'],
            ['a | b', 'a | b'],
            ['a<BR>b', "a\nb"],
            ['a<Br/>b', "a\nb"],
            ['<script type="text/javascript">hidden</script>visible', 'visible'],
        ];
    }

    #[DataProvider('alternatives')]
    public function testPlainTextAlternative(string $html, string $expected): void
    {
        self::assertSame($expected, $this->call('generate_alt', $html, 0, "\n"));
    }
}
