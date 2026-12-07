<?php

declare(strict_types=1);

namespace GildedRose;

final class GildedRose
{
    private const AGED_BRIE = 'Aged Brie';
    private const BACKSTAGE_PASS = 'Backstage passes to a TAFKAL80ETC concert';
    private const SULFURAS = 'Sulfuras, Hand of Ragnaros';

    private const MIN_QUALITY = 0;
    private const MAX_QUALITY = 50;

    /** À 10 jours ou moins du concert, la qualité augmente de 2 au lieu de 1. */
    private const BACKSTAGE_TWO_POINT_THRESHOLD = 10;
    /** À 5 jours ou moins du concert, la qualité augmente de 3 au lieu de 2. */
    private const BACKSTAGE_THREE_POINT_THRESHOLD = 5;

    /**
     * @param Item[] $items
     */
    public function __construct(
        private array $items
    ) {
    }

    public function updateQuality(): void
    {
        foreach ($this->items as $item) {
            $this->updateItem($item);
        }
    }

    private function updateItem(Item $item): void
    {
        if ($this->isSulfuras($item)) {
            return;
        }

        $this->updateQualityBeforeSellIn($item);
        $item->sellIn = $item->sellIn - 1;
        $this->updateQualityAfterSellIn($item);
    }

    /**
     * Applique la variation de qualité liée au type d'article, en utilisant
     * le sellIn d'avant la décrémentation (état "avant la fin de journée").
     */
    private function updateQualityBeforeSellIn(Item $item): void
    {
        if ($this->isAgedBrie($item)) {
            $this->increaseQuality($item);
        } elseif ($this->isBackstagePass($item)) {
            $this->increaseQuality($item);

            if ($item->sellIn <= self::BACKSTAGE_TWO_POINT_THRESHOLD) {
                $this->increaseQuality($item);
            }

            if ($item->sellIn <= self::BACKSTAGE_THREE_POINT_THRESHOLD) {
                $this->increaseQuality($item);
            }
        } else {
            $this->decreaseQuality($item);
        }
    }

    /**
     * Applique la variation de qualité liée à la péremption, en utilisant le
     * sellIn d'après la décrémentation (état "après la fin de journée").
     */
    private function updateQualityAfterSellIn(Item $item): void
    {
        if ($item->sellIn >= 0) {
            return;
        }

        if ($this->isAgedBrie($item)) {
            $this->increaseQuality($item);
        } elseif ($this->isBackstagePass($item)) {
            $item->quality = 0;
        } else {
            $this->decreaseQuality($item);
        }
    }

    private function isAgedBrie(Item $item): bool
    {
        return $item->name === self::AGED_BRIE;
    }

    private function isBackstagePass(Item $item): bool
    {
        return $item->name === self::BACKSTAGE_PASS;
    }

    private function isSulfuras(Item $item): bool
    {
        return $item->name === self::SULFURAS;
    }

    private function increaseQuality(Item $item): void
    {
        if ($item->quality < self::MAX_QUALITY) {
            $item->quality = $item->quality + 1;
        }
    }

    private function decreaseQuality(Item $item): void
    {
        if ($item->quality > self::MIN_QUALITY) {
            $item->quality = $item->quality - 1;
        }
    }
}
