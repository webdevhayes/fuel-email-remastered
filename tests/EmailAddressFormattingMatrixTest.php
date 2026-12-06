<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class EmailAddressFormattingMatrixTest extends TestCase {
 public static function cases(): array {$r=[];foreach(['Alice','Bob Smith','A"B','A\\B','Élodie',false,'','0','A, B','A <B>'] as $name)foreach(range(1,5) as $count)$r[]=[$name,$count];return $r;}
 #[DataProvider('cases')]
 public function testFormat(mixed $name,int $count): void {$addresses=[];$expected=[];for($i=0;$i<$count;$i++){$email="user$i@example.test";$addresses[]=['email'=>$email,'name'=>$name];$expected[]=$name?'"'.str_replace(['\\','"'],['\\\\','\\"'],$name).'" <'.$email.'>':$email;}self::assertSame(implode(', ',$expected),(new ReflectionMethod(\Email\Email_Driver::class,'format_addresses'))->invoke(null,$addresses));}
}
