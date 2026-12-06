<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class EmailAlternativeBodyMatrixTest extends TestCase {
 public static function cases(): array {$r=[];foreach(['head','title','style','script','span'] as $tag)foreach(["\n","\r\n"] as $nl)foreach([0,5,10,20,80] as $wrap)$r[]=[$tag,$nl,$wrap];return $r;}
 #[DataProvider('cases')]
 public function testAlternative(string $tag,string $nl,int $wrap): void {
 $html='<'.$tag.'>hidden</'.$tag.'><p>Alpha  beta</p><br />Gamma<br>Delta';
 $plain=($tag==='span'?'hidden':'').'Alpha beta'.$nl.'Gamma'.$nl.'Delta';
 $expected=$wrap?wordwrap($plain,$wrap,$nl,true):$plain;
 self::assertSame($expected,(new ReflectionMethod(\Email\Email_Driver::class,'generate_alt'))->invoke(null,$html,$wrap,$nl));
 }
}
