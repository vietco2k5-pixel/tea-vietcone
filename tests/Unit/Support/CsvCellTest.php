<?php

namespace Tests\Unit\Support;

use App\Support\CsvCell;
use PHPUnit\Framework\TestCase;

class CsvCellTest extends TestCase
{
    public function test_csv_neutralises_formula_cells(): void
    {
        $this->assertSame("'=HYPERLINK(\"x\")", CsvCell::safe('=HYPERLINK("x")'));
        $this->assertSame("'+1", CsvCell::safe('+1'));
        $this->assertSame("'@a", CsvCell::safe('@a'));
        $this->assertSame("'-x", CsvCell::safe('-x'));
        $this->assertSame('Chè móc câu', CsvCell::safe('Chè móc câu'));
        $this->assertSame(-5000, CsvCell::safe(-5000));
        $this->assertSame(100000, CsvCell::safe(100000));
    }
}
