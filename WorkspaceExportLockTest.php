<?php

declare(strict_types=1);

use Illuminate\Cache\ArrayStore;
use Illuminate\Contracts\Cache\LockTimeoutException;
use LaravelExamples\AtomicLocks\WorkspaceExportLock;
use PHPUnit\Framework\TestCase;

final class WorkspaceExportLockTest extends TestCase
{
    public function test_it_rejects_overlap_for_only_the_same_workspace(): void
    {
        $exports = new WorkspaceExportLock(new ArrayStore());

        $result = $exports->run(7, function () use ($exports): string {
            self::assertSame('separate', $exports->run(8, static fn () => 'separate'));

            try {
                $exports->run(7, static function (): never {
                    self::fail('The overlapping export must not run.');
                });
                self::fail('An active lock should reject a second caller.');
            } catch (LockTimeoutException $exception) {
                self::assertStringContainsString('running export', $exception->getMessage());
            }

            return 'done';
        });

        self::assertSame('done', $result);
    }

    public function test_it_releases_the_lock_when_the_callback_fails(): void
    {
        $exports = new WorkspaceExportLock(new ArrayStore());

        try {
            $exports->run(7, static fn () => throw new LogicException('Example failure.'));
            self::fail('The callback exception should propagate.');
        } catch (LogicException $exception) {
            self::assertSame('Example failure.', $exception->getMessage());
        }

        self::assertFalse($exports->run(7, static fn () => false));
    }
}
