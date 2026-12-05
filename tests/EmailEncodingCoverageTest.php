<?php
use PHPUnit\Framework\TestCase;
final class EmailEncodingCoverageTest extends TestCase {
 private function invoke(string $method, mixed ...$args): mixed {
  return (new ReflectionMethod(\Email\Email_Driver::class,$method))->invoke(null,...$args);
 }
 public function testEncodingRoundTrips(): void {
  $value = "Hello café";
  self::assertSame($value,base64_decode($this->invoke('encode_string',$value,'base64',"\r\n")));
  self::assertSame($value,quoted_printable_decode($this->invoke('encode_string',$value,'quoted-printable',"\r\n")));
 }
 public function testUnsupportedEncoding(): void {
  $this->expectException(\InvalidEmailStringEncoding::class);
  $this->invoke('encode_string','hello','unsupported',"\n");
 }
 public function testPlainTextAlternative(): void {
  self::assertSame("Hello\nWorld",$this->invoke('generate_alt','<script>hidden</script>Hello<br>World',0,"\n"));
  self::assertSame("abcd\nef",$this->invoke('generate_alt','abcdef',4,"\n"));
 }
 public function testAddressFormatting(): void {
  self::assertSame('a@example.com, "Alice" <b@example.com>',$this->invoke('format_addresses',[['name'=>false,'email'=>'a@example.com'],['name'=>'Alice','email'=>'b@example.com']]));
  self::assertSame('',$this->invoke('format_addresses',[]));
 }
}
