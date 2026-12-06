<?php
use PHPUnit\Framework\TestCase;
final class EmailHtmlBodyCoverageTest extends TestCase {
 public function testHtmlBodyOptions(): void {
 $d=new class(['wordwrap'=>0,'newline'=>"\n",'remove_html_comments'=>true]) extends \Email\Email_Driver {protected function _send(){return true;} public function altForTest(){return $this->alt_body;}};
 self::assertSame($d,$d->html_body('<p>Hello</p><!-- hidden -->',true,false));
 self::assertSame('<p>Hello</p>',$d->get_body());self::assertSame('Hello',$d->altForTest());self::assertTrue($d->get_config('is_html'));
 $d->set_config('remove_html_comments',false);$d->html_body('<!-- keep -->',false,false);self::assertSame('<!-- keep -->',$d->get_body());
 }
}
