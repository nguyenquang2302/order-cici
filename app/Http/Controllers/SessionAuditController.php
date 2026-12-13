<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionAuditController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        $connection = DB::connection();

        if ($connection->getDriverName() !== 'mysql' || $connection->getDatabaseName() !== 'cici_order') {
            return response()->json(['message' => 'Chức năng đọc dữ liệu yêu cầu MySQL database cici_order.'], 422);
        }

        // Only SELECT queries. Never rewrite real session timestamps or financial fields.
        $outside = "(TIME(StartedAtVn) NOT BETWEEN '08:00:00' AND '22:00:00'
            OR (EndedAtVn IS NOT NULL AND (DATE(EndedAtVn) <> DATE(StartedAtVn)
                OR TIME(EndedAtVn) NOT BETWEEN '08:00:00' AND '22:00:00'))
            OR (LastTimedPlayEndVn IS NOT NULL AND (DATE(LastTimedPlayEndVn) <> DATE(StartedAtVn)
                OR TIME(LastTimedPlayEndVn) NOT BETWEEN '08:00:00' AND '22:00:00')))";

        try {
            $query = $connection->table('member_sessions')->where(function ($query) {
                $query->whereNull('EndReason')->orWhere('EndReason', '<>', 'qa_fixture');
            });

            if (! empty($filters['from'])) {
                $query->where('StartedAtVn', '>=', $filters['from'].' 00:00:00');
            }
            if (! empty($filters['to'])) {
                $query->whereDate('StartedAtVn', '<=', $filters['to']);
            }

            $summary = (clone $query)->selectRaw("
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN {$outside} THEN 1 ELSE 0 END), 0) AS outside_window,
                COALESCE(SUM(CASE WHEN ActiveSlot IS NOT NULL THEN 1 ELSE 0 END), 0) AS active,
                COALESCE(SUM(BilledMinutes), 0) AS billed_minutes,
                COALESCE(SUM(ReportedPlayedSeconds), 0) AS played_seconds,
                COALESCE(SUM(TotalBilledVnd), 0) AS billed_vnd,
                COALESCE(SUM(CASE WHEN EndedAtVn < StartedAtVn THEN 1 ELSE 0 END), 0) AS reversed_time
            ")->first();

            $rows = (clone $query)->whereRaw($outside)
                ->select(['Id', 'MachineId', 'StartedAtVn', 'EndedAtVn', 'LastTimedPlayEndVn', 'BilledMinutes', 'ReportedPlayedSeconds', 'TotalBilledVnd', 'ActiveSlot'])
                ->selectRaw('TIMESTAMPDIFF(MICROSECOND, StartedAtVn, EndedAtVn) AS duration_us')
                ->orderByDesc('StartedAtVn')->orderBy('Id')
                ->paginate(50, ['*'], 'page', (int) ($filters['page'] ?? 1));

            return response()->json(['summary' => $summary, 'rows' => $rows->items(), 'page' => $rows->currentPage(), 'last_page' => $rows->lastPage()]);
        } catch (QueryException) {
            return response()->json(['message' => 'Không đọc được member_sessions. Kiểm tra quyền SELECT và cấu trúc bảng.'], 422);
        }
    }
}
