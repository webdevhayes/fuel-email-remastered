<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class SmtpResponseReadMatrixTest extends TestCase {
 public static function cases(): array {$r=[];foreach([220,235,250,354,421,450,451,500,535,550] as $code)foreach([1,2,3,4,5] as $count){$reply='';for($i=1;$i<$count;$i++)$reply.=$code.'-line '.$i."\r\n";$reply.=$code." final\r\n";$r[]=[$reply];}return $r;}
 #[DataProvider('cases')]
 public function testResponse(string $reply): void {$d=new class(['smtp'=>['timeout'=>1]]) extends \Email\Email_Driver_Smtp {public function readReply(string $reply){[$this->smtp_connection,$peer]=stream_socket_pair(STREAM_PF_UNIX,STREAM_SOCK_STREAM,STREAM_IPPROTO_IP);fwrite($peer,$reply."999 extra\r\n");try{return $this->smtp_get_response();}finally{fclose($peer);fclose($this->smtp_connection);$this->smtp_connection=null;}}};self::assertSame($reply,$d->readReply($reply));}
}
