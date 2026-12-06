<?php
use PHPUnit\Framework\TestCase;
final class EmailAttachmentCoverageTest extends TestCase {
 public function testAttachmentsAndConfiguration(): void {
  $driver=new class(['newline'=>"\r\n",'encode_headers'=>false]) extends \Email\Email_Driver {
   protected function _send(){return true;}
   public function attachmentsForTest(){return $this->attachments;}
  };
  self::assertSame($driver,$driver->set_config('custom.flag',false));
  self::assertFalse($driver->get_config('custom.flag',true));
  self::assertSame('fallback',$driver->get_config('missing','fallback'));
  self::assertSame($driver,$driver->priority(1));
  self::assertSame(1,$driver->get_config('priority'));
  self::assertSame($driver,$driver->pipelining(false));
  $driver->string_attach('hello','file.txt','test',false,'text/plain');
  $driver->string_attach('image','image.png','cid:inline',true,'image/png');
  $a=$driver->attachmentsForTest();
  self::assertSame('hello',base64_decode($a['attachment']['cid:test']['contents']));
  self::assertSame('image/png',$a['inline']['cid:inline']['mime']);
  self::assertSame($driver,$driver->clear_attachments());
  self::assertSame(['inline'=>[],'attachment'=>[]],$driver->attachmentsForTest());
 }
}
