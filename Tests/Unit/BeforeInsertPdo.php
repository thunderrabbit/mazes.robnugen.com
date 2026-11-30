<?php

declare(strict_types=1);

namespace Tests\Unit;

/**
 * An in-memory SQLite that runs the test's closure once, just before the
 * first INSERT is prepared.
 *
 * It lets a test do what another request would do between a class's check
 * and its write, or throw the error a database might raise there.
 */
final class BeforeInsertPdo extends \PDO
{
    private bool $has_run = false;

    /**
     * @param \Closure(\PDO): void $before
     */
    public function __construct(private readonly \Closure $before)
    {
        parent::__construct('sqlite::memory:');
    }

    /**
     * @param array<mixed> $options
     */
    #[\Override]
    public function prepare(string $query, array $options = []): \PDOStatement|false
    {
        if (!$this->has_run && str_starts_with(ltrim($query), 'INSERT')) {
            $this->has_run = true;
            ($this->before)($this);
        }
        return parent::prepare($query, $options);
    }
}
