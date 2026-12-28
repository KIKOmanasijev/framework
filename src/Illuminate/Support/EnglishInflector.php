<?php

namespace Illuminate\Support;

/**
 * The English rules of doctrine/inflector as constant tables, so that no rule objects have to be built.
 *
 * @internal
 */
class EnglishInflector
{
    protected const PLURAL_UNINFLECTED = '/^(?:\\w+media|advice|aircraft|amoyese|art|audio|baggage|bison|borghese|bream|breeches|britches|buffalo|butter|cantus|carp|cattle|chassis|clippers|clothing|coal|cod|coitus|compensation|congoese|contretemps|coreopsis|corps|cotton|data|debris|deer|diabetes|djinn|education|eland|elk|emoji|equipment|evidence|faroese|feedback|fish|flounder|flour|foochowese|food|furniture|gallows|genevese|genoese|gilbertese|gold|headquarters|herpes|hijinks|homework|hottentotese|impatience|information|innings|jackanapes|jeans|jedi|kin|kiplingese|knowledge|kongoese|leather|love|lucchese|luggage|mackerel|Maltese|management|metadata|mews|money|moose|mumps|music|nankingese|news|nexus|niasese|nutrition|offspring|oil|patience|pekingese|piedmontese|pincers|pistoiese|plankton|pliers|pokemon|police|polish|portuguese|proceedings|progress|rabies|rain|research|rhinoceros|rice|salmon|sand|sarawakese|scissors|sea[- ]bass|series|shavese|shears|sheep|siemens|silk|sms|soap|social media|spam|species|staff|sugar|swine|talent|toothpaste|traffic|travel|trousers|trout|tuna|us|vermontese|vinegar|weather|wenchowese|wheat|whiting|wildebeest|wood|wool|yengeese|people|trivia|\\w+ware$|media)$/i';

    protected const PLURAL_IRREGULAR = [
        'abuse' => 'abuses',
        'alga' => 'algae',
        'atlas' => 'atlases',
        'avalanche' => 'avalanches',
        'axis' => 'axes',
        'axe' => 'axes',
        'beef' => 'beefs',
        'blouse' => 'blouses',
        'brother' => 'brothers',
        'brownie' => 'brownies',
        'cache' => 'caches',
        'cafe' => 'cafes',
        'canvas' => 'canvases',
        'cave' => 'caves',
        'chateau' => 'chateaux',
        'child' => 'children',
        'cookie' => 'cookies',
        'corpus' => 'corpuses',
        'cow' => 'cows',
        'criterion' => 'criteria',
        'curriculum' => 'curricula',
        'curve' => 'curves',
        'demo' => 'demos',
        'die' => 'dice',
        'domino' => 'dominoes',
        'echo' => 'echoes',
        'emphasis' => 'emphases',
        'epoch' => 'epochs',
        'foe' => 'foes',
        'foot' => 'feet',
        'fungus' => 'fungi',
        'ganglion' => 'ganglions',
        'gas' => 'gases',
        'genie' => 'genies',
        'genus' => 'genera',
        'goose' => 'geese',
        'graffito' => 'graffiti',
        'grave' => 'graves',
        'hippopotamus' => 'hippopotami',
        'hoax' => 'hoaxes',
        'hoof' => 'hoofs',
        'human' => 'humans',
        'iris' => 'irises',
        'larva' => 'larvae',
        'leaf' => 'leaves',
        'lens' => 'lenses',
        'loaf' => 'loaves',
        'man' => 'men',
        'medium' => 'media',
        'memorandum' => 'memoranda',
        'money' => 'monies',
        'mongoose' => 'mongooses',
        'motto' => 'mottoes',
        'move' => 'moves',
        'mythos' => 'mythoi',
        'neurosis' => 'neuroses',
        'niche' => 'niches',
        'niveau' => 'niveaux',
        'nucleus' => 'nuclei',
        'numen' => 'numina',
        'nursery' => 'nurseries',
        'oasis' => 'oases',
        'occiput' => 'occiputs',
        'octopus' => 'octopuses',
        'opus' => 'opuses',
        'ox' => 'oxen',
        'passerby' => 'passersby',
        'penis' => 'penises',
        'person' => 'people',
        'plateau' => 'plateaux',
        'runner-up' => 'runners-up',
        'safe' => 'safes',
        'save' => 'saves',
        'sex' => 'sexes',
        'sieve' => 'sieves',
        'soliloquy' => 'soliloquies',
        'son-in-law' => 'sons-in-law',
        'stadium' => 'stadiums',
        'syllabus' => 'syllabi',
        'testis' => 'testes',
        'thief' => 'thieves',
        'tooth' => 'teeth',
        'tornado' => 'tornadoes',
        'trilby' => 'trilbys',
        'turf' => 'turfs',
        'valve' => 'valves',
        'volcano' => 'volcanoes',
        'wave' => 'waves',
        'zombie' => 'zombies',
    ];

    protected const PLURAL_RULES = [
        '/(s)tatus$/i' => '\\1\\2tatuses',
        '/(quiz)$/i' => '\\1zes',
        '/^(ox)$/i' => '\\1\\2en',
        '/([m|l])ouse$/i' => '\\1ice',
        '/(matr|vert|ind)(ix|ex)$/i' => '\\1ices',
        '/(x|ch|ss|sh)$/i' => '\\1es',
        '/([^aeiouy]|qu)y$/i' => '\\1ies',
        '/(hive|gulf)$/i' => '\\1s',
        '/(?:([^f])fe|([lr])f)$/i' => '\\1\\2ves',
        '/sis$/i' => 'ses',
        '/([ti])um$/i' => '\\1a',
        '/(tax)on$/i' => '\\1a',
        '/(c)riterion$/i' => '\\1riteria',
        '/(p)erson$/i' => '\\1eople',
        '/(m)an$/i' => '\\1en',
        '/(c)hild$/i' => '\\1hildren',
        '/(f)oot$/i' => '\\1eet',
        '/(buffal|her|potat|tomat|volcan)o$/i' => '\\1\\2oes',
        '/(alumn|bacill|cact|foc|fung|nucle|radi|stimul|syllab|termin|vir)us$/i' => '\\1i',
        '/us$/i' => 'uses',
        '/(alias)$/i' => '\\1es',
        '/(analys|ax|cris|test|thes)is$/i' => '\\1es',
        '/s$/i' => 's',
        '/^$/i' => '',
        '/$/i' => 's',
    ];

    protected const SINGULAR_UNINFLECTED = '/^(?:\\w+media|advice|aircraft|amoyese|art|audio|baggage|bison|borghese|bream|breeches|britches|buffalo|butter|cantus|carp|cattle|chassis|clippers|clothing|coal|cod|coitus|compensation|congoese|contretemps|coreopsis|corps|cotton|data|debris|deer|diabetes|djinn|education|eland|elk|emoji|equipment|evidence|faroese|feedback|fish|flounder|flour|foochowese|food|furniture|gallows|genevese|genoese|gilbertese|gold|headquarters|herpes|hijinks|homework|hottentotese|impatience|information|innings|jackanapes|jeans|jedi|kin|kiplingese|knowledge|kongoese|leather|love|lucchese|luggage|mackerel|Maltese|management|metadata|mews|money|moose|mumps|music|nankingese|news|nexus|niasese|nutrition|offspring|oil|patience|pekingese|piedmontese|pincers|pistoiese|plankton|pliers|pokemon|police|polish|portuguese|proceedings|progress|rabies|rain|research|rhinoceros|rice|salmon|sand|sarawakese|scissors|sea[- ]bass|series|shavese|shears|sheep|siemens|silk|sms|soap|social media|spam|species|staff|sugar|swine|talent|toothpaste|traffic|travel|trousers|trout|tuna|us|vermontese|vinegar|weather|wenchowese|wheat|whiting|wildebeest|wood|wool|yengeese|.*ss|clothes|data|fascia|fuchsia|galleria|mafia|militia|pants|petunia|sepia|trivia|utopia)$/i';

    protected const SINGULAR_IRREGULAR = [
        'abuses' => 'abuse',
        'algae' => 'alga',
        'atlases' => 'atlas',
        'avalanches' => 'avalanche',
        'axes' => 'axe',
        'beefs' => 'beef',
        'blouses' => 'blouse',
        'brothers' => 'brother',
        'brownies' => 'brownie',
        'caches' => 'cache',
        'cafes' => 'cafe',
        'canvases' => 'canvas',
        'caves' => 'cave',
        'chateaux' => 'chateau',
        'children' => 'child',
        'cookies' => 'cookie',
        'corpuses' => 'corpus',
        'cows' => 'cow',
        'criteria' => 'criterion',
        'curricula' => 'curriculum',
        'curves' => 'curve',
        'demos' => 'demo',
        'dice' => 'die',
        'dominoes' => 'domino',
        'echoes' => 'echo',
        'emphases' => 'emphasis',
        'epochs' => 'epoch',
        'foes' => 'foe',
        'feet' => 'foot',
        'fungi' => 'fungus',
        'ganglions' => 'ganglion',
        'gases' => 'gas',
        'genies' => 'genie',
        'genera' => 'genus',
        'geese' => 'goose',
        'graffiti' => 'graffito',
        'graves' => 'grave',
        'hippopotami' => 'hippopotamus',
        'hoaxes' => 'hoax',
        'hoofs' => 'hoof',
        'humans' => 'human',
        'irises' => 'iris',
        'larvae' => 'larva',
        'leaves' => 'leaf',
        'lenses' => 'lens',
        'loaves' => 'loaf',
        'men' => 'man',
        'media' => 'medium',
        'memoranda' => 'memorandum',
        'monies' => 'money',
        'mongooses' => 'mongoose',
        'mottoes' => 'motto',
        'moves' => 'move',
        'mythoi' => 'mythos',
        'neuroses' => 'neurosis',
        'niches' => 'niche',
        'niveaux' => 'niveau',
        'nuclei' => 'nucleus',
        'numina' => 'numen',
        'nurseries' => 'nursery',
        'oases' => 'oasis',
        'occiputs' => 'occiput',
        'octopuses' => 'octopus',
        'opuses' => 'opus',
        'oxen' => 'ox',
        'passersby' => 'passerby',
        'penises' => 'penis',
        'people' => 'person',
        'plateaux' => 'plateau',
        'runners-up' => 'runner-up',
        'safes' => 'safe',
        'saves' => 'save',
        'sexes' => 'sex',
        'sieves' => 'sieve',
        'soliloquies' => 'soliloquy',
        'sons-in-law' => 'son-in-law',
        'stadiums' => 'stadium',
        'syllabi' => 'syllabus',
        'testes' => 'testis',
        'thieves' => 'thief',
        'teeth' => 'tooth',
        'tornadoes' => 'tornado',
        'trilbys' => 'trilby',
        'turfs' => 'turf',
        'valves' => 'valve',
        'volcanoes' => 'volcano',
        'waves' => 'wave',
        'zombies' => 'zombie',
    ];

    protected const SINGULAR_RULES = [
        '/(s)tatuses$/i' => '\\1\\2tatus',
        '/(s)tatus$/i' => '\\1\\2tatus',
        '/(c)ampus$/i' => '\\1\\2ampus',
        '/^(.*)(menu)s$/i' => '\\1\\2',
        '/(quiz)zes$/i' => '\\1',
        '/(matr)ices$/i' => '\\1ix',
        '/(vert|ind)ices$/i' => '\\1ex',
        '/^(ox)en/i' => '\\1',
        '/(alias)(es)*$/i' => '\\1',
        '/(buffal|her|potat|tomat|volcan)oes$/i' => '\\1o',
        '/(alumn|bacill|cact|foc|fung|nucle|radi|stimul|syllab|termin|viri?)i$/i' => '\\1us',
        '/([ftw]ax)es/i' => '\\1',
        '/(analys|ax|cris|test|thes)es$/i' => '\\1is',
        '/(shoe|slave)s$/i' => '\\1',
        '/(o)es$/i' => '\\1',
        '/ouses$/i' => 'ouse',
        '/([^a])uses$/i' => '\\1us',
        '/([m|l])ice$/i' => '\\1ouse',
        '/(x|ch|ss|sh)es$/i' => '\\1',
        '/(m)ovies$/i' => '\\1\\2ovie',
        '/(s)eries$/i' => '\\1\\2eries',
        '/([^aeiouy]|qu)ies$/i' => '\\1y',
        '/([lr])ves$/i' => '\\1f',
        '/(tive)s$/i' => '\\1',
        '/(hive)s$/i' => '\\1',
        '/(drive)s$/i' => '\\1',
        '/(dive)s$/i' => '\\1',
        '/(olive)s$/i' => '\\1',
        '/([^fo])ves$/i' => '\\1fe',
        '/(^analy)ses$/i' => '\\1sis',
        '/(analy|diagno|^ba|(p)arenthe|(p)rogno|(s)ynop|(t)he)ses$/i' => '\\1\\2sis',
        '/(tax)a$/i' => '\\1on',
        '/(c)riteria$/i' => '\\1riterion',
        '/([ti])a(?<!regatta)$/i' => '\\1um',
        '/(p)eople$/i' => '\\1\\2erson',
        '/(m)en$/i' => '\\1an',
        '/(c)hildren$/i' => '\\1\\2hild',
        '/(f)eet$/i' => '\\1oot',
        '/(n)ews$/i' => '\\1\\2ews',
        '/eaus$/i' => 'eau',
        '/^tights$/i' => 'tights',
        '/^shorts$/i' => 'shorts',
        '/s$/i' => '',
    ];

    /**
     * The words that have been inflected.
     *
     * @var array<string, array<string, string>>
     */
    protected static $cache = ['plural' => [], 'singular' => []];

    /**
     * Get the plural form of an English word.
     */
    public static function pluralize(string $word): string
    {
        return static::$cache['plural'][$word] ??= static::inflect(
            $word, self::PLURAL_UNINFLECTED, self::PLURAL_IRREGULAR, self::PLURAL_RULES
        );
    }

    /**
     * Get the singular form of an English word.
     */
    public static function singularize(string $word): string
    {
        return static::$cache['singular'][$word] ??= static::inflect(
            $word, self::SINGULAR_UNINFLECTED, self::SINGULAR_IRREGULAR, self::SINGULAR_RULES
        );
    }

    /**
     * Inflect the word using the given rules.
     */
    protected static function inflect(string $word, string $uninflected, array $irregular, array $rules): string
    {
        if ($word === '' || preg_match($uninflected, $word) === 1) {
            return $word;
        }

        $lower = strtolower($word);

        if (isset($irregular[$lower])) {
            $inflected = $irregular[$lower];

            if ($lower[0] !== $word[0]) {
                $inflected = strtoupper($inflected[0]).substr($inflected, 1);
            }

            // An irregular form that equals the word continues with the regular rules...
            if ($inflected !== $word) {
                return $inflected;
            }
        }

        foreach ($rules as $pattern => $replacement) {
            if (preg_match($pattern, $word) === 1) {
                return (string) preg_replace($pattern, $replacement, $word);
            }
        }

        return $word;
    }
}
