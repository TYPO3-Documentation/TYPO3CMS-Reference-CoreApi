<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionDto\Domain\Model\Dto;

use TYPO3\CMS\Extbase\Attribute\Validate;

final class MeasurementsDto
{
  // Ensure that the height is in meters, not centimeters
  #[Validate(
    validator: 'NumberRange',
    options: ['minimum' => 0.5, 'maximum' => 2.5],
  )]
  private float $height;

  // An empty field becomes 0, which the validator NotEmpty would accept
  #[Validate(
    validator: 'NumberRange',
    options: ['minimum' => 1, 'maximum' => 500],
  )]
  private int $weight;

  public function __construct(?float $height = 0, ?int $weight = 0)
  {
    $this->height = $height ?? 0;
    $this->weight = $weight ?? 0;
  }

  public function getHeight(): float
  {
    return $this->height;
  }

  public function getWeight(): int
  {
    return $this->weight;
  }

  public function serialize(): string
  {
    return json_encode(
      [
        'height' => $this->height,
        'weight' => $this->weight,
      ],
      JSON_THROW_ON_ERROR,
    );
  }

  public static function deserialize(string $sessionData): self
  {
    $data = json_decode($sessionData);
    if (!is_object($data) || !isset($data->height) || !isset($data->weight)) {
      throw new \RuntimeException('Deserialization failed', 1798531200);
    }
    return new self(
      height: (float)$data->height,
      weight: (int)$data->weight,
    );
  }
}
