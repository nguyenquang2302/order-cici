<?php

use App\Models\MemberSession;

test('member session maps the existing database schema', function () {
    $model = new MemberSession;

    expect($model->getTable())->toBe('member_sessions')
        ->and($model->getKeyName())->toBe('Id')
        ->and($model->getKeyType())->toBe('string')
        ->and($model->getIncrementing())->toBeFalse()
        ->and($model->usesTimestamps())->toBeFalse();
});

test('fixture model tracks raw microsecond timestamps and null values', function () {
    $model = new MemberSession;
    $model->setRawAttributes([
        'Id' => 'test-session',
        'EndReason' => 'qa_fixture',
        'StartedAtVn' => '2000-01-01 08:00:00.123456',
        'LastTimedPlayEndVn' => null,
    ], true);

    expect($model->isDirty())->toBeFalse()
        ->and($model->StartedAtVn)->toBe('2000-01-01 08:00:00.123456')
        ->and($model->LastTimedPlayEndVn)->toBeNull();
    $model->StartedAtVn = '2000-01-01 08:00:00.123457';

    expect($model->isDirty('StartedAtVn'))->toBeTrue()
        ->and($model->getRawOriginal('StartedAtVn'))->toBe('2000-01-01 08:00:00.123456');
});
