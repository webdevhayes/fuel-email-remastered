<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class EmailMessageConstructionMatrixTest extends TestCase {
 public static function types(): array {return [[false,false,false,false,'plain'],[false,false,false,true,'plain_attach'],[true,false,false,false,'html'],[true,true,false,false,'html_alt'],[true,false,true,false,'html_inline'],[true,true,true,false,'html_alt_inline'],[true,false,false,true,'html_attach'],[true,true,false,true,'html_alt_attach'],[true,false,true,true,'html_inline_attach'],[true,true,true,true,'html_alt_inline_attach']];}
 #[DataProvider('types')]
 public function testBuild(bool $html,bool $alt,bool $inline,bool $attach,string $type): void {
 $config=(require dirname(__DIR__).'/config/email.php')['defaults'];$config['is_html']=$html;$config['encode_headers']=false;$config['wordwrap']=0;
 $d=new class($config) extends \Email\Email_Driver {public array $message=[];protected function _send(){$this->message=$this->build_message(true);return true;}public function typeForTest(){return $this->type;}};
 $d->from('sender@example.com')->to('recipient@example.com')->bcc('hidden@example.com')->subject('Fixture')->body($html?'<p>Fixture</p>':'Fixture');
 if($alt)$d->alt_body('Alternative');if($inline)$d->string_attach('image','image.png','image',true,'image/png');if($attach)$d->string_attach('text','file.txt','file',false,'text/plain');
 self::assertTrue($d->send(false));self::assertSame($type,$d->typeForTest());$message=implode("\n",$d->message);self::assertStringContainsString('Fixture',$message);self::assertStringNotContainsString('Bcc:',$message);if($attach)self::assertStringContainsString('file.txt',$message);if($inline)self::assertStringContainsString('image.png',$message);
 }
}
