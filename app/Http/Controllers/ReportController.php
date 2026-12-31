<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Department;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(ReportRequest $request)
    {
        return view('reports.index', $this->data($request) + ['departments' => Department::orderBy('name')->get()]);
    }

    public function print(ReportRequest $request)
    {
        return view('reports.print', $this->data($request) + ['pdf' => false]);
    }

    public function pdf(ReportRequest $request)
    {
        $data = $this->data($request);

        return Pdf::loadView('reports.print', $data + ['pdf' => true])
            ->setPaper('a4', 'landscape')->download($data['filename'].'.pdf');
    }

    public function excel(ReportRequest $request)
    {
        $data = $this->data($request);
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $lines = [[config('report.instansi')], [$data['title']], [], ReportService::HEADINGS,
            ...$data['rows']->map(fn ($r) => ReportService::cells($r))->all()];

        foreach ($lines as $y => $line) {
            foreach ($line as $x => $value) {
                // Disimpan sebagai teks: NIP tidak berubah jadi angka, dan isi tidak dibaca sebagai rumus.
                $sheet->setCellValueExplicit([$x + 1, $y + 1], (string) $value, DataType::TYPE_STRING);
            }
        }
        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->getStyle('A4:H4')->getFont()->setBold(true);

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), $data['filename'].'.xlsx');
    }

    private function data(ReportRequest $request): array
    {
        $f = $request->validated();
        $rows = $this->reports->rows($f);
        $period = empty($f['month']) ? "Tahun {$f['year']}" : sprintf('Bulan %02d-%d', $f['month'], $f['year']);
        $category = ReportService::CATEGORIES[$f['category'] ?? ''] ?? 'Semua status';

        return [
            'f' => $f,
            'rows' => $rows,
            'title' => 'Laporan '.($f['type'] ?? 'Administrasi Kepegawaian')." - {$period} - {$category}",
            'filename' => 'laporan-'.$f['year'].(empty($f['month']) ? '' : '-'.$f['month']),
            'recap' => $rows->groupBy('type')->map(fn ($c) => [
                'plan' => $c->count(), 'done' => $c->where('done', true)->count(), 'open' => $c->where('done', false)->count(),
            ]),
        ];
    }
}
