<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionCaching\Domain\Dto;

class ConferenceDemand
{
  protected string $searchWord = '';

  protected bool $descending = false;

  public function getSearchWord(): string
  {
    return $this->searchWord;
  }

  public function setSearchWord(string $searchWord): void
  {
    $this->searchWord = trim($searchWord);
  }

  public function isDescending(): bool
  {
    return $this->descending;
  }

  public function setDescending(bool $descending): void
  {
    $this->descending = $descending;
  }

  /**
   * @return array<string, bool|string>
   */
  public function toArray(): array
  {
    return get_object_vars($this);
  }
}
