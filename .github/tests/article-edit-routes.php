<?php
// Run with php .github/tests/article-edit-routes.php. No CMS installation required.
namespace CMSMS\CLI\GetOptExt {
    class Command
    {
        public function __construct(private array $args) {}
        public function getOption($name) {
            return new class($this->args[$name] ?? null) {
                public function __construct(private $value) {}
                public function getValue() { return $this->value; }
            };
        }
        public function getOperand($name) { return $this->getOption($name); }
    }
}

namespace {
    if (PHP_SAPI !== 'cli') exit;
    require __DIR__.'/../../lib/Commands/class.NewsCommand.php';
    require __DIR__.'/../../lib/Commands/class.ArticleEditCommand.php';

    class Edit extends \News\Commands\ArticleEditCommand
    {
        public function __construct(array $args) {
            \CMSMS\CLI\GetOptExt\Command::__construct($args + ['article'=>'42']);
        }
    }

    class UserOperations
    {
        public static function get_instance() { return new self; }
        public function LoadUserByID($id) { return (object)['active'=>true, 'adminaccess'=>true]; }
    }
    function check_permission($uid, $permission) {
        return $uid === 3 || ($uid === 2 && $permission === 'Modify News');
    }
    function cmsms() { global $db; return $db; }
    function cms_db_prefix() { return 'test_'; }

    class Database
    {
        public $row = ['news_id'=>42, 'status'=>'draft', 'news_url'=>'launch'];
        public $writes = 0;
        public $fail = false;
        public function GetDb() { return $this; }
        public function DbTimeStamp($time) { return 'NOW()'; }
        public function GetRow($sql, $args) { return $this->row; }
        public function Execute($sql, $args) {
            if ($this->fail) return false;
            ++$this->writes;
            preg_match_all('/(\w+) = \?/', $sql, $matches);
            foreach ($matches[1] as $i=>$field) $this->row[$field] = $args[$i];
            return true;
        }
    }
    class cms_route_manager
    {
        public static $routes = ['taken'=>['key1'=>'News','key2'=>99], 'page'=>['key1'=>'Pages','key2'=>42]];
        public static function find_match($term, $exact, $static) {
            if (!$exact || !$static) throw new \LogicException('Expected exact static lookup');
            return self::$routes[$term] ?? null;
        }
    }
    class news_admin_ops extends cms_route_manager
    {
        public static $adds = 0;
        public static function register_static_route($slug, $id) {
            ++self::$adds;
            self::$routes[$slug] = ['key1'=>'News','key2'=>$id];
            return true;
        }
        public static function delete_static_route($id) {
            foreach (self::$routes as $slug=>$route) {
                if ($route['key1']==='News' && $route['key2']===$id) unset(self::$routes[$slug]);
            }
            return true;
        }
    }

    function edit(array $args, $user=3) {
        $command = new Edit($args);
        if ($user !== null) $command->setAuthenticatedUserId($user);
        ob_start();
        try { $command->handle(); } finally { ob_end_clean(); }
    }
    function rejected(array $args, $uid, $message) {
        $before = [cmsms()->writes, cms_route_manager::$routes];
        try { edit($args, $uid); }
        catch (\DomainException | \RuntimeException $e) {
            return str_contains($e->getMessage(), $message) && $before === [cmsms()->writes, cms_route_manager::$routes];
        }
        return false;
    }
    function test($ok, $label) {
        static $n = 0;
        if (!$ok) throw new \Exception("Failed: $label");
        echo ++$n." ok $label\n";
    }

    $db = new Database;
    $routes =& cms_route_manager::$routes;
    $other = $routes;
    $publish = ['status'=>'published'];
    $draft = ['status'=>'draft'];
    test(rejected($publish, 4, 'Permission denied'), 'requires Modify News');
    test(rejected($publish, 2, 'Approve News'), 'writer cannot publish');
    test(rejected(['status'=>'unknown'], 3, 'Expected draft'), 'status validation');
    test(rejected(['file'=>'local'], 3, 'CMSCLI'), 'remote file option blocked');
    test(rejected([], 3, 'at least one'), 'no changes rejected');
    edit(['title'=>'Draft'], 2);
    test($routes === $other, 'editing draft leaves it unrouted');
    test(rejected($publish + ['url'=>'page'], 3, 'already in use'), 'another module owns destination');
    edit($publish);
    test($routes['launch']['key2']===42, 'publish existing slug');
    test(rejected($draft, 2, 'Approve News'), 'writer cannot unpublish');
    test(rejected(['title'=>'Edit'], 2, 'Approve News'), 'writer cannot edit published content');
    $writes = $db->writes;
    edit($publish);
    test(news_admin_ops::$adds===1 && $db->writes===$writes, 'retry leaves existing route and date intact');
    unset($routes['launch']);
    edit($publish);
    test(isset($routes['launch']) && $db->writes===$writes, 'retry restores missing route');
    test(rejected(['url'=>'taken'], 3, 'already in use'), 'another News article owns destination');
    $db->fail = true;
    test(rejected(['url'=>'new'], 3, 'Failed to update'), 'failed save leaves routes intact');
    $db->fail = false;
    edit(['url'=>'new']);
    test(!isset($routes['launch']) && $routes['new']['key2']===42, 'replace slug');
    edit($draft);
    test($routes === $other, 'unpublish removes only own routes');
    edit(['url'=>'taken'], 2);
    test(rejected($publish, 3, 'already in use'), 'existing draft slug collision checked before save');
    edit(['url'=>''], 2);
    edit($publish);
    test($routes === $other, 'blank slug preserves unrelated routes');
    edit(['url'=>'cli'], null);
    test($routes['cli']['key2']===42, 'direct CLI edit');
}
