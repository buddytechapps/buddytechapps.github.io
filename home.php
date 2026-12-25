<?php
if (!defined('SITE_ROOT')) { http_response_code(404); exit; }
$pageTitle = 'Apps, websites & software development | BuddyTech Apps';
$pageDescription = 'BuddyTech Apps is an independent software studio offering websites, Android development, maintenance and custom software alongside our own apps and games.';
$pageStyle = <<<'CSS'
<style>
/* Homepage: featured business website demonstrations */
.home-portfolio{padding:36px 0 48px;border-top:1px solid var(--line)}
.home-portfolio-grid{align-items:stretch}
.home-project.tile{padding:0;overflow:hidden;display:flex;flex-direction:column;min-width:0;background:linear-gradient(155deg,#141e34,#10182a);transition:border-color .2s}
.home-project:hover,.home-project:focus-within{border-color:#6561ab}
.home-project-preview{display:block;position:relative;flex:none;aspect-ratio:1512 / 801;margin:10px 10px 0;border:1px solid #41496a;border-radius:10px;overflow:hidden;background:#080d1b}
.home-project-preview:focus-visible{outline-offset:2px}
.home-project-preview img{position:absolute;inset:0;display:block;width:100%;height:100%;object-fit:contain}
.home-project-body{display:flex;flex-direction:column;align-items:flex-start;gap:10px;flex:1;padding:19px 21px 22px}
.home-project-body .home-project-type{font-size:.79rem;font-weight:650;color:var(--accent)}
.home-project-body h3{margin:0;letter-spacing:-.025em}
.home-project-body .btn{margin-top:auto;min-height:42px;padding:8px 15px}
.home-project-body>p:not(.home-project-type){margin-bottom:7px;flex:1}
.home-portfolio .section-note{font-size:.91rem}
.home-portfolio>.actions{margin-top:18px}
@media(max-width:580px){.home-portfolio{padding:30px 0 38px}.home-project-body{padding:17px 19px 20px}}

</style>
CSS;
require __DIR__ . '/includes/head.php';
?>
<a class="skip" href="#main">Skip to content</a>
<?php require __DIR__ . '/includes/header.php'; ?>
<main id="main" class="wrap page-content"><section class="hero"><div><p class="kicker">Independent software studio</p><h1>Apps, websites &amp;<br><span>digital solutions.</span></h1><p>We create practical Android apps and games, and help businesses build websites, mobile apps and custom software.</p><div class="actions"><a class="btn" href="/services/quote.html">Request a free quote</a><a class="btn secondary" href="#web-portfolio">View website demos</a><a class="detail-link" href="#apps">Explore our apps <span aria-hidden="true">→</span></a></div></div><div class="showcase" aria-label="Explore our featured apps"><a href="/pdf-master/index.html" aria-label="Explore PDF Master"><img src="/assets/catalog/pdf-master-screen.png" width="166" height="296" alt="PDF Master Google Play preview"></a><a href="/unravel/index.html" aria-label="Explore Unravel"><img src="/assets/catalog/unravel-screen.png" width="166" height="296" alt="Unravel Google Play preview"></a><a href="/cv-maker/index.html" aria-label="Explore CV Maker"><img src="/assets/catalog/cv-maker-screen.png" width="166" height="296" alt="CV Maker Google Play preview"></a></div></section><section class="service-hub-home" id="services"><div class="section-head"><h2>Software development services</h2><p>Build something new or improve the software your business already relies on.</p></div><div class="grid two"><article class="tile service-card"><h3>Website development</h3><p>Responsive business websites, landing pages and redesigns tailored to your goals, with a clear path from visiting to making an enquiry.</p><a class="detail-link" href="/services/website-development.html">Explore website development</a></article><article class="tile service-card"><h3>Android app development</h3><p>Native Android development, from new Kotlin applications to improvements for existing apps and Google Play release preparation.</p><a class="detail-link" href="/services/android-development.html">Explore android app development</a></article><article class="tile service-card"><h3>Website &amp; app maintenance</h3><p>Practical ongoing support for websites and Android apps, with a maintenance scope agreed around your technology and needs.</p><a class="detail-link" href="/services/maintenance.html">Explore website &amp; app maintenance</a></article><article class="tile service-card"><h3>Custom software &amp; automation</h3><p>Web applications, internal tools and workflow automation scoped to solve a specific business problem.</p><a class="detail-link" href="/services/custom-software.html">Explore custom software &amp; automation</a></article></div><div class="actions"><a class="btn" href="/services/index.html">Explore all services</a><a class="btn secondary" href="/services/portfolio.html">View our portfolio</a></div></section>
<section class="home-portfolio" id="web-portfolio" aria-labelledby="web-portfolio-title">
  <div class="section-head">
    <h2 id="web-portfolio-title">Featured website projects</h2>
    <p>Explore interactive business website concepts designed and built by BuddyTech.</p>
  </div>
  <div class="grid three home-portfolio-grid">
    <article class="tile home-project">
      <a class="home-project-preview" href="/services/demos/barbershop.html" aria-label="View The Good Cut live demo">
        <img src="/assets/demos/screenshots/barbershop.jpg" width="1512" height="801" loading="lazy" decoding="async" alt="The Good Cut website showing its dark editorial design and barbershop hero">
      </a>
      <div class="home-project-body">
        <p class="home-project-type">Barbershop</p>
        <h3>The Good Cut</h3>
        <p>A premium grooming website with service pricing and an interactive appointment preview.</p>
        <a class="btn secondary" href="/services/demos/barbershop.html" aria-label="Live demo: The Good Cut">Live demo <span aria-hidden="true">↗</span></a>
      </div>
    </article>
    <article class="tile home-project">
      <a class="home-project-preview" href="/services/demos/driving-school.html" aria-label="View First Mile Driving School live demo">
        <img src="/assets/demos/screenshots/driving-school.jpg" width="1512" height="801" loading="lazy" decoding="async" alt="First Mile Driving School website with green and white branding and a car photograph">
      </a>
      <div class="home-project-body">
        <p class="home-project-type">Driving school</p>
        <h3>First Mile Driving School</h3>
        <p>A driving school website with lesson packages and an enquiry preview.</p>
        <a class="btn secondary" href="/services/demos/driving-school.html" aria-label="Live demo: First Mile Driving School">Live demo <span aria-hidden="true">↗</span></a>
      </div>
    </article>
    <article class="tile home-project">
      <a class="home-project-preview" href="/services/demos/restaurant.html" aria-label="View Hearth &amp; Olive live demo">
        <img src="/assets/demos/screenshots/restaurant.jpg" width="1512" height="801" loading="lazy" decoding="async" alt="Hearth and Olive website with warm typography and a Mediterranean food hero">
      </a>
      <div class="home-project-body">
        <p class="home-project-type">Restaurant</p>
        <h3>Hearth &amp; Olive</h3>
        <p>A restaurant website with a filterable menu and a table reservation preview.</p>
        <a class="btn secondary" href="/services/demos/restaurant.html" aria-label="Live demo: Hearth &amp; Olive">Live demo <span aria-hidden="true">↗</span></a>
      </div>
    </article>
  </div>
  <p class="section-note">These are in-house concept websites for fictional businesses, not commissioned client projects.</p>
  <div class="actions">
    <a class="btn" href="/services/quote.html?service=website-development">Get a website like this</a>
    <a class="btn secondary" href="/services/portfolio.html">View full portfolio</a>
  </div>
</section>
<section id="apps" class="catalog"><div class="section-head"><div><h2>Find your next favourite app.</h2></div><p>A growing collection of useful tools, casual games and learning experiences.</p></div><div class="categories" aria-label="Browse by category"><a href="#productivity">Productivity</a><a href="#games">Games &amp; creativity</a><a href="#learning">Learning</a></div><section class="group" id="productivity"><div class="group-title"><h3>Productivity & tools</h3></div><div class="grid two"><article class="tile app-card"><div class="app-heading"><img class="appicon" src="/assets/catalog/pdf-master-icon.png" alt="" width="64" height="64"><div><h3>PDF Master</h3><span class="status">Available on Android</span></div></div><p>Edit, sign, scan and organise your PDF documents.</p><div class="actions"><a class="btn play" href="https://play.google.com/store/apps/details?id=com.buddy.pdf.master"><span class="play-mark" aria-hidden="true"></span>Google Play</a><a class="detail-link" href="/pdf-master/index.html" aria-label="Explore PDF Master">Explore <span aria-hidden="true">→</span></a></div></article><article class="tile app-card"><div class="app-heading"><img class="appicon" src="/assets/catalog/cv-maker-icon.png" alt="" width="64" height="64"><div><h3>CV Maker</h3><span class="status">Available on Android</span></div></div><p>Build a professional CV, tailor cover letters and export polished PDFs.</p><div class="actions"><a class="btn play" href="https://play.google.com/store/apps/details?id=com.simplyapps.resume"><span class="play-mark" aria-hidden="true"></span>Google Play</a><a class="detail-link" href="/cv-maker/index.html" aria-label="Explore CV Maker">Explore <span aria-hidden="true">→</span></a></div></article></div></section><section class="group" id="games"><div class="group-title"><h3>Games & creativity</h3></div><div class="grid three"><article class="tile app-card"><div class="app-heading"><img class="appicon" src="/assets/catalog/touchx-icon.png" alt="" width="64" height="64"><div><h3>TouchX</h3><span class="status">Available on Android</span></div></div><p>Put your speed, reflexes and accuracy to the test.</p><div class="actions"><a class="btn play" href="https://play.google.com/store/apps/details?id=com.buddy.touchx"><span class="play-mark" aria-hidden="true"></span>Google Play</a><a class="detail-link" href="/touchx/index.html" aria-label="Explore TouchX">Explore <span aria-hidden="true">→</span></a></div></article><article class="tile app-card"><div class="app-heading"><img class="appicon" src="/assets/catalog/unravel-icon.png" alt="" width="64" height="64"><div><h3>Unravel</h3><span class="status">Available on Android</span></div></div><p>Think ahead, find the right sequence and guide arrows out of the board.</p><div class="actions"><a class="btn play" href="https://play.google.com/store/apps/details?id=com.buddy.unravel"><span class="play-mark" aria-hidden="true"></span>Google Play</a><a class="detail-link" href="/unravel/index.html" aria-label="Explore Unravel">Explore <span aria-hidden="true">→</span></a></div></article><article class="tile app-card"><div class="app-heading"><img class="appicon" src="/assets/catalog/doodlejoy-icon.png" alt="" width="64" height="64"><div><h3>DoodleJoy</h3><span class="status">Available on Android</span></div></div><p>A colourful, ad-free space for children to draw, paint and create.</p><div class="actions"><a class="btn play" href="https://play.google.com/store/apps/details?id=com.buddy.doodlejoy"><span class="play-mark" aria-hidden="true"></span>Google Play</a><a class="detail-link" href="/doodlejoy/index.html" aria-label="Explore DoodleJoy">Explore <span aria-hidden="true">→</span></a></div></article><article class="tile app-card"><div class="app-heading"><img class="appicon" src="/assets/catalog/fruit-fusion.svg" alt="" width="64" height="64"><div><h3>Fruit Fusion</h3><span class="status">Available on Android</span></div></div><p>Merge matching fruits, create chain reactions and chase your best score.</p><div class="actions"><a class="btn play" href="https://play.google.com/store/apps/details?id=com.buddy.fruitfusion"><span class="play-mark" aria-hidden="true"></span>Google Play</a><a class="detail-link" href="/fruit-fusion/index.html" aria-label="Explore Fruit Fusion">Explore <span aria-hidden="true">→</span></a></div></article><article class="tile app-card"><div class="app-heading"><img class="appicon" src="/assets/catalog/brick-rush.svg" alt="" width="64" height="64"><div><h3>Brick Rush</h3><span class="status pending">In testing</span></div></div><p>Break bricks, conquer 500 levels and chase your high score.</p><div class="actions"><a class="detail-link" href="/brick-rush/index.html" aria-label="Explore Brick Rush">Explore <span aria-hidden="true">→</span></a></div></article></div></section><section class="group" id="learning"><div class="group-title"><h3>Learning</h3></div><div class="grid two"><article class="tile app-card"><div class="app-heading"><span class="appicon greenicon" aria-hidden="true">DR</span><div><h3>DriveReady UK</h3><span class="status pending">In development</span></div></div><p>Practise theory questions, take mock tests and track your learning.</p><div class="actions"><a class="detail-link" href="/driveready-uk/index.html" aria-label="Explore DriveReady UK">Explore <span aria-hidden="true">→</span></a></div></article></div></section></section><section class="features"><h2>Latest Android guides</h2><div class="grid two"><article class="tile"><h3><a href="/guides/extract-pdf-pages-android.html">How to extract specific pages from a PDF on Android</a></h3><p>Keep just the pages you need and check the new file before you share it.</p></article><article class="tile"><h3><a href="/guides/make-cv-on-android-pdf.html">How to make a CV on Android and save it as a PDF</a></h3><p>Build a readable CV, tailor it to a real job and export a PDF you can check.</p></article></div><p class="section-note"><a href="/guides/index.html">Browse all guides →</a></p></section><section class="features" id="gaming-news"><h2>Latest gaming news</h2><div class="grid two"><article class="tile"><p class="kicker">24 Dec 2026 · Deals</p><h3><a href="/blog/steam-winter-sale-2026-best-deals.html">Steam Winter Sale 2026: Five PC game deals worth checking before 4 January</a></h3><p>Five UK Steam deals, including two 90% discounts and Red Dead Redemption 2, with prices and official store links.</p><a class="detail-link" href="/blog/steam-winter-sale-2026-best-deals.html">Read the deal guide →</a></article><article class="tile"><p class="kicker">24 Dec 2026 · Fact-check</p><h3><a href="/blog/red-dead-redemption-3-rumours.html">Red Dead Redemption 3: Is Rockstar already working on RDR3?</a></h3><p>A former Rockstar developer thinks RDR3 could already be underway. We separate his prediction from confirmed news.</p><a class="detail-link" href="/blog/red-dead-redemption-3-rumours.html">Read the fact-check →</a></article><article class="tile"><p class="kicker">24 Dec 2026 · Fact-check</p><h3><a href="/blog/gta-6-new-chapters-january-2027.html">GTA 6 getting five new story chapters in January 2027?</a></h3><p>Find out what is confirmed and what remains a rumour about the alleged expansion.</p><a class="detail-link" href="/blog/gta-6-new-chapters-january-2027.html">Read the fact-check →</a></article></div><p class="section-note"><a href="/blog/index.html">Browse gaming news →</a></p></section><section class="studio-band"><div><h2>We're here to help.</h2><p>Have an idea, a question or feedback about one of our apps? We'd love to hear from you.</p></div><a class="btn" href="/contact.html">Contact our studio →</a></section></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
</body></html>
