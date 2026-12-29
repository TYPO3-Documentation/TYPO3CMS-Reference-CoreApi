<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\Dto;

/**
 * Has one property for each way in which a DTO can receive a value.
 */
final class MappingTarget
{
  /**
   * Neither a constructor parameter nor a setter method
   */
  public string $note = '';

  private int $weight = 0;

  public function __construct(
    public readonly float $height,
    public readonly string $name = 'Default',
  ) {}

  public function setWeight(int $weight): void
  {
    $this->weight = $weight;
  }

  public function getWeight(): int
  {
    return $this->weight;
  }
}
