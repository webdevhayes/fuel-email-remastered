<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class EmailRecipientMatrixTest extends TestCase {
 private function driver(): \Email\Email_Driver {return new class(['encode_headers'=>false]) extends \Email\Email_Driver {protected function _send(){return true;}};}
 public static function lists(): array {return [['to'],['cc'],['bcc'],['reply_to']];}
 #[DataProvider('lists')]
 public function testRecipientFormats(string $method): void {$d=$this->driver();$d->$method(['a@example.com'=>'Alice','b@example.com']);$d->$method(['email'=>'c@example.com','name'=>'Carol']);$get='get_'.$method;$a=$d->$get();self::assertSame('Alice',$a['a@example.com']['name']);self::assertFalse($a['b@example.com']['name']);self::assertSame('Carol',$a['c@example.com']['name']);$d->$method('a@example.com','Updated');self::assertSame('Updated',$d->$get()['a@example.com']['name']);}
 #[DataProvider('lists')]
 public function testRejectsInvalidDisplayName(string $method): void {$this->expectException(\EmailValidationFailedException::class);$this->driver()->$method('a@example.com',"bad\r\nname");}
 #[DataProvider('lists')]
 public function testRejectsInvalidAddress(string $method): void {$this->expectException(\EmailValidationFailedException::class);$this->driver()->$method("bad\r\naddress");}
}
