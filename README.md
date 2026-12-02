# Laravel Atomic Locks

Use a Laravel cache lock to allow one active export per workspace while other workspaces continue normally. The lock releases on success or exception and expires if the process stops.

## Run the example tests

~~~sh
composer install
composer test
~~~

## Add this to an existing Laravel project

1. Use Laravel 13 on PHP 8.3+ and a shared Redis cache. Enable PhpRedis or install Predis with `composer require predis/predis`. Configure your Redis connection with environment variables and confirm workers and web servers use the same Redis store and cache prefix.
2. Copy `WorkspaceExportLock.php` to `app/Services/WorkspaceExportLock.php` and change its namespace to `App\Services`.
3. Import `App\Services\WorkspaceExportLock` in `app/Providers/AppServiceProvider.php`. In `register()`, bind the service to the store's lock provider.

   ~~~php
   $this->app->bind(WorkspaceExportLock::class, fn ($app) => new WorkspaceExportLock(
       $app->make('cache')->store('redis')->getStore(),
   ));
   ~~~

4. In your existing authenticated export route or controller, authorize the workspace operation first. Inject `WorkspaceExportLock` and wrap the export itself with the following calls. Use `Gate::authorize('export', $workspace)` with your own policy. For queued exports, put the lock around the work inside the job's `handle()` method.

   ~~~php
   try {
       $result = $lock->run($workspace->id, fn () => $exporter->build($workspace));
   } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
       abort(409, 'An export is already running for this workspace.');
   }
   ~~~

5. Set the lock lifetime in `WorkspaceExportLock` above the maximum enforced runtime of the work. Use a durable unique export record or idempotent writes when the operation must tolerate retries or outlive a lock.
6. Copy `WorkspaceExportLockTest.php` into `tests/Unit/WorkspaceExportLockTest.php`, update the import, and run `php artisan test --filter=WorkspaceExportLockTest`. In staging, start overlapping exports for one workspace from two app processes and confirm only one acquires the lock.

[Laravel atomic lock documentation](https://laravel.com/docs/13.x/cache#atomic-locks)
