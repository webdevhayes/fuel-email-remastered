<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailAttachmentMatrixTest extends TestCase
{
    public static function cases(): array
    {
        $cases = [];
        foreach ([false,true] as $inline) {
            foreach ([null,'custom','cid:custom',' custom ','0'] as $cid) {
                foreach (['','0',"binary\0data",'Café',str_repeat('a',120)] as $payload) {
                    $cases[] = [$inline,$cid,$payload];
                }
            }
        }
        return $cases;
    }

    #[DataProvider('cases')]
    public function testStringAttachmentLifecycle(bool $inline, ?string $cid, string $payload): void
    {
        $driver = new AttachmentMatrixDriver(['newline'=>"\r\n"]);
        $filename = 'reports/result.txt';
        $expectedCid = empty($cid) ? 'cid:'.md5($filename) : (str_starts_with(trim($cid),'cid:') ? trim($cid) : 'cid:'.trim($cid));
        $disposition = $inline ? 'inline' : 'attachment';
        self::assertSame($driver,$driver->string_attach($payload,$filename,$cid,$inline,'text/plain'));
        $attachments = $driver->attachmentState();
        self::assertCount(1,$attachments[$disposition]);
        $entry = $attachments[$disposition][$expectedCid];
        self::assertSame([$filename,'result.txt'],$entry['file']);
        self::assertSame($payload,base64_decode($entry['contents'],true));
        self::assertSame('text/plain',$entry['mime']);
        self::assertSame($disposition,$entry['disp']);
        self::assertSame($expectedCid,$entry['cid']);
        self::assertSame($driver,$driver->clear_attachments());
        self::assertSame(['inline'=>[],'attachment'=>[]],$driver->attachmentState());
    }
}

final class AttachmentMatrixDriver extends \Email\Email_Driver
{
    protected function _send() { return true; }
    public function attachmentState(): array { return $this->attachments; }
}
