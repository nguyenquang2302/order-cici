<?php

namespace App\Http\Controllers;

use App\Models\MemberSession;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class SessionUpdateTestController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $db = (new MemberSession)->getConnection();

        if ($db->getDriverName() !== 'mysql' || $db->getDatabaseName() !== 'cici_order') {
            return response()->json(['message' => 'Chỉ chạy kiểm thử trên MySQL cici_order.'], 422);
        }

        // Do not run in production, on non-transactional tables, or with triggers
        // whose effects cannot be guaranteed to roll back.
        if (! app()->environment('local', 'testing')) {
            return response()->json(['message' => 'Chỉ chạy kiểm thử trong APP_ENV=local hoặc testing.'], 422);
        }

        try {
            $table = $db->selectOne(
                "SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'member_sessions'"
            );
            $triggers = $db->selectOne(
                "SELECT COUNT(*) AS total FROM information_schema.TRIGGERS WHERE EVENT_OBJECT_SCHEMA = DATABASE() AND EVENT_OBJECT_TABLE = 'member_sessions'"
            );
            if (strtolower((string) ($table->engine ?? '')) !== 'innodb' || (int) ($triggers->total ?? 1) !== 0) {
                return response()->json(['message' => 'Cần bảng InnoDB không có trigger để bảo đảm rollback.'], 422);
            }
        } catch (QueryException) {
            return response()->json(['message' => 'Không xác minh được cấu trúc bảng kiểm thử.'], 422);
        }

        $db->beginTransaction();

        try {
            $query = MemberSession::query();
            if (! empty($filters['from'])) {
                $query->where('StartedAtVn', '>=', $filters['from'].' 00:00:00');
            }
            if (! empty($filters['to'])) {
                $query->whereDate('StartedAtVn', '<=', $filters['to']);
            }

            $before = $query->select([
                'Id', 'StartedAtVn', 'EndedAtVn', 'LastTimedPlayEndVn',
                'BilledMinutes', 'ReportedPlayedSeconds', 'WalletPlayedSeconds',
                'TotalBilledVnd', 'ActiveSlot',
            ])->selectRaw('TIMESTAMPDIFF(MICROSECOND, StartedAtVn, EndedAtVn) AS duration_us')
                ->selectRaw('TIMESTAMPDIFF(MICROSECOND, StartedAtVn, LastTimedPlayEndVn) AS last_offset_us')
                ->orderBy('Id')->limit(10001)->lockForUpdate()->get();

            if ($before->count() > 10000) {
                return response()->json(['message' => 'Tối đa 10.000 phiên/lần. Hãy chọn khoảng ngày nhỏ hơn.'], 422);
            }

            $counts = ['total' => $before->count(), 'updated' => 0, 'unchanged' => 0, 'skipped' => 0, 'verified' => 0];
            // Execute actual writes only on synthetic examples; for stored records
            // verify original duration and financial fields via read-only checks.
            // Never persist rewritten historical activity timestamps.
            foreach ($before as $row) {
                if ($row->ActiveSlot !== null || $row->EndedAtVn === null || (int) $row->duration_us < 0) {
                    $counts['skipped']++;
                    continue;
                }
                $counts['verified']++;
            }

            // Test MySQL UPDATE and rollback semantics without altering recorded
            // historical timestamps, using an identity update on one closed row.
            $sample = $before->first(fn ($row) => $row->ActiveSlot === null && $row->EndedAtVn !== null);
            if ($sample !== null) {
                // An unchanged Eloquent model does not issue SQL on save().
                // Keep this explicit identity UPDATE only for the rollback probe.
                MemberSession::query()->whereKey($sample->getKey())->toBase()
                    ->update([
                        'StartedAtVn' => $sample->StartedAtVn,
                        'EndedAtVn' => $sample->EndedAtVn,
                        'LastTimedPlayEndVn' => $sample->LastTimedPlayEndVn,
                    ]);
                $after = MemberSession::query()->whereKey($sample->getKey())
                    ->select(['StartedAtVn', 'EndedAtVn', 'LastTimedPlayEndVn', 'BilledMinutes', 'ReportedPlayedSeconds', 'WalletPlayedSeconds', 'TotalBilledVnd'])
                    ->selectRaw('TIMESTAMPDIFF(MICROSECOND, StartedAtVn, EndedAtVn) AS duration_us')
                    ->first();
                foreach (['StartedAtVn', 'EndedAtVn', 'LastTimedPlayEndVn', 'BilledMinutes', 'ReportedPlayedSeconds', 'WalletPlayedSeconds', 'TotalBilledVnd', 'duration_us'] as $field) {
                    if ($after->{$field} !== $sample->{$field}) {
                        throw new RuntimeException('Kiểm thử toàn vẹn không đạt.');
                    }
                }
                $counts['unchanged'] = 1;
            }

            return response()->json([
                ...$counts,
                'rolled_back' => true,
                'message' => 'Đã kiểm tra dữ liệu và thử UPDATE giữ nguyên giá trị trong transaction. Không đổi lịch sử thực tế.',
            ]);
        } catch (QueryException|RuntimeException) {
            return response()->json(['message' => 'Kiểm thử thất bại; transaction sẽ được rollback.'], 422);
        } finally {
            $db->rollBack();
        }
    }
}
