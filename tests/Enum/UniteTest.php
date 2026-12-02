<?php

declare(strict_types=1);

namespace App\Tests\Enum;

use App\Enum\Unite;
use App\Enum\UniteBase;
use App\Exception\UniteIncompatibleException;
use PHPUnit\Framework\TestCase;

final class UniteTest extends TestCase
{
    public function testConversionsVersLUniteDeBase(): void
    {
        self::assertSame(2500.0, Unite::KG->versBase(2.5));
        self::assertSame(750.0, Unite::L->versBase(0.75));
        self::assertSame(30.0, Unite::CL->versBase(3.0));
        self::assertSame(12.0, Unite::PIECE->versBase(12.0));
        self::assertSame(UniteBase::ML, Unite::CL->base());
    }

    public function testUniteIncompatibleRefusee(): void
    {
        $this->expectException(UniteIncompatibleException::class);
        Unite::ML->versBaseAttendue(100.0, UniteBase::G, 'Farine');
    }

    public function testUnitesCompatiblesParFamille(): void
    {
        self::assertSame([Unite::G, Unite::KG], Unite::pourBase(UniteBase::G));
        self::assertSame([Unite::PIECE], Unite::pourBase(UniteBase::PIECE));
    }
}
