<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class EmailEnvelopeMatrixTest extends TestCase {
 public static function validCases(): array {return array_map(fn($s)=>[$s],['a@example.com','first.last@example.com','a+b@example.com','a_b@example.com','a-b@example.com','123@example.com','a@sub.example.com','A@EXAMPLE.COM','a@example.org','a@example.net']);}
 public static function invalidCases(): array {return array_map(fn($s)=>[$s],['','invalid','a@','@example.com','a b@example.com','<a@example.com>','a@example.com;','a@example.com,','a@example.com\n',"a\r\n@example.com",'a@@example.com','a@-example.com','a@example..com','a..b@example.com','a@example.com ']);}
 private function driver(string $sender): \Email\Email_Driver {$c=(require dirname(__DIR__).'/config/email.php')['defaults'];$c['from']['email']=$sender;return new class($c) extends \Email\Email_Driver {protected function _send(){return true;}public function envelope(){return $this->shell_envelope_sender();}};}
 #[DataProvider('validCases')]
 public function testValid(string $sender): void {self::assertSame(escapeshellarg($sender),$this->driver($sender)->envelope());}
 #[DataProvider('invalidCases')]
 public function testInvalid(string $sender): void {$this->expectException(\EmailValidationFailedException::class);$this->driver($sender)->envelope();}
}
