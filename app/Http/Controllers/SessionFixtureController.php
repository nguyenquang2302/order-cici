<?php

namespace App\Http\Controllers;

use App\Models\MemberSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SessionFixtureController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $db = (new MemberSession)->getConnection();

        if (! app()->environment('local', 'testing') || $db->getDriverName() !== 'mysql' || $db->getDatabaseName() !== 'cici_order') {
            return response()->json(['message' => 'Chỉ chạy trên MySQL cici_order với APP_ENV=local hoặc testing.'], 422);
        }

        // Fixed synthetic fixtures only. No existing history is selected for updates.
        // Every run inserts new, visibly marked, nonfinancial rows.
        $fixtures = [
            ['2000-01-01 07:00:00.123456', '2000-01-01 09:00:00.123456', '2000-01-01 08:59:59.123456', '2000-01-01 08:00:00.000000', '2000-01-01 10:00:00.000000', '2000-01-01 09:59:59.000000', 7200],
            ['2000-01-01 20:00:00.000000', '2000-01-01 23:00:00.000000', '2000-01-01 22:59:59.000000', '2000-01-01 19:00:00.000000', '2000-01-01 22:00:00.000000', '2000-01-01 21:59:59.000000', 10800],
            ['2000-01-01 23:00:00.000000', '2000-01-02 02:00:00.000000', '2000-01-02 01:59:59.000000', '2000-01-01 19:00:00.000000', '2000-01-01 22:00:00.000000', '2000-01-01 21:59:59.000000', 10800],
            ['2000-01-01 06:00:00.000000', '2000-01-01 07:00:00.000000', null, '2000-01-01 08:00:00.000000', '2000-01-01 09:00:00.000000', null, 3600],
        ];

        try {
            $table = $db->selectOne("SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'member_sessions'");
            $triggers = $db->selectOne("SELECT COUNT(*) AS total FROM information_schema.TRIGGERS WHERE EVENT_OBJECT_SCHEMA = DATABASE() AND EVENT_OBJECT_TABLE = 'member_sessions'");
            if (strtolower((string) ($table->engine ?? '')) !== 'innodb' || (int) ($triggers->total ?? 1) !== 0) {
                return response()->json(['message' => 'Cần bảng InnoDB không có trigger.'], 422);
            }

            $result = $db->transaction(function () use ($fixtures) {
                // Reuse only foreign-key references, not session IDs or history.
                $refs = MemberSession::query()->select('MachineId', 'MemberId')->whereNull('ActiveSlot')->first();
                if ($refs === null) {
                    throw new RuntimeException('Thiếu khóa ngoại mẫu.');
                }

                $ids = [];
                $rows = [];
                $run = (string) Str::uuid();

                foreach ($fixtures as [$start, $end, $last, $newStart, $newEnd, $newLast, $seconds]) {
                    $id = (string) Str::uuid();
                    $session = new MemberSession;
                    $session->forceFill([
                        'Id' => $id,
                        'MachineId' => $refs->MachineId,
                        'MemberId' => $refs->MemberId,
                        'ClientInstanceId' => $run,
                        'HourlyRateVnd' => 0,
                        'StartedAtVn' => $start,
                        'EndedAtVn' => $end,
                        'LastTimedPlayEndVn' => $last,
                        'BilledMinutes' => 0,
                        'ReportedPlayedSeconds' => $seconds,
                        'WalletPlayedSeconds' => 0,
                        'TotalBilledVnd' => 0,
                        'EndReason' => 'qa_fixture',
                        'HistorySegmentsEnabled' => 0,
                    ]);
                    if (! $session->save()) {
                        throw new RuntimeException('Không tạo được phiên QA.');
                    }

                    $read = fn () => MemberSession::query()->whereKey($id)
                        ->where('EndReason', 'qa_fixture')
                        ->select(['Id', 'StartedAtVn', 'EndedAtVn', 'LastTimedPlayEndVn', 'BilledMinutes', 'ReportedPlayedSeconds', 'TotalBilledVnd'])
                        ->selectRaw('TIMESTAMPDIFF(MICROSECOND, StartedAtVn, EndedAtVn) AS duration_us')
                        ->selectRaw('TIMESTAMPDIFF(MICROSECOND, StartedAtVn, LastTimedPlayEndVn) AS last_offset_us')
                        ->first();

                    $before = $read();
                    $session->StartedAtVn = $newStart;
                    $session->EndedAtVn = $newEnd;
                    $session->LastTimedPlayEndVn = $newLast;
                    $changed = $session->isDirty() && $session->save();
                    $after = $read();
                    if (! $changed || $before === null || $after === null) {
                        throw new RuntimeException('Không xác minh được dòng QA.');
                    }
                    foreach (['duration_us', 'last_offset_us', 'BilledMinutes', 'ReportedPlayedSeconds', 'TotalBilledVnd'] as $field) {
                        if ($before->{$field} !== $after->{$field}) {
                            throw new RuntimeException('Kiểm thử toàn vẹn không đạt.');
                        }
                    }
                    if ((string) $after->StartedAtVn !== $newStart || (string) $after->EndedAtVn !== $newEnd || $after->LastTimedPlayEndVn !== $newLast) {
                        throw new RuntimeException('Mốc giờ QA không đúng kỳ vọng.');
                    }

                    $ids[] = $id;
                    $rows[] = ['before' => $before, 'after' => $after];
                }

                return ['ids' => $ids, 'rows' => $rows, 'run_id' => $run];
            });

            return response()->json([
                ...$result,
                'committed' => true,
                'message' => 'Đã COMMIT 4 phiên QA có đánh dấu qa_fixture. Không thay đổi phiên lịch sử có sẵn.',
            ]);
        } catch (Throwable) {
            return response()->json(['message' => 'Không thể chạy phiên QA. Kiểm tra quyền INSERT/UPDATE, khóa ngoại và cấu trúc bảng. Không COMMIT khi kiểm tra thất bại.'], 422);
        }
    }
}
