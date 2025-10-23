<?php
use PHPUnit\Framework\TestCase;
use MichaelOrenda\Etherpad\EtherpadClient;

class EtherpadClientTest extends TestCase
{
    public function testInitialization()
    {
        $client = new EtherpadClient('http://localhost:9001', 'apikey');
        $this->assertInstanceOf(EtherpadClient::class, $client);
    }
}
