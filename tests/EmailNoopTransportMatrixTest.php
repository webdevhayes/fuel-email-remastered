<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class EmailNoopTransportMatrixTest extends TestCase {
 public static function messages(): array {return [['plain',false],['<p>HTML</p>',true],['Unicode café',false],['',false],["line1\nline2",false]];}
 #[DataProvider('messages')]
 public function testNoop(string $body,bool $html): void {$config=(require dirname(__DIR__).'/config/email.php')['defaults'];$config['is_html']=$html;$config['encode_headers']=false;$config['wordwrap']=0;$d=new \Email\Email_Driver_Noop($config);$d->from('sender@example.com')->to('recipient@example.com')->subject('Fixture')->body($body);self::assertTrue($d->send(false));}
}
