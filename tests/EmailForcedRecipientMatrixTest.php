<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class EmailForcedRecipientMatrixTest extends TestCase {
 public static function addresses(): array {return [['first@example.com'],['second@example.org'],['test+tag@example.net']];}
 #[DataProvider('addresses')]
 public function testForcedRecipient(string $target): void {$config=(require dirname(__DIR__).'/config/email.php')['defaults'];$config['force_to']=$target;$config['encode_headers']=false;$config['is_html']=false;$d=new class($config) extends \Email\Email_Driver {public array $message=[];protected function _send(){$this->message=$this->build_message();return true;}};$d->from('sender@example.com')->to('original@example.com')->cc('copy@example.com')->bcc('hidden@example.com')->reply_to('reply@example.com')->subject('Fixture')->body('Body');self::assertTrue($d->send(false));$headers=$d->message['header'];self::assertStringContainsString($target,$headers);self::assertStringNotContainsString('original@example.com',$headers);self::assertStringNotContainsString('copy@example.com',$headers);self::assertStringNotContainsString('hidden@example.com',$headers);}
}
