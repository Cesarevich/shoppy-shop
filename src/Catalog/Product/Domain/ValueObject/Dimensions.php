<?php

declare(strict_types=1);

namespace App\Catalog\Product\Domain\ValueObject;

use InvalidArgumentException;

final class Dimensions
{
    public function __construct(
        protected int $weight,
        protected int $length,
        protected int $width,
        protected int $height,
    ) {
        foreach (['weight' => $weight, 'length' => $length, 'width' => $width, 'height' => $height] as $name => $value) {
            if ($value < 0) {
                throw new InvalidArgumentException(sprintf('Dimension <%s> cannot be negative.', $name));
            }
        }
    }

    public static function fromPrimitives(?int $weight, ?int $length, ?int $width, ?int $height): ?self
    {
        if ($weight === null && $length === null && $width === null && $height === null) {
            return null;
        }

        if ($weight === null || $length === null || $width === null || $height === null) {
            throw new InvalidArgumentException('Dimensions require weight, length, width and height together.');
        }

        return new self($weight, $length, $width, $height);
    }

    public function weight(): int
    {
        return $this->weight;
    }

    public function length(): int
    {
        return $this->length;
    }

    public function width(): int
    {
        return $this->width;
    }

    public function height(): int
    {
        return $this->height;
    }
}
