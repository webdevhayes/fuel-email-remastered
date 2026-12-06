<?php
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
final class SmtpReplyMatrixTest extends TestCase {
    public static function cases(): array {
        $cases=[];
        foreach ([220,235,250,251,334,354,421,450,550,554] as $code) {
            foreach (range(1,5) as $lines) { $cases[]=[$code,$lines]; }
        }
        return $cases;
    }
    #[DataProvider('cases')]
    public function testReplyFraming(int $code,int $lines): void {
        $pair=stream_socket_pair(STREAM_PF_UNIX,STREAM_SOCK_STREAM,STREAM_IPPROTO_IP);
        self::assertIsArray($pair);
        $driver=new SmtpReplyMatrixFixture(['smtp'=>['timeout'=>1]]);
        $reply='';
        for($i=1;$i<=$lines;$i++) { $reply.=$code.($i===$lines?' ':'-').'line '.$i."\r\n"; }
        try {
            fwrite($pair[1],$reply."250 next\r\n");
            $driver->attachSocket($pair[0]);
            self::assertSame($reply,$driver->readReply());
            self::assertSame("250 next\r\n",$driver->readReply());
        } finally { $driver->closeSocket(); fclose($pair[1]); }
    }
}
final class SmtpReplyMatrixFixture extends \Email\Email_Driver_Smtp {
    public function attachSocket($socket): void { $this->smtp_connection=$socket; }
    public function readReply(): string { return $this->smtp_get_response(); }
    public function closeSocket(): void { $this->smtp_abort(); }
}
