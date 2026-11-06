<?php

namespace Tests\Unit;

use App\Libraries\Llm\QuickPromptParser;
use CodeIgniter\Test\CIUnitTestCase;

class QuickPromptParserTest extends CIUnitTestCase
{
    protected QuickPromptParser $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new QuickPromptParser();
    }

    public function testExtractsDepokFromUserPrompt()
    {
        // Bug reported by user: "saya ingin pergi ke depok" should parse destination as Depok, NOT Bali
        $parsed = $this->parser->parse('saya ingin pergi ke depok');
        $this->assertEquals('Depok', $parsed['destination']);
    }

    public function testExtractsVariousDestinationPhrasings()
    {
        // 1. Preposition 'ke'
        $res1 = $this->parser->parse('mau liburan ke Sawangan Depok 2 hari');
        $this->assertEquals('Depok', $res1['destination']);
        $this->assertEquals(2, $res1['duration_days']);

        // 2. Preposition 'pergi ke'
        $res2 = $this->parser->parse('pergi ke Bekasi budget 1 juta berdua');
        $this->assertEquals('Bekasi', $res2['destination']);
        $this->assertEquals(2, $res2['people_count']);
        $this->assertEquals(1000000, $res2['budget']);

        // 3. Known destination: Dieng
        $res3 = $this->parser->parse('trip ke Dieng 3 hari');
        $this->assertEquals('Dieng', $res3['destination']);
        $this->assertEquals(3, $res3['duration_days']);

        // 4. Starting word destination
        $res4 = $this->parser->parse('Depok 2 hari budget 500rb');
        $this->assertEquals('Depok', $res4['destination']);
        $this->assertEquals(2, $res4['duration_days']);

        // 5. Bali explicit
        $res5 = $this->parser->parse('liburan ke Bali 4 hari suka pantai');
        $this->assertEquals('Bali', $res5['destination']);
        $this->assertEquals(4, $res5['duration_days']);
        $this->assertContains('Pantai', $res5['style']);
    }

    public function testFallbackWhenNoDestinationProvided()
    {
        $res = $this->parser->parse('liburan santai 3 hari budget 2 juta berdua');
        $this->assertNotEmpty($res['destination']);
        $this->assertEquals(3, $res['duration_days']);
        $this->assertEquals(2, $res['people_count']);
    }
}
