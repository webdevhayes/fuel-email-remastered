<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class EmailMessageCoverageTest extends TestCase
{
    private function driver(): \Email\Email_Driver
    {
        return new class(['encode_headers'=>false, 'newline'=>"\r\n"]) extends \Email\Email_Driver {
            protected function _send() { throw new LogicException('Transport must not be called'); }
        };
    }

    public function testBodyAndSubject(): void
    {
        $driver = $this->driver();
        self::assertSame($driver, $driver->body(123)->subject('Example'));
        self::assertSame('123', $driver->get_body());
        self::assertSame('Example', $driver->get_subject());
    }

    public function testRecipientListsAreIndependent(): void
    {
        $driver = $this->driver();
        $driver->to('a@example.com','A')->cc('b@example.com')->bcc('c@example.com')->reply_to('d@example.com');
        self::assertSame(['name'=>'A','email'=>'a@example.com'], $driver->get_to()['a@example.com']);
        $driver->clear_recipients();
        self::assertSame([], $driver->get_to());
        self::assertSame([], $driver->get_cc());
        self::assertSame([], $driver->get_bcc());
        self::assertArrayHasKey('d@example.com', $driver->get_reply_to());
        $driver->clear_addresses();
        self::assertSame([], $driver->get_reply_to());
    }

    public function testHtmlCommentsAreRemoved(): void
    {
        $driver = $this->driver();
        $driver->html_body('<p>Hello</p><!-- hidden -->', false, false);
        self::assertSame('<p>Hello</p>', $driver->get_body());
    }

    public static function invalidHeaders(): iterable
    {
        yield ['subject', ["Hello\r\nBcc: test@example.com"]];
        yield ['from', ["a@example.com\n"]];
        yield ['to', ['a@example.com', "Name\r\n"]];
        yield ['cc', ["a@example.com\0"]];
        yield ['bcc', ["a@example.com\r"]];
        yield ['reply_to', ["a@example.com\n"]];
        yield ['return_path', ["a@example.com\n"]];
        yield ['header', ['Bad Name', 'value']];
        yield ['header', ['X-Test', "value\n"]];
    }

    #[DataProvider('invalidHeaders')]
    public function testInvalidHeaderIsRejected(string $method, array $arguments): void
    {
        $this->expectException(\EmailValidationFailedException::class);
        $this->driver()->$method(...$arguments);
    }
}
