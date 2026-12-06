<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class EmailNewlineCoverageTest extends TestCase {
 public static function encodings(): array {return [['7bit'],['8bit']];}
 #[DataProvider('encodings')]
 public function testNormalizesLineEndings(string $encoding): void {
  $m=new ReflectionMethod(\Email\Email_Driver::class,'encode_string');
  self::assertSame("a\r\nb\r\nc",$m->invoke(null,"a\nb\rc\n",$encoding,"\r\n"));
 }
 public function testBase64Wrapping(): void {
  $m=new ReflectionMethod(\Email\Email_Driver::class,'encode_string');
  $value=str_repeat('x',100);
  $encoded=$m->invoke(null,$value,'base64',"\r\n");
  self::assertSame(76,strlen(explode("\r\n",$encoded)[0]));
  self::assertSame($value,base64_decode($encoded));
 }
}
