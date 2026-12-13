<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Maps the existing CiCi Billing session table; no migration required.
 *
 * @property string $Id
 * @property string $StartedAtVn
 * @property string|null $EndedAtVn
 * @property string|null $LastTimedPlayEndVn
 * @property string|null $EndReason
 * @property int|null $ActiveSlot
 * @property int $ReportedPlayedSeconds
 */
class MemberSession extends Model
{
    protected $table = 'member_sessions';

    protected $primaryKey = 'Id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = ['*'];

    // Keep DATETIME(6) values as raw strings to preserve microseconds.
    // This admin tool may persist synthetic QA records only.
    protected static function booted(): void
    {
        static::saving(function (self $session): void {
            if (! $session->isDirty() && $session->exists) {
                return;
            }

            if ($session->EndReason !== 'qa_fixture'
                || ($session->exists && $session->getRawOriginal('EndReason') !== 'qa_fixture')
                || ! app()->environment('local', 'testing')
                || $session->getConnection()->getDriverName() !== 'mysql'
                || $session->getConnection()->getDatabaseName() !== 'cici_order') {
                throw new LogicException('Chỉ được lưu phiên QA trong database kiểm thử.');
            }
        });
    }
}
