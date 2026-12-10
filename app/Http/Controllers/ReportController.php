<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Models\Property;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** Laporan hanya untuk owner. */
class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): Response
    {
        [$properties, $from, $to, $propertyId] = $this->filters($request);

        return Inertia::render('reports/index', [
            'filters' => ['property' => $propertyId, 'from' => $from->toDateString(), 'to' => $to->toDateString()],
            'options' => Property::query()->orderBy('name')->get(['id', 'name']),
            'today' => CarbonImmutable::today()->toDateString(),
            'report' => $reports->report($properties, $from, $to),
        ]);
    }

    public function excel(Request $request, ReportService $reports): HttpResponse
    {
        [$properties, $from, $to] = $this->filters($request);

        return Excel::download(
            new ReportExport($reports->report($properties, $from, $to)),
            "laporan-{$from->toDateString()}-{$to->toDateString()}.xlsx",
        );
    }

    public function pdf(Request $request, ReportService $reports): HttpResponse
    {
        [$properties, $from, $to] = $this->filters($request);

        return Pdf::loadView('reports.summary', ['report' => $reports->report($properties, $from, $to)])
            ->setPaper('a4', 'landscape')
            ->download("laporan-{$from->toDateString()}-{$to->toDateString()}.pdf");
    }

    /**
     * Default: awal bulan sampai hari ini. Tanggal mendatang tidak dilaporkan.
     *
     * @return array{0: Collection<int, Property>, 1: CarbonImmutable, 2: CarbonImmutable, 3: int|null}
     */
    private function filters(Request $request): array
    {
        abort_unless((bool) $request->user()?->isOwner(), 403);

        $data = $request->validate([
            'property' => ['nullable', 'integer', 'exists:properties,id'],
            'from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'to' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:from'],
        ], [], ['from' => 'dari tanggal', 'to' => 'sampai tanggal']);

        $to = isset($data['to']) ? CarbonImmutable::parse($data['to']) : CarbonImmutable::today();
        $from = isset($data['from']) ? CarbonImmutable::parse($data['from']) : $to->startOfMonth();

        // Batasi satu tahun per laporan.
        if ($from->lt($to->subYear()->addDay())) {
            $from = $to->subYear()->addDay();
        }

        $propertyId = isset($data['property']) ? (int) $data['property'] : null;

        $properties = Property::query()
            ->when($propertyId, fn ($q) => $q->whereKey($propertyId))
            ->orderBy('name')
            ->get();

        return [$properties, $from, $to, $propertyId];
    }
}
