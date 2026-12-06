<?php
use PHPUnit\Framework\TestCase;
final class EmailClearListsCoverageTest extends TestCase {
 public function testClearRecipientsPreservesReplyTo(): void {$d=new class(['encode_headers'=>false]) extends \Email\Email_Driver {protected function _send(){return true;}};$d->to('a@example.com')->cc('b@example.com')->bcc('c@example.com')->reply_to('d@example.com');self::assertSame($d,$d->clear_recipients());self::assertSame([],$d->get_to());self::assertSame([],$d->get_cc());self::assertSame([],$d->get_bcc());self::assertArrayHasKey('d@example.com',$d->get_reply_to());$d->clear_addresses();self::assertSame([],$d->get_reply_to());}
}
