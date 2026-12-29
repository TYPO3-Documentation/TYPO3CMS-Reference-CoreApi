<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionDto\Service;

use MyVendor\MyExtensionDto\Domain\Model\Dto\MeasurementsDto;

class BmiCalculatorService
{
  public function calculate(MeasurementsDto $measurementsDto): float
  {
    $height = $measurementsDto->getHeight(); // in meters
    $weight = $measurementsDto->getWeight(); // in kilograms

    return $weight / ($height ** 2);
  }
}
