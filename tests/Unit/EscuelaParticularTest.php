<?php

namespace Tests\Unit;

use App\Support\EscuelaParticular;
use PHPUnit\Framework\TestCase;

class EscuelaParticularTest extends TestCase
{
    public function test_detecta_prefijo_al_inicio(): void
    {
        $this->assertTrue(EscuelaParticular::esParticular('15PPR123456'));
        $this->assertTrue(EscuelaParticular::esParticular('15pba0001'));
        $this->assertTrue(EscuelaParticular::esParticular('15PST9'));
    }

    public function test_no_detecta_prefijo_en_otra_posicion(): void
    {
        $this->assertFalse(EscuelaParticular::esParticular('XX15PPR123'));
        $this->assertFalse(EscuelaParticular::esParticular('15DPR0123A'));
        $this->assertFalse(EscuelaParticular::esParticular(''));
    }

    public function test_folio_coincide_tal_cual_el_documento(): void
    {
        $this->assertTrue(EscuelaParticular::folioCoincide('BF15250012345', 'BF15250012345'));
        $this->assertTrue(EscuelaParticular::folioCoincide(' bf15250012345 ', 'BF15250012345'));
        $this->assertFalse(EscuelaParticular::folioCoincide('12345', 'BF15250012345'));
        $this->assertFalse(EscuelaParticular::folioCoincide('BF15260012345', 'BF15250012345'));
    }
}
