<?php

namespace Illuminate\Tests\Support;

use Doctrine\Inflector\InflectorFactory;
use Doctrine\Inflector\Rules\English\Inflectible;
use Doctrine\Inflector\Rules\English\Rules;
use Doctrine\Inflector\Rules\Ruleset;
use Illuminate\Support\EnglishInflector;
use Illuminate\Support\Pluralizer;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

final class SupportEnglishInflectorTest extends TestCase
{
    protected function tearDown(): void
    {
        Pluralizer::useLanguage('english');

        parent::tearDown();
    }

    /**
     * This fails when an update of doctrine/inflector changes its English rules, so ours can follow.
     */
    public function testTheRulesAreThoseOfDoctrine(): void
    {
        $this->assertRules('PLURAL', Rules::getPluralRuleset(), Inflectible::getPlural());
        $this->assertRules('SINGULAR', Rules::getSingularRuleset(), Inflectible::getSingular());
    }

    public function testWordsAreInflectedLikeDoctrineDoes(): void
    {
        $doctrine = InflectorFactory::createForLanguage('english')->build();
        $constants = (new ReflectionClass(EnglishInflector::class))->getConstants();

        $words = ['', 'post', 'Category', 'user_status', 'BoxOffice', "line\n", 'ünï', '42', 'leaf', 'thief', 'cafe', 'regatta', 'media'];

        foreach (['PLURAL', 'SINGULAR'] as $type) {
            $words = array_merge($words, array_keys($constants[$type.'_IRREGULAR']), array_values($constants[$type.'_IRREGULAR']));

            preg_match_all('/[a-z]{2,}/i', $constants[$type.'_UNINFLECTED'].implode(' ', array_keys($constants[$type.'_RULES'])), $matches);

            $words = array_merge($words, $matches[0]);
        }

        foreach (array_unique($words) as $word) {
            foreach ([$word, ucfirst($word), strtoupper($word), 'my_'.$word, $word.'s', $word.'es'] as $variant) {
                $this->assertSame($doctrine->pluralize($variant), EnglishInflector::pluralize($variant), $variant);
                $this->assertSame($doctrine->singularize($variant), EnglishInflector::singularize($variant), $variant);
            }
        }
    }

    public function testDoctrineIsOnlyUsedForOtherLanguagesAndCustomInflectors(): void
    {
        $inflector = new ReflectionProperty(Pluralizer::class, 'inflector');

        Pluralizer::useLanguage('english');
        $this->assertSame('users', Pluralizer::plural('user'));
        $this->assertSame('user', Pluralizer::singular('users'));
        $this->assertNull($inflector->getValue());

        Pluralizer::useLanguage('spanish');
        $this->assertSame('ciudades', Pluralizer::plural('ciudad'));
        $this->assertNotNull($inflector->getValue());
    }

    private function assertRules(string $type, Ruleset $ruleset, iterable $transformations): void
    {
        $constants = (new ReflectionClass(EnglishInflector::class))->getConstants();

        $this->assertSame(
            (new ReflectionProperty($ruleset->getUninflected(), 'regex'))->getValue($ruleset->getUninflected()),
            $constants[$type.'_UNINFLECTED']
        );

        $this->assertSame(array_map(
            fn ($substitution) => $substitution->getTo()->getWord(),
            (new ReflectionProperty($ruleset->getIrregular(), 'substitutions'))->getValue($ruleset->getIrregular())
        ), $constants[$type.'_IRREGULAR']);

        $rules = [];

        foreach ($transformations as $transformation) {
            $rules[] = [$transformation->getPattern()->getRegex(), $transformation->getReplacement()];
        }

        $this->assertSame($rules, array_map(null, array_keys($constants[$type.'_RULES']), array_values($constants[$type.'_RULES'])));
    }
}
