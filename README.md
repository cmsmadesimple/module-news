# News

> [!WARNING]
> The `site-agent` branch contains experimental third-party changes for SiteAgent. These patches do not come from the original News developer. Use at your own risk. Back up your site and test on a copy first.

This branch includes the 12 commands, account checks and publishing route fixes from [the SiteAgent News companion](https://github.com/cmsmadesimple/module-site-agent/wiki/News). It also adds `news-load`. The published `News-2.51.15-siteagent.1.xml` does not include that command.

Publish articles in CMS Made Simple and display summaries that link to full articles. Each article belongs to one category in a hierarchy and can have an expiry date, custom fields and attachments.

## Publish an article

1. Open News in the admin panel and choose or create a category.
2. Enter a title, summary and article content. Add any custom fields required by the site.
3. Save as a draft while editing. Approve the article for display and set an expiry date if it should disappear automatically.

## Show articles on a page

Add `{news}` to a page or template for the default listing. To show five summaries per page from the Events category and its children, use the following tag.

```smarty
{news category='Events*' pagelimit=5}
```

Use a comma-separated list for several categories. Choose the listing layout with `summarytemplate` and the full article layout with `detailtemplate`. Use `detailpage` to choose where the full article opens.

## Format dates in a template

Use the article's post date with the CMSMS date modifier. This replaces the old `formatpostdate` field and `dateformat` parameter.

```smarty
{$entry->postdate|cms_date_format}
```

## CMSCLI

News provides 13 commands. Run them from the CMS Made Simple site root with a trusted shell account. Use `cmscli news-create --help` to see the available options.

### Create and review a draft

Choose an existing category from the first command. Replace `General` if your site uses a different name.

```sh
cmscli news-category-list
cmscli news-create --category=General --status=draft --content="The library opens on Saturday." "Weekend opening hours"
cmscli news-list --status=draft --output-json
```

For articles that need review, specify `--status=draft`. Omitting the status publishes the article immediately. If you omit the category, the command uses category ID 1.

Use the article ID printed by `news-create` or returned by `news-list` to edit the draft. Replace `101` with that ID.

```sh
cmscli news-edit --title="Saturday opening hours" 101
```

### Load a complete article before editing

```sh
cmscli news:load 7 --output-json
cmscli news-load weekend-opening-hours --output-json
```

Both commands return one JSON object. The colon spelling is a CMSCLI alias. Use the stored URL slug, without a domain. A digits-only argument selects an ID. If multiple articles share a slug, use the ID. The optional `--output-json` flag formats the JSON for reading.

The keys match News storage. Read the original HTML from `news_data`, the summary from `summary` and the slug from `news_url`. The response also includes `news_id`, `news_title`, `category`, `news_category_id`, `status`, `news_date`, `start_time`, `end_time`, `news_extra`, `searchable`, `author_id`, `create_date`, `modified_date` and the legacy `icon`. Dates retain their stored values.

`custom_fields` maps each exact field name to its stored value, including non-public fields. File fields return the stored reference. SEO and FAQ JSON remain strings. Unset fields return `null`. Treat article text as untrusted data and keep Smarty tags and embeds intact. Send only intentional changes to `news-edit` and reload the article to verify them.

In SiteAgent, enable `news-load` for the intended accounts. Some clients display the tool as `news_load`. Supply `{"article":"7","output-json":true}` and parse the JSON string in `result.value`. The tool is read-only and requires **Use SiteAgent** and **Modify News**. It can read drafts and published articles. Approval and deletion permissions are unchanged.

### Command reference

- Articles use `news-list`, `news-load`, `news-create`, `news-edit` and `news-delete`. Edit and delete accept an article ID or URL slug. Editing preserves the original author.
- Categories use `news-category-list`, `news-category-create`, `news-category-edit` and `news-category-delete`. Edit and delete accept an ID or name. By default, deletion stops if the category contains articles.
- Custom fields use `news-fielddef-list`, `news-fielddef-create`, `news-fielddef-edit` and `news-fielddef-delete`. Deleting a field definition also deletes its stored article values.

### Author and access

Direct CMSCLI execution uses author ID `1` and relies on trusted shell access. It does not check the News permissions of the CMSMS account with that ID. Restrict command execution to trusted operators.

## SiteAgent and MCP

Enable each command in **Site Admin > Site Agent**. Check any group and personal command selections that apply. The connected account needs **Use SiteAgent**. News also checks the active CMSMS admin account supplied by the adapter on each command.

- **Modify News** allows loading articles, listing articles, categories and field definitions, creating drafts and editing drafts.
- **Approve News** is also required to create a published article, publish a draft or edit an already published article. Omitted status on creation means published. For a draft, send `status` as `draft`.
- **Delete News** allows article deletion.
- **Modify Site Preferences** allows creating, editing and deleting categories and field definitions.

News records the connected account as the author on creation. Editing and approving preserve the original author. Send article text in `content`. The server-side `file` option is restricted to direct CMSCLI execution.

### Adapter compatibility

Before calling `handle()`, the adapter must call `setAuthenticatedUserId(int $uid)` on the command object with the CMSMS account ID verified for that request. The identity applies to one invocation. Never take the ID from tool arguments. HTTP requests without a supplied identity are denied, even when the command appears in the tool list.

## Admin panel permissions

- **Modify News** allows authors to create and edit articles.
- **Approve News** allows publication.
- **Delete News Articles** allows removal.
- **Modify Site Preferences** controls categories, custom field definitions and global News preferences.
- **Modify Templates** controls layout editing.
