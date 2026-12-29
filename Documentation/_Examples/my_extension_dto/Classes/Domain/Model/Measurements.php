<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionDto\Domain\Model;

use MyVendor\MyExtensionDto\Domain\Model\Dto\MeasurementsDto;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

final class Measurements extends AbstractEntity
{
  protected int $height = 0;
  protected int $weight = 0;

  public static function fromMeasurementsDto(MeasurementsDto $measurementsDto): self
  {
    $model = new self();
    $model->weight = $measurementsDto->getWeight();
    // A cast alone would turn 1.15 meters into 114 centimeters
    $model->height = (int)round($measurementsDto->getHeight() * 100);
    return $model;
  }

  public function getHeight(): int
  {
    return $this->height;
  }

  public function getWeight(): int
  {
    return $this->weight;
  }
}
