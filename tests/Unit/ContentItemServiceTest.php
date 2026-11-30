<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ContentItemService;
use InvalidArgumentException;
use Tests\TestCase;

class ContentItemServiceTest extends TestCase
{
    private ContentItemService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new ContentItemService;
    }

    /**
     * Ціна акційного тарифу зі знижкою: 299 грн − 15% = 254.15 грн.
     */
    public function test_calculate_promotion_price_applies_discount(): void
    {
        $this->assertSame(254.15, $this->service->calculatePromotionPrice(299.0, 15.0));
        $this->assertSame(0.0, $this->service->calculatePromotionPrice(100.0, 100.0));
        $this->assertSame(100.0, $this->service->calculatePromotionPrice(100.0, 0.0));
    }

    /**
     * Некоректний відсоток знижки → виняток.
     */
    public function test_calculate_promotion_price_rejects_invalid_discount(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculatePromotionPrice(100.0, 150.0);
    }
}
