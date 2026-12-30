<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
namespace News\Commands;

use CMSMS\CLI\App;
use CMSMS\CLI\GetOptExt\Option;
use GetOpt\Operand;

class ArticleLoadCommand extends NewsCommand
{
    protected const PERMISSION = 'Modify News';

    public function __construct(App $app, $name = 'news-load')
    {
        parent::__construct($app, $name);
        $this->addOperand((new Operand('article', Operand::REQUIRED))->setDescription('Article ID or stored URL slug'));
        $this->addOption(Option::Create(null, 'output-json')->setDescription('Pretty-print the JSON article'));
    }

    public function getShortDescription()
    {
        return 'Load one News article by ID or URL slug as JSON with raw HTML and all custom fields';
    }

    public function getLongDescription()
    {
        return 'Read stored article values without rendering Smarty or HTML. Use an article ID or the stored URL slug.';
    }

    protected function runNews($uid, $remote)
    {
        $article = trim($this->getOperand('article')->getValue());
        if ($article === '') {
            throw new \DomainException('An article ID or URL slug is required.');
        }

        $db = \cmsms()->GetDb();
        $prefix = \cms_db_prefix();
        $column = ctype_digit($article) ? 'news_id' : 'news_url';
        // Read storage directly. Frontend article objects can render or hide fields.
        $rows = $db->GetArray(
            "SELECT n.news_id, n.news_title, n.news_url, n.news_data, n.summary,
                    n.news_category_id, c.news_category_name AS category, n.status,
                    n.news_date, n.start_time, n.end_time, n.news_extra, n.searchable,
                    n.author_id, n.create_date, n.modified_date, n.icon
             FROM {$prefix}module_news n
             LEFT JOIN {$prefix}module_news_categories c ON c.news_category_id = n.news_category_id
             WHERE n.$column = ? LIMIT 2", [$article]
        );
        if (!is_array($rows)) {
            throw new \RuntimeException('Could not load the News article.');
        }
        if (!$rows) {
            throw new \DomainException('News article not found.');
        }
        if (count($rows) !== 1) {
            throw new \DomainException('More than one article has this URL slug. Use the article ID.');
        }

        $row = $rows[0];
        foreach (['news_id', 'news_category_id', 'author_id', 'searchable'] as $key) {
            if ($row[$key] !== null) $row[$key] = (int) $row[$key];
        }

        // Include non-public and unset fields, preserving null, empty strings and "0".
        $fields = $db->GetArray(
            "SELECT d.name, v.value
             FROM {$prefix}module_news_fielddefs d
             LEFT JOIN {$prefix}module_news_fieldvals v ON v.fielddef_id = d.id AND v.news_id = ?
             ORDER BY d.item_order, d.id", [$row['news_id']]
        );
        if (!is_array($fields)) {
            throw new \RuntimeException('Could not load the News custom fields.');
        }
        $values = [];
        foreach ($fields as $field) {
            if (array_key_exists($field['name'], $values)) {
                throw new \DomainException('Duplicate News custom field name. Cannot return a complete article.');
            }
            $values[$field['name']] = $field['value'];
        }
        $row['custom_fields'] = (object) $values;

        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;
        if ($this->getOption('output-json')->getValue()) $flags |= JSON_PRETTY_PRINT;
        echo json_encode($row, $flags) . "\n";
    }
}
