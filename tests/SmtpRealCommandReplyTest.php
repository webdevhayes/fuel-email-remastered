<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class SmtpRealCommandReplyTest extends TestCase {
 public static function cases(): array {
 $r=[];foreach(['EHLO fixture','MAIL FROM:<sender@example.test>','RCPT TO:<recipient@example.test>','DATA','QUIT'] as $command)foreach([220,250,251,354,550] as $code)foreach([true,false] as $accept)$r[]=[$command,$code,$accept];return $r;
 }
 #[DataProvider('cases')]
 public function testCommand(string $command,int $code,bool $accept): void {
 $driver=new class(['smtp'=>['timeout'=>1]]) extends \Email\Email_Driver_Smtp {
 public function exchange($command,$code,$accept){
 [$this->smtp_connection,$peer]=stream_socket_pair(STREAM_PF_UNIX,STREAM_SOCK_STREAM,STREAM_IPPROTO_IP);
 fwrite($peer,$code." fixture reply\r\n");
 try {
 try {$result=$this->smtp_send($command,$accept?[$code]:[999],true);}
 catch(\Email\SmtpCommandFailureException $e){$result=$e;}
 return [$result,fgets($peer)];
 }finally{fclose($peer);fclose($this->smtp_connection);$this->smtp_connection=null;}
 }};
 [$result,$wire]=$driver->exchange($command,$code,$accept);
 self::assertSame($command."\r\n",$wire);
 if($accept)self::assertSame($code,$result);
 else {self::assertInstanceOf(\Email\SmtpCommandFailureException::class,$result);self::assertStringContainsString('received '.$code,$result->getMessage());self::assertStringNotContainsString('fixture reply',$result->getMessage());}
 }
}
