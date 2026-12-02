<?php

declare(strict_types=1);

namespace LaravelExamples\AtomicLocks;

use Closure;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;

final readonly class WorkspaceExportLock
{
    public function __construct(private LockProvider $locks)
    {
    }

    public function run(int $workspaceId, Closure $export): mixed
    {
        $lock = $this->locks->lock("workspace-export:{$workspaceId}", 60);

        if (! $lock->get()) {
            throw new LockTimeoutException('This workspace already has a running export.');
        }

        try {
            return $export();
        } finally {
            $lock->release();
        }
    }
}
