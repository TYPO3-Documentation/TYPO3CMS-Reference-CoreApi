<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Logging\Middleware as LoggingMiddleware;
use Psr\Log\AbstractLogger;

/**
 * Records every SQL query that is sent to the database.
 */
final class SqlRecorder extends AbstractLogger implements Middleware
{
  /** @var list<string> */
  private static array $queries = [];

  public function wrap(Driver $driver): Driver
  {
    return (new LoggingMiddleware($this))->wrap($driver);
  }

  /**
   * @param mixed $level
   * @param array<string, mixed> $context
   */
  public function log(
    $level,
    string|\Stringable $message,
    array $context = [],
  ): void {
    if (is_string($context['sql'] ?? null)) {
      self::$queries[] = $context['sql'];
    }
  }

  /**
   * Returns the queries that read from a table while the callback runs.
   *
   * @return list<string>
   */
  public static function during(callable $callback, string $table): array
  {
    $before = count(self::$queries);
    $callback();

    return array_values(array_filter(
      array_slice(self::$queries, $before),
      static fn(string $sql): bool => (bool)preg_match(
        '/\bFROM\s+["`]?' . $table . '\b/i',
        $sql,
      ),
    ));
  }
}
