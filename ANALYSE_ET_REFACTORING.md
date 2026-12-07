# Gilded Rose — Analyse, tests de caractérisation et refactoring (PHP)

> Ce document explique le fonctionnement du code livré, ce que les tests figent,
> et comment le refactoring a été mené sans changer le comportement.

## 1. Objectif et périmètre

- Lire les règles métier et le code **sans le modifier**.
- Écrire des **tests de caractérisation** qui figent le comportement actuel, y
  compris ses bugs.
- Refactorer **à petits pas**, en gardant les tests verts après chaque étape.
- La classe `Item` et ses propriétés restent **strictement inchangées** (exigence
  du kata). Seul `GildedRose::updateQuality()` a été refactoré.

## 2. Règles métier (spécification)

À la fin de chaque journée :

| Article | `sellIn` | `quality` |
|---|---|---|
| Normal | -1 | -1 ; -2 après péremption ; jamais < 0 ; jamais > 50 |
| Aged Brie | -1 | +1 ; +2 après péremption ; plafond 50 |
| Sulfuras | inchangé | inchangée (80 dans les exemples) |
| Backstage passes | -1 | +1 ; +2 à ≤ 10 jours ; +3 à ≤ 5 jours ; 0 après le concert ; plafond 50 |
| Conjured (nouveau) | -1 | -2 par jour (attendu par la spec) ; -4 après péremption |

## 3. Fonctionnement du code initial

Le code livré est une seule boucle `foreach` avec des `if` imbriqués. Chaque
article est traité en **trois phases**, dans cet ordre précis :

1. **Variation de qualité « avant péremption »**, avec le `sellIn` d'avant la
   décrémentation :
   - article normal (et `Conjured` !) : `quality - 1` si `quality > 0` ;
   - `Aged Brie` : `quality + 1` si `quality < 50` ;
   - `Backstage` : `quality + 1` si `quality < 50`, puis encore `+1` si
     `sellIn < 11`, puis encore `+1` si `sellIn < 6` (chaque incrément est
     plafonné à 50) ;
   - `Sulfuras` : rien.
2. **Décrément de `sellIn`** de 1, sauf pour `Sulfuras`.
3. **Effet de péremption** si le nouveau `sellIn < 0` :
   - normal : `quality - 1` si `quality > 0` ;
   - `Aged Brie` : `quality + 1` si `quality < 50` ;
   - `Backstage` : `quality = 0` ;
   - `Sulfuras` : rien.

Pseudo-code du code d'origine :

```text
pour chaque item :
    si item n'est ni Aged Brie ni Backstage :
        si quality > 0 et item != Sulfuras : quality -= 1
    sinon :
        si quality < 50 :
            quality += 1
            si Backstage :
                si sellIn < 11 et quality < 50 : quality += 1
                si sellIn < 6  et quality < 50 : quality += 1
    si item != Sulfuras : sellIn -= 1
    si sellIn < 0 :
        si item n'est pas Aged Brie :
            si item n'est pas Backstage :
                si quality > 0 et item != Sulfuras : quality -= 1
            sinon : quality = 0
        sinon :
            si quality < 50 : quality += 1
```

## 4. Comportement réel figé par les tests (écarts avec la spec)

Les tests de caractérisation figent le comportement **actuel**, pas le
comportement idéal. Les écarts suivants sont donc volontairement conservés :

1. **`Conjured` n'est pas implémenté.** Il est traité comme un article normal :
   `-1` par jour (`-2` après péremption), et non `-2` / `-4`.
2. **Le plafond 50 ne s'applique qu'aux augmentations.** Un article qui commence
   au-dessus de 50 n'est pas ramené à 50 : `Aged Brie` à 60 reste à 60 ;
   un article normal à 60 descend à 59.
3. **Le plancher 0 ne s'applique qu'aux diminutions.** Une qualité négative au
   départ reste négative (et `Aged Brie` peut même l'augmenter : -3 → -2).
4. **Les bonus `Backstage` sont plafonnés incrément par incrément.** À 5 jours,
   une qualité de 48 devient 50, pas 51 : le bonus de +3 est bridé par le
   plafond.
5. **La remise à 0 de `Backstage` a lieu après l'augmentation et après le
   décrément de `sellIn`.** Le jour où `sellIn` passe de 0 à -1, la qualité
   augmente d'abord puis est remise à 0.
6. **`Sulfuras` ne change jamais**, quel que soit son `sellIn` (même négatif) et
   quelle que soit sa qualité (pas seulement 80).
7. **La correspondance des noms est exacte**, sensible à la casse et aux
   espaces. Tout nom inconnu (y compris `"Aged Brie "` avec un espace final)
   est traité comme un article normal.
8. Le code d'origine utilisait `!=` (comparaison lâche). Comme les noms sont des
   chaînes non numériques, `===` est équivalent ; le refactoring utilise
   désormais l'égalité stricte.

## 5. Tests de caractérisation

Fichiers :

- `tests/GildedRoseTest.php`
  - 52 cas paramétrés « un jour » (frontières 0/1/49/50/60, `sellIn`
    positif/0/négatif, noms exacts et quasi-exacts) ;
  - 5 séquences multi-jours (normal, Brie, Backstage, Sulfuras, Conjured) ;
  - 1 golden master de 30 jours ;
  - 1 test de contrat (`Item::__toString`).
- `tests/ApprovalTest.php`
  - les tests d'approbation existants ont été **approuvés** avec la sortie
    actuelle (`tests/approvals/*.approved.txt`), ce qui fige aussi le format.
- `tests/fixtures/thirty-days-expected.txt`
  - copie de la sortie attendue des 30 premiers jours du TextTest, utilisée
    comme golden master.

Résultats : **61 tests, 0 échec** (`vendor/bin/phpunit --testsuite AllTests`).

## 6. Grille de relecture utilisée

| Critère | Constat initial | Action |
|---|---|---|
| Nommage | `$item`, littéraux de noms | constantes nommées, prédicats `isAgedBrie`, etc. |
| Chaînes magiques | mêmes noms répétés 8 fois | constantes `AGED_BRIE`, `BACKSTAGE_PASS`, `SULFURAS` |
| Nombres magiques | `0`, `50`, `11`, `6` | `MIN_QUALITY`, `MAX_QUALITY`, seuils nommés |
| Duplication | mêmes blocs `quality ± 1` répétés | `increaseQuality` / `decreaseQuality` |
| Longueur / imbrication | méthode de ~50 lignes, 4 niveaux de `if` | découpage en méthodes courtes |
| Responsabilité unique | tout dans `updateQuality` | `updateItem`, avant/après `sellIn`, prédicats |
| Ordre des opérations | implicite et fragile | rendu explicite : avant → décrément → après |
| Encapsulation | propriétés publiques de `Item` | `Item` non modifiée (contrainte respectée) |
| Lisibilité | conditions négatives imbriquées | `if/elseif/else` par type d'article |
| Couverture | 1 test volontairement rouge | 61 tests, approbations et golden master |
| Conventions | `and`, `!=`, code non PSR-12 | `!`, `===`, méthodes typées, style PSR-12 |

## 7. Refactoring par petits pas

Chaque étape a été suivie de `vendor/bin/phpunit` : les 61 tests restent verts.

1. **Constantes et prédicats** : remplacement des littéraux et des nombres
   magiques ; ajout de `isAgedBrie`, `isBackstagePass`, `isSulfuras`, en
   conservant la structure imbriquée d'origine.
2. **Extraction par phase** : `updateQuality()` délègue à `updateItem()`, qui
   exécute `updateQualityBeforeSellIn`, le décrément de `sellIn`, puis
   `updateQualityAfterSellIn`. Cette étape ajoute aussi les helpers
   `increaseQuality` / `decreaseQuality` et les seuils explicites
   `BACKSTAGE_TWO_POINT_THRESHOLD = 10`,
   `BACKSTAGE_THREE_POINT_THRESHOLD = 5`.

Structure finale de `GildedRose` :

```text
updateQuality()
  └─ pour chaque item : updateItem(item)
       ├─ si Sulfuras : retour (aucun changement)
       ├─ updateQualityBeforeSellIn(item)
       ├─ item->sellIn -= 1
       └─ updateQualityAfterSellIn(item)
```

`Item` n'a pas été modifiée.

## 8. Ce qui n'a volontairement pas été changé

- **Le bug `Conjured`** : l'ajouter est un **changement de comportement**, pas un
  refactoring. La démarche correcte est un cycle TDD séparé : écrire d'abord des
  tests rouges décrivant le comportement attendu (`-2` / `-4`), puis modifier le
  code. Les tests actuels documentent explicitement le comportement fautif.
- **Les qualités hors bornes** : non normalisées par le code actuel ; les tests
  figent ce comportement.
- **Le fixture `texttest_fixture.php`** : il contient un avertissement PHPStan
  préexistant (`is_countable($argv) ? ... : ...`, condition toujours vraie).
  Ce n'est pas lié au refactoring de `GildedRose` ; `phpstan analyse src` passe.
- **Les fichiers générés par Composer** (`vendor/`, `composer.lock`) ne font pas
  partie du code métier.

## 9. Commandes

```bash
cd php
composer install
vendor/bin/phpunit --testsuite AllTests   # 61 tests
vendor/bin/phpstan analyse src            # analyse statique du code source
```
