<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class EmailMimeTypeCoverageTest extends TestCase {
 public static function types(): array {return [['plain','text/plain'],['html','text/html'],['plain_attach','multipart/related; boundary=x'],['html_attach','multipart/related; boundary=x'],['html_alt_attach','multipart/mixed; boundary=x'],['html_inline_attach','multipart/mixed; boundary=x'],['html_alt_inline_attach','multipart/mixed; boundary=x'],['html_alt_inline','multipart/alternative; boundary=x'],['html_alt','multipart/alternative; boundary=x'],['html_inline','multipart/alternative; boundary=x']];}
 #[DataProvider('types')]
 public function testContentType(string $type,string $expected): void {$d=new class(['force_mixed'=>false]) extends \Email\Email_Driver {protected function _send(){return true;}};self::assertSame($expected,(new ReflectionMethod($d,'get_content_type'))->invoke($d,$type,'boundary=x'));}
 public function testInvalidType(): void {$d=new class(['force_mixed'=>true]) extends \Email\Email_Driver {protected function _send(){return true;}};$m=new ReflectionMethod($d,'get_content_type');self::assertSame('multipart/mixed; boundary=x',$m->invoke($d,'plain_attach','boundary=x'));$this->expectException(\FuelException::class);$m->invoke($d,'invalid','boundary=x');}
}
