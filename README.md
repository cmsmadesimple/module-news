# News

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

## Permissions

- **Modify News** allows authors to create and edit articles.
- **Approve News** allows publication.
- **Delete News Articles** allows removal.
- **Modify Templates** controls layout editing.
- **Modify Site Preferences** controls global News preferences.
