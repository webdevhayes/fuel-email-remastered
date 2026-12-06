<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class SmtpProtocolMatrixTest extends TestCase {
 public static function invalidCommands(): array {return array_map(fn($n)=>["EHLO fixture".chr($n)], [0,1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,31,127]);}
 #[DataProvider('invalidCommands')]
 public function testInvalidCommand(string $command): void {$d=new \Email\Email_Driver_Smtp([]);$this->expectException(\Email\SmtpCommandFailureException::class);(new ReflectionMethod($d,'smtp_send'))->invoke($d,$command,250);}
 public static function responses(): array {return [["250 OK\r\n",250,true],["550 Rejected\r\n",550,true],["250-first\r\n250 last\r\n",250,false]];}
 #[DataProvider('responses')]
 public function testResponse(string $response,int $code,bool $number): void {$d=new class(['smtp'=>['timeout'=>1]],$response) extends \Email\Email_Driver_Smtp {public function __construct(array $c,private string $reply){parent::__construct($c);$this->smtp_connection=fopen('php://memory','w+');}protected function smtp_get_response(){return $this->reply;}public function __destruct(){fclose($this->smtp_connection);$this->smtp_connection=null;}};self::assertSame($number?$code:$response,(new ReflectionMethod($d,'smtp_send'))->invoke($d,'EHLO fixture',$code,$number));}
}
