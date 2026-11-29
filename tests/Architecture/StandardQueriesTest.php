<?php

declare(strict_types=1);

/*
| docs/CONVENTIONS.md, "Database: Laravel's query builder" (owner, 2026-11-29). Runtime code hands the
| connection no SQL text: every query starts from table() or a model. Migrations and the module
| schemas (Infrastructure/Persistence/*Schema.php) build the schema and are outside the rule; so is an
| advisory lock in Infrastructure, which Laravel has no method for.
|
| What this cannot prove: SQL text reaching the connection through a receiver it does not know (a
| connection fetched some other way), and raw fragments (selectRaw, whereRaw), which the rule allows
| for expressions the builder cannot write.
*/

require_once __DIR__.'/helpers.php';

/**
 * Statements kept on purpose, by file: how many, and why the builder cannot say them.
 *
 * @var array<string, array{int, string}>
 */
const STANDARD_QUERIES_KEPT = [
    'src/Modules/Catalog/Infrastructure/Eloquent/DatabaseApiSearches.php' => [1, 'productIdsInCategories: a WITH RECURSIVE joined to the products in one query; a walk in PHP is a second one'],
    'src/Modules/Catalog/Infrastructure/Eloquent/DatabaseShopReader.php' => [1, 'categoryHead: CTEs read five or six times each, which PostgreSQL computes once; inlined as builder subqueries each runs at every use'],
    'src/Modules/Catalog/Infrastructure/Eloquent/DatabaseApiReads.php' => [1, 'lineFacts: a cart\'s category paths in one WITH RECURSIVE, which the builder cannot write; a whole cart is one query'],
    'src/Modules/Inventory/Infrastructure/Eloquent/DatabaseLowCounts.php' => [1, 'claimRecount: a conditional upsert in one statement, asked once per store on every admin page; upsert() takes no WHERE'],
    'src/Modules/Pricing/Infrastructure/Eloquent/DatabaseUnpricedCounts.php' => [1, 'claimRecount: a conditional upsert in one statement, asked once per store on every admin page; upsert() takes no WHERE'],
    'src/Modules/Sales/Infrastructure/Eloquent/OrderNumberSequences.php' => [7, 'order numbers from PostgreSQL sequences: nextval waits on no other placement; a counter row would queue every order in a store'],
    'src/Modules/Sync/Infrastructure/Eloquent/DatabaseReportEntries.php' => [1, 'open: an upsert onto a partial expression index, which upsert() cannot name, comparing the row it meets'],
];

/**
 * Lists still bound as one array, by file, and why whereIn cannot bind them.
 *
 * @var array<string, string>
 */
const STANDARD_QUERIES_ARRAYS_KEPT = [
    'src/Modules/Catalog/Infrastructure/Eloquent/DatabaseApiSearches.php' => 'variants: a paged, counted read over every size a store has on, up to 65,535 ids, which no chunk can split',
];

/**
 * @return list<string> the SQL-bearing calls on the connection in the code, each as its first argument: the
 *                      statement when it is written in place, else the code up to the end of the call's line
 */
function standardQueriesCalls(string $code): array
{
    preg_match_all(
        '/(?:\$this->(?:db|connection|database)\s*->|\$(?:db|connection)\s*->|DB::)\s*(?:select|selectOne|selectFromWriteConnection|selectResultSets|scalar|statement|unprepared|affectingStatement|cursor|insert|update|delete)\s*\(/',
        $code,
        $matches,
        PREG_OFFSET_CAPTURE,
    );

    return array_map(static function (array $match) use ($code): string {
        $rest = substr($code, $match[1] + strlen($match[0]));

        if (preg_match('/\A\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)"|<<<\'?(\w+)\'?\R(.*?)\R\s*\3\b)/s', $rest, $argument) === 1) {
            return ($argument[1] ?? '').($argument[2] ?? '').($argument[4] ?? '');
        }

        return strstr($rest, ';', true) ?: $rest;
    }, $matches[0]);
}

function standardQueriesIsAdvisoryLock(string $call): bool
{
    return preg_match('/\bpg_(?:try_)?advisory_/', $call) === 1;
}

it('finds SQL handed to the connection', function (string $code) {
    expect(standardQueriesCalls($code))->toHaveCount(1);
})->with([
    'a select' => ['$rows = $this->db->select(\'SELECT id FROM sales.orders\');'],
    'one row' => ['$this->db->selectOne("SELECT 1");'],
    'a statement' => ["\$this->connection->statement(<<<'SQL'\nUPDATE x SET y = 1\nSQL);"],
    'the facade' => ['DB::update(\'UPDATE x SET y = 1\');'],
    'a local connection' => ['$db->delete($sql, $bindings);'],
    'a scalar' => ['$this->db->scalar(\'SELECT count(*) FROM t\');'],
]);

it('lets the query builder through', function (string $code) {
    expect(standardQueriesCalls($code))->toBe([]);
})->with([
    'a builder select' => ['$this->db->table(\'sales.orders\')->select(\'id\')->get();'],
    'a builder update' => ['$this->db->table(\'t\')->where(\'id\', 1)->update([\'y\' => 1]);'],
    'a builder on its own line' => ["\$this->db\n    ->table('t')\n    ->delete();"],
    'a transaction' => ['$this->db->transaction(fn () => null);'],
]);

it('tells an advisory lock apart', function () {
    [$lock] = standardQueriesCalls('$this->db->select(\'SELECT pg_advisory_xact_lock(hashtextextended(?, 0))\', [$key]);');
    [$query] = standardQueriesCalls('$this->db->select(\'SELECT id FROM t\');');

    [$first] = standardQueriesCalls("\$this->db->select('SELECT id FROM t');\n\$this->db->select('SELECT pg_advisory_xact_lock(1)');");

    expect(standardQueriesIsAdvisoryLock($lock))->toBeTrue()
        ->and(standardQueriesIsAdvisoryLock($query))->toBeFalse()
        ->and(standardQueriesIsAdvisoryLock($first))->toBeFalse();
});

it('hands the connection no SQL outside migrations, schemas and advisory locks', function () {
    $root = (string) realpath(dirname(__DIR__, 2));
    $found = [];
    $scanned = 0;

    foreach (['app', 'src'] as $directory) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$directory, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));

            if ($file->getExtension() !== 'php' || str_contains($path, '/Migrations/') || preg_match('#/Persistence/[A-Za-z]+Schema\.php$#', $path) === 1) {
                continue;
            }

            $scanned++;

            foreach (standardQueriesCalls(codeWithoutComments($file->getPathname())) as $call) {
                if (standardQueriesIsAdvisoryLock($call) && str_contains($path, '/Infrastructure/')) {
                    continue;
                }

                $found[$path] = ($found[$path] ?? 0) + 1;
            }
        }
    }

    $kept = array_map(static fn (array $entry): int => $entry[0], STANDARD_QUERIES_KEPT);
    ksort($found);
    ksort($kept);

    // Guards against a moved directory making this test pass over nothing.
    expect($scanned)->toBeGreaterThan(4000)
        ->and($found)->toBe($kept);
});

function standardQueriesBindsAnArray(string $code): bool
{
    return preg_match('/\b(?:ANY|ALL)\s*\(\s*(?:\?|CAST\s*\(\s*\?|string_to_array\s*\(\s*\?|unnest\s*\(\s*\?)|\bunnest\s*\(\s*\?/', $code) === 1;
}

it('finds a list bound as one array', function () {
    expect(standardQueriesBindsAnArray("->whereRaw('id = ANY(?::text[])', [\$ids])"))->toBeTrue()
        ->and(standardQueriesBindsAnArray("->whereRaw('r.name <> ALL (string_to_array(?, \\',\\'))', [\$names])"))->toBeTrue()
        ->and(standardQueriesBindsAnArray("->whereRaw('id = ANY(CAST(? AS text[]))', [\$ids])"))->toBeTrue()
        ->and(standardQueriesBindsAnArray("->whereRaw('x = ANY(t.value_ids)')"))->toBeFalse()
        ->and(standardQueriesBindsAnArray('function requireLastSentOfThisCompany(?Application $lastSent)'))->toBeFalse();
});

it('binds a list of ids with whereIn, never as one PostgreSQL array', function () {
    $root = (string) realpath(dirname(__DIR__, 2));
    $violations = [];
    $scanned = 0;

    foreach (['app', 'src'] as $directory) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$directory, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));

            if ($file->getExtension() !== 'php' || str_contains($path, '/Migrations/')) {
                continue;
            }

            $scanned++;

            if (standardQueriesBindsAnArray(codeWithoutComments($file->getPathname()))) {
                $violations[] = $path;
            }
        }
    }

    sort($violations);
    $kept = array_keys(STANDARD_QUERIES_ARRAYS_KEPT);
    sort($kept);

    expect($scanned)->toBeGreaterThan(4000)
        ->and($violations)->toBe($kept);
});
