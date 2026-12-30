<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures;

/**
 * Has one property for each way in which Fluid reads a property.
 */
final class PropertyAccess
{
  public string $all = 'property';
  public string $issues = 'property';
  public string $has = 'property';
  public string $public = 'property';
  protected string $protected = 'property';

  public function getAll(): string
  {
    return 'getter';
  }

  public function isAll(): string
  {
    return 'is';
  }

  public function hasAll(): string
  {
    return 'has';
  }

  public function isIssues(): string
  {
    return 'is';
  }

  public function hasIssues(): string
  {
    return 'has';
  }

  public function hasHas(): string
  {
    return 'has';
  }

  public function readProtected(): string
  {
    return $this->protected;
  }
}
