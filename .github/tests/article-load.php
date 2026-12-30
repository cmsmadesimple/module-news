<?php
// Run with php .github/tests/article-load.php. No CMS installation required.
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
    require __DIR__.'/../../lib/Commands/class.ArticleLoadCommand.php';

    class LoadArticle extends \News\Commands\ArticleLoadCommand
    {
        public function __construct(array $args) {
            \CMSMS\CLI\GetOptExt\Command::__construct($args);
        }
    }

    class UserOperations
    {
        public static function get_instance() { return new self; }
        public function LoadUserByID($id) { return (object)['active'=>$id !== 4, 'adminaccess'=>true]; }
    }
    function check_permission($uid, $permission) {
        return $uid !== 3 && $permission === 'Modify News';
    }
    function cmsms() { global $db; return $db; }
    function cms_db_prefix() { return 'test_'; }

    class Database
    {
        public $reads = 0;
        public $row;
        public $fields;
        public function GetDb() { return $this; }
        public function GetArray($sql, $args) {
            ++$this->reads;
            if (str_contains($sql, 'test_module_news_fielddefs')) {
                if ($args !== [7]) throw new \LogicException('Wrong article ID for fields');
                return $this->fields;
            }
            if ($args === ['duplicate']) return [$this->row, $this->row];
            if (str_contains($sql, 'WHERE n.news_id = ?') && $args === ['7']) return [$this->row];
            if (str_contains($sql, 'WHERE n.news_url = ?') && $args === ['guides/example']) return [$this->row];
            return [];
        }
    }

    function loadArticle($article, $uid = 2, $pretty = false) {
        $command = new LoadArticle(['article'=>$article, 'output-json'=>$pretty]);
        if ($uid !== null) $command->setAuthenticatedUserId($uid);
        ob_start();
        try {
            $command->handle();
            return json_decode(ob_get_contents(), false, 512, JSON_THROW_ON_ERROR);
        } finally {
            ob_end_clean();
        }
    }
    function test($ok, $label) {
        if (!$ok) throw new \RuntimeException($label);
        echo "PASS $label\n";
    }
    function rejects($article, $uid, $message) {
        try { loadArticle($article, $uid); }
        catch (\DomainException $e) { return str_contains($e->getMessage(), $message); }
        return false;
    }

    $db = new Database;
    $db->row = [
        'news_id'=>'7', 'news_title'=>'Café', 'news_url'=>'guides/example',
        'news_data'=>"  <form>{content}<input type=\"file\"></form>\r\n", 'summary'=>'<p>A &amp; B</p>',
        'news_category_id'=>'5', 'category'=>'Guides', 'status'=>'draft',
        'news_date'=>'2025-01-21 09:30:01', 'start_time'=>null, 'end_time'=>null,
        'news_extra'=>'0', 'searchable'=>'0', 'author_id'=>'17'
    ];
    $expected = ['Featured Image'=>'cover.jpg', 'SEO Title'=>'  café  ',
        'FAQ Schema'=>'{"@type":"FAQPage"}', 'Empty'=>'', 'Unset'=>null, 'Zero'=>'0'];
    foreach ($expected as $name=>$value) $db->fields[] = compact('name', 'value');

    test(rejects('7', 0, 'authenticated'), 'Reject missing identity');
    test(rejects('7', 3, 'Permission denied'), 'Require Modify News');
    test(rejects('7', 4, 'Permission denied'), 'Require an active account');
    test($db->reads === 0, 'Check access before reading');
    $article = loadArticle('7');
    test($article == loadArticle('guides/example', null, true), 'Same data by ID and slug over MCP and CLI command paths');
    test($article->news_data === $db->row['news_data'] && $article->summary === $db->row['summary'], 'Raw HTML and Smarty');
    test((array)$article->custom_fields === $expected, 'All custom values and whitespace preserved');
    test($article->searchable === 0 && $article->author_id === 17 && $article->news_id === 7, 'Numeric fields');
    test(rejects(' ', 2, 'required') && rejects('missing', 2, 'not found'), 'Missing article');
    test(rejects('duplicate', 2, 'article ID'), 'Reject ambiguous slug');
    $db->fields[] = $db->fields[0];
    test(rejects('7', 2, 'Duplicate'), 'No silent overwrite of duplicate fields');
    $db->fields = [];
    test(loadArticle('7')->custom_fields == new \stdClass, 'Empty fields remain a JSON object');
}
