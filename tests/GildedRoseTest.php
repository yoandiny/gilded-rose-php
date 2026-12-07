<?php

declare(strict_types=1);

namespace Tests;

use GildedRose\GildedRose;
use GildedRose\Item;
use PHPUnit\Framework\TestCase;

/**
 * Tests de caractérisation.
 *
 * Ces tests figent le comportement réel du code livré, y compris ses écarts
 * par rapport à la spécification (par exemple : les objets "Conjured" se
 * dégradent comme des objets normaux). Ils servent de filet de sécurité
 * pendant le refactoring : toute modification de comportement doit les faire
 * échouer.
 */
class GildedRoseTest extends TestCase
{
    private const AGED_BRIE = 'Aged Brie';
    private const BACKSTAGE = 'Backstage passes to a TAFKAL80ETC concert';
    private const SULFURAS = 'Sulfuras, Hand of Ragnaros';
    private const CONJURED = 'Conjured Mana Cake';
    private const NORMAL = '+5 Dexterity Vest';

    /**
     * @dataProvider oneDayCases
     */
    public function testUpdateQualityAfterOneDay(
        string $description,
        string $name,
        int $sellIn,
        int $quality,
        int $expectedSellIn,
        int $expectedQuality
    ): void {
        $item = new Item($name, $sellIn, $quality);

        (new GildedRose([$item]))->updateQuality();

        self::assertSame($expectedSellIn, $item->sellIn, "sellIn — {$description}");
        self::assertSame($expectedQuality, $item->quality, "quality — {$description}");
    }

    /**
     * @return iterable<string, array{string, string, int, int, int, int}>
     */
    public static function oneDayCases(): iterable
    {
        // Objets normaux
        yield 'normal: dégradation simple' => ['normal: dégradation simple', self::NORMAL, 10, 20, 9, 19];
        yield 'normal: elixir' => ['normal: elixir', 'Elixir of the Mongoose', 5, 7, 4, 6];
        yield 'normal: qualité à 0 reste à 0' => ['normal: qualité à 0', 'Normal item', 5, 0, 4, 0];
        yield 'normal: qualité à 1 tombe à 0' => ['normal: qualité 1', 'Normal item', 0, 1, -1, 0];
        yield 'normal: péremption, dégradation double' => ['normal: péremption', 'Normal item', 0, 20, -1, 18];
        yield 'normal: déjà périmé, dégradation double' => ['normal: périmé', 'Normal item', -1, 20, -2, 18];
        yield 'normal: qualité négative inchangée' => ['normal: qualité négative', 'Normal item', 5, -3, 4, -3];
        yield 'normal: qualité 50 devient 49' => ['normal: qualité 50', 'Normal item', 10, 50, 9, 49];
        yield 'normal: qualité 60 devient 59 (pas de plafond en baisse)' => ['normal: 60', 'Normal item', 5, 60, 4, 59];
        yield 'normal: qualité 60 périmé devient 58' => ['normal: 60 périmé', 'Normal item', 0, 60, -1, 58];

        // Aged Brie
        yield 'brie: +1 avant péremption' => ['brie: +1', self::AGED_BRIE, 2, 0, 1, 1];
        yield 'brie: +2 le jour de la péremption' => ['brie: +2 jour', self::AGED_BRIE, 0, 0, -1, 2];
        yield 'brie: +2 après péremption' => ['brie: +2 après', self::AGED_BRIE, -1, 0, -2, 2];
        yield 'brie: 49 -> 50 avant péremption' => ['brie: 49', self::AGED_BRIE, 5, 49, 4, 50];
        yield 'brie: 49 -> 50 le jour de la péremption (plafond)' => ['brie: 49 jour', self::AGED_BRIE, 0, 49, -1, 50];
        yield 'brie: 50 reste 50' => ['brie: 50', self::AGED_BRIE, 5, 50, 4, 50];
        yield 'brie: 50 périmé reste 50' => ['brie: 50 périmé', self::AGED_BRIE, 0, 50, -1, 50];
        yield 'brie: 60 reste 60 (plafond non appliqué à la baisse)' => ['brie: 60', self::AGED_BRIE, 5, 60, 4, 60];
        yield 'brie: 60 périmé reste 60' => ['brie: 60 périmé', self::AGED_BRIE, 0, 60, -1, 60];
        yield 'brie: qualité négative augmente' => ['brie: négative', self::AGED_BRIE, 5, -3, 4, -2];
        yield 'brie: qualité négative augmente deux fois si périmé' => ['brie: négative périmée', self::AGED_BRIE, 0, -3, -1, -1];

        // Sulfuras
        yield 'sulfuras: sellIn et qualité intacts' => ['sulfuras: intact', self::SULFURAS, 0, 80, 0, 80];
        yield 'sulfuras: sellIn négatif intact' => ['sulfuras: négatif', self::SULFURAS, -1, 80, -1, 80];
        yield 'sulfuras: qualité non standard intacte' => ['sulfuras: 10', self::SULFURAS, 5, 10, 5, 10];
        yield 'sulfuras: qualité 0 intacte' => ['sulfuras: 0', self::SULFURAS, 0, 0, 0, 0];
        yield 'sulfuras: qualité 60 intacte' => ['sulfuras: 60', self::SULFURAS, 5, 60, 5, 60];

        // Backstage passes
        yield 'backstage: +1 à 15 jours' => ['backstage: 15', self::BACKSTAGE, 15, 20, 14, 21];
        yield 'backstage: +1 à 11 jours (seuil strict < 11)' => ['backstage: 11', self::BACKSTAGE, 11, 20, 10, 21];
        yield 'backstage: +2 à 10 jours' => ['backstage: 10', self::BACKSTAGE, 10, 20, 9, 22];
        yield 'backstage: +2 à 9 jours' => ['backstage: 9', self::BACKSTAGE, 9, 20, 8, 22];
        yield 'backstage: +2 à 6 jours (seuil strict < 6)' => ['backstage: 6', self::BACKSTAGE, 6, 20, 5, 22];
        yield 'backstage: +3 à 5 jours' => ['backstage: 5', self::BACKSTAGE, 5, 20, 4, 23];
        yield 'backstage: plafond 50 avant péremption' => ['backstage: plafond', self::BACKSTAGE, 11, 49, 10, 50];
        yield 'backstage: plafond 50 avec bonus (+3 bridé)' => ['backstage: +3 bridé', self::BACKSTAGE, 5, 48, 4, 50];
        yield 'backstage: plafond 50 à 1 jour' => ['backstage: 1 jour', self::BACKSTAGE, 1, 49, 0, 50];
        yield 'backstage: qualité 50 reste 50' => ['backstage: 50', self::BACKSTAGE, 10, 50, 9, 50];
        yield 'backstage: qualité 0 monte à 3 à 5 jours' => ['backstage: 0', self::BACKSTAGE, 5, 0, 4, 3];
        yield 'backstage: qualité négative monte jusqu\'à 0' => ['backstage: négative', self::BACKSTAGE, 5, -3, 4, 0];
        yield 'backstage: qualité 60 au-dessus du plafond, non augmentée' => ['backstage: 60', self::BACKSTAGE, 5, 60, 4, 60];
        yield 'backstage: jour du concert, qualité remise à 0' => ['backstage: concert', self::BACKSTAGE, 0, 20, -1, 0];
        yield 'backstage: déjà périmé, qualité remise à 0' => ['backstage: périmé', self::BACKSTAGE, -1, 20, -2, 0];
        yield 'backstage: périmé avec qualité 60 -> 0' => ['backstage: 60 périmé', self::BACKSTAGE, 0, 60, -1, 0];

        // Conjured (bug documenté : traité comme un objet normal)
        yield 'conjured: -1/jour, PAS -2 (comportement actuel)' => ['conjured: -1/jour', self::CONJURED, 3, 6, 2, 5];
        yield 'conjured: -2/jour après péremption' => ['conjured: péremption', self::CONJURED, 0, 6, -1, 4];
        yield 'conjured: qualité 1 -> 0 le jour de la péremption' => ['conjured: 1', self::CONJURED, 0, 1, -1, 0];
        yield 'conjured: déjà périmé et à 0 reste à 0' => ['conjured: périmé 0', self::CONJURED, -1, 0, -2, 0];
        yield 'conjured: qualité 60 -> 59 (normal)' => ['conjured: 60', self::CONJURED, 5, 60, 4, 59];

        // Correspondance des noms (exacte, sensible à la casse)
        yield 'nom avec espace final traité comme normal' => ['nom espace', 'Aged Brie ', 5, 10, 4, 9];
        yield 'nom en minuscules traité comme normal' => ['nom minuscules', 'aged brie', 5, 10, 4, 9];
        yield 'Sulfuras tronqué traité comme normal' => ['sulfuras tronqué', 'Sulfuras', 5, 10, 4, 9];
        yield 'Backstage avec ! traité comme normal' => ['backstage !', self::BACKSTAGE . '!', 5, 10, 4, 9];
        yield 'nom vide traité comme normal' => ['nom vide', '', 5, 10, 4, 9];
    }

    public function testNormalItemOverSeveralDays(): void
    {
        $item = new Item('Normal item', 1, 5);
        $app = new GildedRose([$item]);

        $app->updateQuality();
        $this->assertState($item, 0, 4);
        $app->updateQuality();
        $this->assertState($item, -1, 2);
        $app->updateQuality();
        $this->assertState($item, -2, 0);
        $app->updateQuality();
        $this->assertState($item, -3, 0);
    }

    public function testAgedBrieOverSeveralDays(): void
    {
        $item = new Item(self::AGED_BRIE, 1, 48);
        $app = new GildedRose([$item]);

        $app->updateQuality();
        $this->assertState($item, 0, 49);
        $app->updateQuality();
        $this->assertState($item, -1, 50);
        $app->updateQuality();
        $this->assertState($item, -2, 50);
    }

    public function testBackstagePassOverSeveralDays(): void
    {
        $item = new Item(self::BACKSTAGE, 12, 20);
        $app = new GildedRose([$item]);

        $expectedStates = [
            [11, 21], // sellIn 12 -> 11 : +1
            [10, 22], // sellIn 11 -> 10 : +1 (seuil < 11 pas encore atteint)
            [9, 24],  // sellIn 10 -> 9  : +2
            [8, 26],
            [7, 28],
            [6, 30],  // sellIn 7 -> 6  : +2 (seuil < 6 pas encore atteint)
            [5, 32],
            [4, 35],  // sellIn 6 -> 5  : +3
            [3, 38],
            [2, 41],
            [1, 44],
            [0, 47],
            [-1, 0],  // jour du concert : montée puis remise à 0
        ];

        foreach ($expectedStates as [$sellIn, $quality]) {
            $app->updateQuality();
            $this->assertState($item, $sellIn, $quality);
        }
    }

    public function testSulfurasNeverChanges(): void
    {
        $item = new Item(self::SULFURAS, 0, 80);
        $app = new GildedRose([$item]);

        for ($day = 0; $day < 10; $day++) {
            $app->updateQuality();
            $this->assertState($item, 0, 80);
        }
    }

    public function testConjuredCurrentlyBehavesLikeNormalItem(): void
    {
        $item = new Item(self::CONJURED, 3, 6);
        $app = new GildedRose([$item]);

        $app->updateQuality();
        $this->assertState($item, 2, 5);
        $app->updateQuality();
        $this->assertState($item, 1, 4);
        $app->updateQuality();
        $this->assertState($item, 0, 3);
        $app->updateQuality();
        $this->assertState($item, -1, 1);
        $app->updateQuality();
        $this->assertState($item, -2, 0);
        $app->updateQuality();
        $this->assertState($item, -3, 0);
    }

    public function testReproducesThirtyDayApprovalOutput(): void
    {
        $items = [
            new Item('+5 Dexterity Vest', 10, 20),
            new Item('Aged Brie', 2, 0),
            new Item('Elixir of the Mongoose', 5, 7),
            new Item('Sulfuras, Hand of Ragnaros', 0, 80),
            new Item('Sulfuras, Hand of Ragnaros', -1, 80),
            new Item('Backstage passes to a TAFKAL80ETC concert', 15, 20),
            new Item('Backstage passes to a TAFKAL80ETC concert', 10, 49),
            new Item('Backstage passes to a TAFKAL80ETC concert', 5, 49),
            new Item('Conjured Mana Cake', 3, 6),
        ];

        $app = new GildedRose($items);
        $actual = 'OMGHAI!' . PHP_EOL;

        // Le fixture d'approbation PHP imprime les jours 0 à 29.
        for ($day = 0; $day < 30; $day++) {
            $actual .= "-------- day {$day} --------" . PHP_EOL;
            $actual .= 'name, sellIn, quality' . PHP_EOL;
            foreach ($items as $item) {
                $actual .= $item . PHP_EOL;
            }
            $actual .= PHP_EOL;
            $app->updateQuality();
        }

        $expected = file_get_contents(__DIR__ . '/fixtures/thirty-days-expected.txt');

        self::assertIsString($expected);
        self::assertSame($expected, $actual);
    }

    public function testItemToStringFormatIsFrozen(): void
    {
        self::assertSame('Aged Brie, 2, 0', (string) new Item(self::AGED_BRIE, 2, 0));
    }

    private function assertState(Item $item, int $expectedSellIn, int $expectedQuality): void
    {
        self::assertSame($expectedSellIn, $item->sellIn, "sellIn de '{$item->name}'");
        self::assertSame($expectedQuality, $item->quality, "quality de '{$item->name}'");
    }
}
