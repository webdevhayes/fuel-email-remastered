<?php
use PHPUnit\Framework\TestCase;
final class EmailAttachmentHeadersCoverageTest extends TestCase {
 public function testInlineAndRegularHeaders(): void {
 $d=new class(['newline'=>"\r\n"]) extends \Email\Email_Driver {protected function _send(){return true;}};
 $d->string_attach('image','image.png','image',true,'image/png');$d->string_attach('text','file.txt','file',false,'text/plain');
 $m=new ReflectionMethod($d,'get_attachment_headers');
 $inline=$m->invoke($d,'inline','boundary');$regular=$m->invoke($d,'attachment','boundary');
 self::assertStringContainsString('Content-ID: <image>',$inline);self::assertStringContainsString('Content-Disposition: inline; filename="image.png"',$inline);
 self::assertStringContainsString('Content-Disposition: attachment; filename="file.txt"',$regular);self::assertStringNotContainsString('Content-ID:',$regular);
 }
}
