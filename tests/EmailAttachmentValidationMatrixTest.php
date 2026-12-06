<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class EmailAttachmentValidationMatrixTest extends TestCase {
 public static function cases(): array {return [["bad\nname.txt",'text/plain','id'],['file.txt',"text/plain\nbad",'id'],['file.txt','text/plain','<bad>'],['file.txt','text/plain',"bad\nid"]];}
 #[DataProvider('cases')]
 public function testInvalidAttachment(string $name,string $mime,string $cid): void {$config=(require dirname(__DIR__).'/config/email.php')['defaults'];$config['encode_headers']=false;$d=new class($config) extends \Email\Email_Driver {protected function _send(){throw new LogicException('Transport reached');}};$d->from('sender@example.com')->to('recipient@example.com');$this->expectException(\EmailValidationFailedException::class);$d->string_attach('fixture',$name,$cid,true,$mime);$d->send(false);}
}
