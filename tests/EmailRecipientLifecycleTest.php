<?php
use PHPUnit\Framework\TestCase;
final class EmailRecipientLifecycleTest extends TestCase {
 public function testRecipientLists(): void {
  $d=new class(['encode_headers'=>false]) extends \Email\Email_Driver {protected function _send(){return true;}};
  $d->to('a@example.com','Alice')->cc('b@example.com')->bcc('c@example.com')->reply_to('d@example.com');
  self::assertSame('Alice',$d->get_to()['a@example.com']['name']);
  self::assertArrayHasKey('b@example.com',$d->get_cc());
  self::assertArrayHasKey('c@example.com',$d->get_bcc());
  self::assertArrayHasKey('d@example.com',$d->get_reply_to());
  $d->clear_to()->clear_cc()->clear_bcc()->clear_reply_to();
  self::assertSame([],$d->get_to());
  self::assertSame([],$d->get_cc());
  self::assertSame([],$d->get_bcc());
  self::assertSame([],$d->get_reply_to());
 }
}
