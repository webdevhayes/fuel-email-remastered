<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class EmailHeaderControlMatrixTest extends TestCase {
 public static function cases(): array {$r=[];foreach([0,1,2,3,4,5,6,7,8,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24,127] as $n)foreach(['subject','header'] as $field)$r[]=[$field,'before'.chr($n).'after'];return $r;}
 #[DataProvider('cases')]
 public function testRejectControl(string $field,string $value): void {$c=(require dirname(__DIR__).'/config/email.php')['defaults'];$c['encode_headers']=false;$d=new class($c) extends \Email\Email_Driver {protected function _send(){throw new LogicException('Transport reached');}};$d->from('sender@example.com')->to('recipient@example.com');$this->expectException(\EmailValidationFailedException::class);if($field==='subject')$d->subject($value);else $d->header('X-Fixture',$value);$d->send(false);}
}
