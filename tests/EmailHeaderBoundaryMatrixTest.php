<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailHeaderBoundaryMatrixTest extends TestCase
{
    private function invokeValidator(string $method, mixed ...$args): void
    {
        (new ReflectionMethod(\Email\Email_Driver::class, $method))->invoke(null, ...$args);
    }

    public static function invalidNames(): array
    {
        return [
            [''], ['Subject:'], ['X Header'], ["X\tHeader"], ["X\nHeader"],
            ["X\rHeader"], ["X\0Header"], ['X(Header)'], ['X/Header'],
            ['X=Header'], ['X,Header'], ['X;Header'], ['Xé'], [123], [null],
        ];
    }

    #[DataProvider('invalidNames')]
    public function testInvalidHeaderNames(mixed $name): void
    {
        $this->expectException(\Email\EmailValidationFailedException::class);
        $this->invokeValidator('validate_header_name', $name);
    }

    public static function validNames(): array
    {
        return [
            ['Subject'], ['X-Custom-Header'], ['MIME-Version'], ['Content-Type'],
            ['X_Trace'], ['X.1'], ['X+Tag'], ['X!Tag'], ['X~Tag'], ['123'],
        ];
    }

    #[DataProvider('validNames')]
    public function testValidHeaderNames(string $name): void
    {
        $this->invokeValidator('validate_header_name', $name);
        $this->addToAssertionCount(1);
    }

    public static function invalidValues(): array
    {
        return [
            ["a\r\nb", false], ["a\nb", false], ["a\rb", false],
            ["a\0b", false], ["a\x01b", false], ["a\x08b", false],
            ["a\x0bb", false], ["a\x0cb", false], ["a\x1fb", false],
            ["a\x7fb", false], [[], false], [new stdClass(), false],
            ["a\r\n b", false], ["a\r\nb", true], ["a\r b", true],
        ];
    }

    #[DataProvider('invalidValues')]
    public function testInvalidHeaderValues(mixed $value, bool $folded): void
    {
        $this->expectException(\Email\EmailValidationFailedException::class);
        $this->invokeValidator('validate_header_value', $value, 'test header', $folded);
    }

    public static function validValues(): array
    {
        return [
            ['ordinary subject', false], ['', false], [null, false],
            [0, false], [false, false], ['Café', false], ["a\tb", false],
            ["a\r\n b", true], ["a\n\tb", true], ["a\r\n b\r\n c", true],
        ];
    }

    #[DataProvider('validValues')]
    public function testValidHeaderValues(mixed $value, bool $folded): void
    {
        $this->invokeValidator('validate_header_value', $value, 'test header', $folded);
        $this->addToAssertionCount(1);
    }
}
