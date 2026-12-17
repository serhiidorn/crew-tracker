<?php

declare(strict_types=1);

namespace App\Payroll\Infrastructure;

use App\Payroll\Application\SpreadsheetWriter;
use App\Shared\Domain\Month;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

final readonly class XlsxWriter implements SpreadsheetWriter
{
    private const array HEADER = [
        'Працівник', 'Бригада', 'Години', 'Ставка, грн/год', 'Залишок на початок', 'Нараховано', 'Аванси', 'Виплати', 'Залишок на кінець',
    ];

    public function write(Month $month, array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'payroll');
        if (false === $path) {
            throw new \RuntimeException('Cannot create a temporary file');
        }

        $bold = new Style()->withFontBold(true);
        $writer = new Writer();
        $writer->openToFile($path);
        $sheet = $writer->getCurrentSheet();
        $sheet->setName((string) $month);
        $sheet->setColumnWidth(26, 1, 2);
        $sheet->setColumnWidthForRange(19, 3, 9);
        $writer->addRow(Row::fromValuesWithStyle(self::HEADER, $bold));

        $totals = array_fill(0, 5, 0);
        foreach ($rows as $row) {
            $statement = $row->statement;
            $sums = [$statement->opening, $statement->accrued, $statement->advances, $statement->payouts, $statement->closing];
            foreach ($sums as $i => $sum) {
                $totals[$i] += $sum;
            }
            $writer->addRow(Row::fromValues([
                self::text($row->name),
                self::text($row->crewName ?? ''),
                round($statement->minutes / 60, 2),
                null === $statement->hourly ? '' : $statement->hourly / 100,
                ...array_map(static fn (int $kopecks): float => $kopecks / 100, $sums),
            ]));
        }
        $writer->addRow(Row::fromValuesWithStyle(['Разом', '', '', '', ...array_map(static fn (int $kopecks): float => $kopecks / 100, $totals)], $bold));
        $writer->close();

        return $path;
    }

    /** A name starting with = would become a formula in Excel. */
    private static function text(string $value): string
    {
        return 1 === preg_match('/^[=+\-@]/', $value) ? "'".$value : $value;
    }
}
