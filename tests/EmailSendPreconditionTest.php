<?php
use PHPUnit\Framework\TestCase;
final class EmailSendPreconditionTest extends TestCase {
 private function driver(): \Email\Email_Driver {return new class(['encode_headers'=>false,'from'=>['email'=>false,'name'=>false]]) extends \Email\Email_Driver {protected function _send(){throw new LogicException('Transport must not be reached');}};}
 public function testNoRecipients(): void {$this->expectException(\FuelException::class);$this->expectExceptionMessage('without recipients');$this->driver()->send(false);}
 public function testNoSender(): void {$d=$this->driver();$d->to('fixture@example.com');$this->expectException(\FuelException::class);$this->expectExceptionMessage('without from address');$d->send(false);}
}
