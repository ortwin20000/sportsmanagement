<?php
/**
 * Joomla 5/6 site match, admin roster and playground-ticker input regressions.
 *
 * @version    5.6.0
 * @author     diddipoeler
 * @copyright  Copyright (C) diddipoeler
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
declare(strict_types=1);

namespace Joomla\CMS\MVC\Model {
    class AdminModel {
        public ?string $error = null;
        /** No default database in this double. */
        protected function getDatabase(): mixed { return null; }
        /** Keep the reported error message. */
        public function setError(string $error): void { $this->error = $error; }
    }
}
namespace Joomla\CMS\Language {
    /** Return the language key unchanged. */
    class Text {
        /** Return the language key unchanged. */
        public static function _(string $text): string { return $text; }
    }
}
namespace Joomla\CMS\Log {
    class Log {
        public const ERROR = 'error';
        public static array $messages = [];
        /** Collect log messages. */
        public static function add(string $text, mixed $level, string $category): void {
            self::$messages[] = $text;
        }
    }
}
namespace Joomla\CMS\MVC\Controller {
    class FormController { public object $input; }
}
namespace Joomla\CMS\Filter {
    final class InputFilter {
        /** Return a filter double; the constructor rules of Joomla are not under test here. */
        public static function getInstance(mixed ...$rules): self { return new self(); }
        /** Mimic the two filter types: "html" drops scripts only, "string" drops all tags. */
        public function clean(string $value, string $type): string {
            return $type === 'html'
                ? (string) preg_replace('~<script.*?</script>~s', '', $value)
                : strip_tags($value);
        }
    }
}
namespace Joomla\CMS\Application {
    interface CMSApplicationInterface {}
}
namespace Joomla\Database {
    interface DatabaseInterface {}
    class ParameterType { public const INTEGER = 'integer'; }
}
namespace Joomla\CMS\Uri {
    final class Uri {
        /** Provide the local installation media root for the ticker query fixture. */
        public static function root(): string { return 'https://example.test/'; }
    }
}
namespace Joomla\Registry {
    class Registry {
        /** Take over the values of the double. */
        public function __construct(private array $values = []) {}
        /** Return the configured value. */
        public function get(string $name, mixed $default = null): mixed {
            return $this->values[$name] ?? $default;
        }
    }
}
namespace Diddipoeler\Component\SportsManagement\Administrator\Table {
    class MatchTable {
        public static array $bound = [];
        public static int $writes = 0;
        public static mixed $database = null;
        /** Capture the actual table connection for the write-target regression. */
        public function __construct(mixed $db) { self::$database = $db; }
        /** Record the bound data. */
        public function bind(array $record): bool {
            self::$bound = $record;
            return true;
        }
        /** Accept every record. */
        public function check(): bool { return true; }
        /** Count the write instead of storing. */
        public function store(): bool { ++self::$writes; return true; }
    }
}
namespace Diddipoeler\Component\SportsManagement\Administrator\Model {
    class SportsManagementAdminModel {}
}
namespace Diddipoeler\Component\SportsManagement\Site\Service {
    class SportsManagementDatabaseResolver {
        public static int $calls = 0;
        /** Return the given database and count the call. */
        public static function resolve(
            \Joomla\Database\DatabaseInterface $fallback,
            int $selector
        ): \Joomla\Database\DatabaseInterface {
            ++self::$calls;
            return $fallback;
        }
    }
}
namespace {
    define('_JEXEC', 1);
    require_once dirname(__DIR__, 2) . '/site/src/Service/SportsManagementMediaResolver.php';
    $root = dirname(__DIR__, 2);
    require_once $root . '/site/src/Model/EditmatchModel.php';
    require_once $root . '/admin/src/Model/TeamplayerModel.php';
    require_once $root . '/modules/mod_sportsmanagement_playground_ticker/src/Helper/PlaygroundTickerHelper.php';

    $modelClass = \Diddipoeler\Component\SportsManagement\Site\Model\EditmatchModel::class;
    $model = (new \ReflectionClass($modelClass))->newInstanceWithoutConstructor();
    $table = \Diddipoeler\Component\SportsManagement\Administrator\Table\MatchTable::class;
    $authorized = new class implements \Joomla\Database\DatabaseInterface {
        public array $row = ['id' => 41, 'team1_result' => 5, 'match_date' => '2026-12-01 12:00:00', 'team1_result_decision' => 3, 'team2_result_decision' => 2];
        public int $writes = 0;
        /** Build the chainable query used to read the stored extended values. */
        public function createQuery(): object {
            return new class {
                /** Accept any select, from or where clause. */
                public function __call(string $name, array $arguments): self { return $this; }
            };
        }
        /** Names need no quoting in this double. */
        public function quoteName(string $name): string { return $name; }
        /** The query itself is not inspected. */
        public function setQuery(object $query): void {}
        /** Return the stored extended column. */
        public function loadResult(): ?string { return $this->row['extended'] ?? null; }
        /** Apply the partial update to the stored row. */
        public function updateObject(string $table, object $record, string $key, bool $updateNulls): bool {
            if ($table !== '#__sportsmanagement_match' || $key !== 'id' || !$updateNulls || $record->id !== 41) { return false; }
            $this->row = array_replace($this->row, (array) $record);
            ++$this->writes;
            return true;
        }
    };
    $model->useAuthorizedDatabase($authorized);

    foreach ([['id' => 0], ['id' => null], ['id' => true], ['id' => -2],
        ['id' => '12junk'], ['id' => '1e3'], ['id' => []],
        ['id' => '999999999999999999999999999999']] as $invalid) {
        if ($model->updItem($invalid) !== false || $table::$writes !== 0) {
            throw new \RuntimeException('Invalid frontend match ID reached Table::store.');
        }
    }

    $ok = $model->updItem([
        'id' => '0041', 'preview' => 'top-level',
        'request' => ['id' => 999, 'preview' => 'legacy', 'cancel' => 0],
        'jform' => ['id' => 888, 'preview' => '', 'summary' => 'text', 'show_report' => false],
    ]);

    if ($ok !== true || $table::$writes !== 1 || $table::$database !== $authorized
        || $model->getSportsManagementDatabase() !== $authorized
        || ($table::$bound['id'] ?? null) !== 41
        || ($table::$bound['preview'] ?? null) !== ''
        || ($table::$bound['cancel'] ?? null) !== 0
        || ($table::$bound['show_report'] ?? null) !== false
        || ($table::$bound['summary'] ?? null) !== 'text'
        || isset($table::$bound['request'], $table::$bound['jform'])) {
        throw new \RuntimeException('Match ID or native jform fields were not preserved.');
    }

    // Historical request objects need to retain raw summary/preview.
    $request = new class {
        /** Return the legacy request values. */
        public function getArray(): array {
            return ['id' => 600, 'cancel' => 0];
        }
        /** Return the configured value. */
        public function get(string $field, mixed $default = null, string $filter = ''): string {
            if ($filter !== 'raw') {
                throw new \RuntimeException('Raw preview/summary getter not used.');
            }
            return $field === 'preview' ? '<strong>Preview</strong>' : '<p>Summary</p>';
        }
    };
    if (!$model->updItem(['id' => 52, 'request' => $request])
        || $table::$writes !== 2 || $table::$bound['id'] !== 52
        || $table::$bound['preview'] !== '<strong>Preview</strong>'
        || $table::$bound['summary'] !== '<p>Summary</p>') {
        throw new \RuntimeException('Historical editmatch request object compatibility changed.');
    }

    $details = ['id' => 41, 'modified' => '2027-01-01 10:00:00', 'modified_by' => 17,
        'cancel' => '1', 'team1_result_decision' => '', 'team1_result' => 99, 'match_date' => 'overwritten'];
    if (!$model->saveDetails($details) || $authorized->writes !== 1
        || $authorized->row['team1_result'] !== 5 || $authorized->row['match_date'] !== '2026-12-01 12:00:00'
        || $authorized->row['team1_result_decision'] !== null || $authorized->row['team2_result_decision'] !== 2
        || $authorized->row['cancel'] !== 1) {
        throw new \RuntimeException('Partial details update changed unsubmitted columns or failed to clear an explicit value.');
    }
    foreach ([['cancel' => '2'], ['team_won' => '5'], ['playground_id' => ['1']], ['team1_result_decision' => 'garbage']] as $invalid) {
        if ($model->saveDetails(array_replace($details, $invalid)) || $authorized->writes !== 1) {
            throw new \RuntimeException('Invalid details reached the database.');
        }
    }

    // Fields of the preview, report, score, relation and extended tabs.
    $authorized->row['extended'] = '{"kept":"yes","youtube":"old"}';
    $tabs = ['id' => 41, 'modified' => '2027-01-01 10:00:00', 'modified_by' => 17, 'preview' => '<p>Before</p>',
        'summary' => '<p>After</p>', 'show_report' => '1', 'team1_legs' => '33', 'team2_legs' => '',
        'team1_bonus' => '-1', 'match_result_detail' => '11:9', 'old_match_id' => '40', 'new_match_id' => '0',
        'extended' => ['youtube' => 'new']];
    if (!$model->saveDetails($tabs)
        || $authorized->row['preview'] !== '<p>Before</p>' || $authorized->row['summary'] !== '<p>After</p>'
        || $authorized->row['show_report'] !== 1 || $authorized->row['team1_legs'] !== 33
        || $authorized->row['team2_legs'] !== null || $authorized->row['team1_bonus'] !== -1
        || $authorized->row['match_result_detail'] !== '11:9' || $authorized->row['old_match_id'] !== 40
        || $authorized->row['extended'] !== '{"kept":"yes","youtube":"new"}') {
        throw new \RuntimeException('Editor tab fields were not stored.');
    }
    $writes = $authorized->writes;
    foreach ([['show_report' => '2'], ['team1_legs' => 'many'], ['old_match_id' => '-1'],
        ['match_result_detail' => str_repeat('x', 65)]] as $invalid) {
        if ($model->saveDetails(array_replace($tabs, $invalid)) || $authorized->writes !== $writes) {
            throw new \RuntimeException('Invalid editor tab values reached the database.');
        }
    }

    require_once $root . '/site/src/Controller/EditmatchController.php';
    $controllerClass = \Diddipoeler\Component\SportsManagement\Site\Controller\EditmatchController::class;
    $controller = (new \ReflectionClass($controllerClass))->newInstanceWithoutConstructor();
    $controller->input = new class {
        public object $post;
        /** Expose a POST source that records which filter each field was read with. */
        public function __construct() {
            $this->post = new class {
                /** Return the raw value only for the filter the field is expected to use. */
                public function get(string $name, mixed $default, string $filter): mixed {
                    $values = [
                        'raw' => ['preview' => '<p>Before</p><script>x</script>'],
                        'string' => ['show_report' => '0'],
                        'array' => ['extended' => ['youtube' => '<b>id</b>', 'nested' => ['x']]],
                    ];
                    return $values[$filter][$name] ?? $default;
                }
            };
        }
    };
    $read = (new \ReflectionMethod($controller, 'editorTabInput'))->invoke($controller);
    if ($read !== ['show_report' => '0', 'preview' => '<p>Before</p>', 'extended' => ['youtube' => 'id']]) {
        throw new \RuntimeException('Editor tab input was not read with the expected filters.');
    }

    $adminClass = \Diddipoeler\Component\SportsManagement\Administrator\Model\TeamplayerModel::class;
    $admin = (new \ReflectionClass($adminClass))->newInstanceWithoutConstructor();
    $normalise = new \ReflectionMethod($admin, 'normaliseIds');
    $ids = $normalise->invoke($admin, ['7', '007', ' 8 ', 8, true, -2, 0,
        '9bad', '1e3', 3.5, ['2'], '99999999999999999999999', '009']);
    if ($ids !== [7, 8, 9]) {
        throw new \RuntimeException('Admin team-player selection accepted malformed IDs.');
    }
    $idParser = new \ReflectionMethod($admin, 'positiveId');
    foreach ([
        [12, 12], ['0012', 12], ['0', 0], ['12:alias', 0],
        ['12garbage', 0], [false, 0], [-2, 0], [4.5, 0],
        ['999999999999999999999999', 0],
    ] as [$candidate, $expected]) {
        if ($idParser->invoke(null, $candidate) !== $expected) {
            throw new \RuntimeException('Admin roster relation ID parser error.');
        }
    }

    $tickerClass = \Diddipoeler\Module\SportsManagementPlaygroundTicker\Site\Helper\PlaygroundTickerHelper::class;
    $ticker = new $tickerClass();
    $projectId = new \ReflectionMethod($ticker, 'projectId');
    $unfiltered = new \ReflectionMethod($ticker, 'isUnfilteredProject');
    foreach ([
        ['12', 12], ['00012:arena', 12], ['12:fußball', 12],
        ['12bad', 0], ['1e3', 0], [false, 0], [-1, 0],
        [1.5, 0], ['99999999999999999999999', 0],
    ] as [$value, $expected]) {
        if ($projectId->invoke(null, $value) !== $expected) {
            throw new \RuntimeException('Playground ticker accepted malformed project ID.');
        }
    }
    foreach ([null, '', 0, '0', '000', ' 000 '] as $all) {
        if (!$unfiltered->invoke(null, $all)) {
            throw new \RuntimeException('Explicit unfiltered playground selection was lost.');
        }
    }
    foreach ([false, -1, 1.5, [], 'bad', '12suffix'] as $bad) {
        if ($unfiltered->invoke(null, $bad)) {
            throw new \RuntimeException('Malformed playground project became unfiltered.');
        }
    }

    $db = new class implements \Joomla\Database\DatabaseInterface {
        public int $queries = 0;
        public ?object $lastQuery = null;
        /** Test double for createQuery(). */
        public function createQuery(): object {
            return new class {
                public array $binds = [];
                public array $joins = [];
                /** Test double for select(). */
                public function select(array $columns): self { return $this; }
                /** Test double for from(). */
                public function from(string $table): self { return $this; }
                /** Test double for join(). */
                public function join(string $type, string $clause): self {
                    $this->joins[] = [$type, $clause];
                    return $this;
                }
                /** Test double for where(). */
                public function where(string $clause): self { return $this; }
                /** Record the bound data. */
                public function bind(string $name, mixed $value, mixed $type): self {
                    $this->binds[$name] = $value;
                    return $this;
                }
            };
        }
        /** Test double for quoteName(). */
        public function quoteName(string $name, ?string $alias = null): string {
            return $name . ($alias === null ? '' : ' AS ' . $alias);
        }
        /** Test double for setQuery(). */
        public function setQuery(object $query): void {
            ++$this->queries;
            $this->lastQuery = $query;
        }
        /** Test double for loadObjectList(). */
        public function loadObjectList(): array { return []; }
    };
    $app = new class implements \Joomla\CMS\Application\CMSApplicationInterface {
        /** Test double for getInput(). */
        public function getInput(): object {
            /** Return the configured value. */
            return new class {
                /** Return the configured value. */
                public function get(string $name, mixed $default = 0, string $filter = 'raw'): mixed {
                return $default;
            }};
        }
    };
    $resolver = \Diddipoeler\Component\SportsManagement\Site\Service\SportsManagementDatabaseResolver::class;

    foreach (['wrong', '12suffix', '-1', '1e3', '99999999999999999999999999'] as $invalid) {
        $out = $ticker->getData(new \Joomla\Registry\Registry(['p' => $invalid]), $app, $db);
        if ($out !== [] || $db->queries !== 0 || $resolver::$calls !== 0) {
            throw new \RuntimeException('Invalid ticker project selected all playgrounds.');
        }
    }
    $ticker->getData(new \Joomla\Registry\Registry(['p' => '0012:club']), $app, $db);
    if ($db->queries !== 1 || $resolver::$calls !== 1
        || ($db->lastQuery->binds[':projectId'] ?? null) !== 12
        || $ticker->getResolvedPictureServer() !== 'https://example.test/'
        || \Joomla\CMS\Log\Log::$messages !== []) {
        throw new \RuntimeException('Valid project slug not bound to ticker query.');
    }

    echo "Joomla 5/6 match editor, roster IDs and ticker selectors OK\n";
}
