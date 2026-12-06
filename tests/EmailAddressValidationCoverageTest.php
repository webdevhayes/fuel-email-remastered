<?php
use PHPUnit\Framework\TestCase;
final class EmailAddressValidationCoverageTest extends TestCase {
 private function driver(): \Email\Email_Driver {
  return new class(['newline'=>"\r\n",'encode_headers'=>false,'return_path'=>false]) extends \Email\Email_Driver {
   protected function _send(){return true;}
   public function validateForTest(){return $this->validate_addresses();}
   public function envelopeForTest(){return $this->shell_envelope_sender();}
  };
 }
 public function testAddressValidation(): void {
  $d=$this->driver();
  $d->from('sender@example.com')->to('recipient@example.com');
  self::assertTrue($d->validateForTest());
  $d->cc('invalid');
  self::assertSame('invalid',$d->validateForTest()['cc'][0]['email']);
 }
 public function testEnvelopeSender(): void {
  $d=$this->driver();
  $d->from('sender@example.com');
  self::assertSame(escapeshellarg('sender@example.com'),$d->envelopeForTest());
  $d->return_path('bounce@example.com');
  self::assertSame(escapeshellarg('bounce@example.com'),$d->envelopeForTest());
 }
 public function testInvalidEnvelopeRejected(): void {
  $d=$this->driver();
  $d->from('invalid');
  $this->expectException(\EmailValidationFailedException::class);
  $d->envelopeForTest();
 }
}
