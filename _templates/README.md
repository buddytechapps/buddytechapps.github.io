# Publishing static Guides articles

Copy `guide-article.html` into `guides/<slug>.html`; replace every double-brace placeholder with accurate, HTML-escaped content. Use a unique lowercase hyphenated slug. Retain the shared CSS, analytics consent, navigation and footer. Use one H1, descriptive H2 headings and original article content. Keep existing URLs and canonical metadata on updates. Add actual relevant app/store links where appropriate, and link to related guides.

Add a card within `#guide-grid` in `guides/index.html` using this pattern (replace placeholders and escape HTML):

```html
<article class="tile guide-card" data-category="{{CATEGORY}}">
  <div class="guide-card-topic"><img src="../assets/catalog/{{EXISTING_APP_ICON}}" width="54" height="54" alt=""><p>{{CATEGORY}}</p></div>
  <h3><a href="{{SLUG}}.html">{{TITLE}}</a></h3>
  <p>{{DESCRIPTION}}</p>
  <a class="detail-link" href="{{SLUG}}.html" aria-label="Read guide: {{TITLE}}">Read guide <span aria-hidden="true">→</span></a>
</article>
```

For general guides, omit the image if no suitable existing asset is available. Categories populate automatically from the cards. Add new canonical URL to sitemap.xml; keep existing entries. Check the title, description, canonical, article and card links and responsive layout, then submit a branch for review.

This is a static GitHub Pages authoring template, not a template for an independently hosted CMS.
