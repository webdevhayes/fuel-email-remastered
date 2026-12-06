<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class EmailMessageHeaderValidationMatrixTest extends TestCase {
 public static function invalidSettings(): array {return [['newline',"\r"],['newline','invalid'],['charset','utf 8'],['charset',"utf8\n"],['encoding','bad;value'],['encoding',[]],['useragent',"bad\r\nheader"],['priority',"1\nbad"],['return_path','<sender@example.com>'],['force_to','<recipient@example.com>']];}
 #[DataProvider('invalidSettings')]
 public function testRejectsSetting(string $key,mixed $value): void {$config=(require dirname(__DIR__).'/config/email.php')['defaults'];$config['encode_headers']=false;$config[$key]=$value;$d=new class($config) extends \Email\Email_Driver {protected function _send(){throw new LogicException('Transport reached');}};$d->from('sender@example.com')->to('recipient@example.com');$this->expectException(\EmailValidationFailedException::class);$d->send(false);}
}
