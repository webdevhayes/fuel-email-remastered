<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class EmailHeaderBoundaryCoverageTest extends TestCase {
 public static function invalid(): array {return [["bad\r\nvalue"],["bad\0value"],["bad\x7fvalue"],[[]]];}
 #[DataProvider('invalid')]
 public function testInvalidHeaderValues(mixed $value): void {
  $this->expectException(\EmailValidationFailedException::class);
  (new ReflectionMethod(\Email\Email_Driver::class,'validate_header_value'))->invoke(null,$value,'test');
 }
 public function testValidHeaderValues(): void {
  $m=new ReflectionMethod(\Email\Email_Driver::class,'validate_header_value');
  self::assertNull($m->invoke(null,'normal','test'));
  self::assertNull($m->invoke(null,"folded\r\n value",'test',true));
 }
 public function testInvalidHeaderName(): void {
  $this->expectException(\EmailValidationFailedException::class);
  (new ReflectionMethod(\Email\Email_Driver::class,'validate_header_name'))->invoke(null,'Bad Name');
 }
 public function testTransportWritesAllBytes(): void {
  $s=fopen('php://memory','w+');
  try {
   (new ReflectionMethod(\Email\Email_Driver::class,'write_transport'))->invoke(null,$s,'payload');
   rewind($s); self::assertSame('payload',stream_get_contents($s));
  } finally {fclose($s);}
 }
}
