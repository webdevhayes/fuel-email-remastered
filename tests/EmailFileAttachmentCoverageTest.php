<?php
use PHPUnit\Framework\TestCase;
final class EmailFileAttachmentCoverageTest extends TestCase {
 private function driver(): \Email\Email_Driver {return new class(['attach_paths'=>[sys_get_temp_dir().'/'],'newline'=>"\r\n",'encode_headers'=>false]) extends \Email\Email_Driver {protected function _send(){return true;} public function attachmentsForTest(){return $this->attachments;}};}
 public function testFileAttachment(): void {$file=tempnam(sys_get_temp_dir(),'fuel-mail-');try{file_put_contents($file,'fixture');$d=$this->driver();$d->attach(basename($file),false,'fixture','text/plain','named.txt');$a=$d->attachmentsForTest()['attachment']['cid:fixture'];self::assertSame('named.txt',$a['file'][1]);self::assertSame('fixture',base64_decode($a['contents']));}finally{unlink($file);}}
 public function testMissingAttachment(): void {$this->expectException(\AttachmentNotFoundException::class);$this->driver()->attach('missing-'.bin2hex(random_bytes(12)));}
 public function testEmptyAttachment(): void {$file=tempnam(sys_get_temp_dir(),'fuel-mail-');try{$this->expectException(\InvalidAttachmentsException::class);$this->driver()->attach(basename($file));}finally{unlink($file);}}
}
