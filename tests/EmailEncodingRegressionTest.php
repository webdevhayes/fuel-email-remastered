<?php
use PHPUnit\Framework\TestCase;
final class EmailEncodingRegressionTest extends TestCase {
 private function call(string $method,mixed ...$args): mixed {
  return (new ReflectionMethod(\Email\Email_Driver::class,$method))->invoke(null,...$args);
 }
 public function testEncodingRoundTrips(): void {
  $value="Hello café";
  self::assertSame($value,base64_decode($this->call('encode_string',$value,'base64',"\r\n")));
  self::assertSame($value,quoted_printable_decode($this->call('encode_string',$value,'quoted-printable',"\r\n")));
 }
 public function testInvalidEncoding(): void {
  $this->expectException(\InvalidEmailStringEncoding::class);
  $this->call('encode_string','hello','unsupported',"\n");
 }
 public function testAlternativeBody(): void {
  self::assertSame("Hello\nWorld",$this->call('generate_alt','<script>hidden</script>Hello<br>World',0,"\n"));
  self::assertSame("abcd\nef",$this->call('generate_alt','abcdef',4,"\n"));
 }
 public function testAddressFormatting(): void {
  self::assertSame('a@example.com, "Alice" <b@example.com>',$this->call('format_addresses',[['name'=>false,'email'=>'a@example.com'],['name'=>'Alice','email'=>'b@example.com']]));
  self::assertSame('',$this->call('format_addresses',[]));
 }
}
