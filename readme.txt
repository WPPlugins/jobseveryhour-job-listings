=== JobsEveryHour Job Listings ===
Contributors: jobseveryhour
Tags: jobs, job board, job listings, careers, recruitment
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Live job listings for any site: 750,000+ open jobs from employers' own career pages. Job board block, shortcode, widget and Elementor. Free, no key.

== Description ==

**Add a live job board to your site in a minute.** Pick a keyword and a place, and your page shows real, open jobs that update every hour, with no job posts to write and nothing to maintain.

The jobs come from [Jobs Every Hour](https://jobseveryhour.com/), a free US job board that reads over 750,000 open jobs straight from employers' own career pages (through their hiring systems such as Greenhouse, Lever and Ashby, plus USAJOBS). Every job links to its page on Jobs Every Hour, where the apply button leads to the employer's own posting, so your visitors never land on an expired ad or a reposted scam.

= Who it is for =

* **Career blogs and job-search sites**: a "Find a job" page with a search form, filters and pages.
* **College and university career pages**: internships and entry-level jobs for your students, refreshed every hour.
* **Local news and community sites**: "Jobs near you" for your city or state.
* **Niche communities**: nursing, teaching, trucking, Python, remote work or any keyword your readers care about.
* **Company sites**: every open job of one employer, straight from its career page.
* **WP Job Manager sites**: fill your existing job board with fresh listings once a day (optional).

= Features =

* **Four layouts**: list, cards (one to three columns), table and a compact list for sidebars. They take your theme's fonts and colors and look right on light and dark themes.
* **Gutenberg block** with simple controls, six ready-made variations (Remote Jobs, Job Search, Internships, Local Jobs, Entry-Level Jobs, Latest Jobs) and six block patterns for whole sections.
* **Shortcode** for any editor or page builder: `[jobseveryhour q="nurse" location="Texas" count="10" layout="cards"]`.
* **Elementor widget** with the same options.
* **Classic widget** for sidebars and footers.
* **Search form** for visitors (keyword, place, remote only) answered by your own server: no third-party scripts. Your server passes the typed search on to the Jobs Every Hour API (see "External services").
* **Filters**: remote only, jobs that list a salary, entry-level titles, posted in the last 1, 3, 7, 14 or 30 days, one company, one job category.
* **Pages**: previous/next links or a "Load more" button that also works without JavaScript.
* **What each job shows**: title, company, location, a remote badge, the salary when the employer publishes one, and when it was posted.
* **A "See all jobs" link** under each list to the same search on Jobs Every Hour, with the full count (you can turn it off).
* **Settings page** with a live preview, a ready shortcode to copy and a "Test connection" button.
* **Fast**: one cached request per list, refreshed in the background; zero JavaScript on your pages unless you turn on "Load more".
* **Private**: no cookies, no tracking, no requests from your visitors' browsers to other sites.
* **Accessible**: real lists and tables, labelled form fields, keyboard focus styles, screen-reader text for new-tab links.
* **Ready for translation** and RTL.

= How it stays fast and never breaks a page =

Your server reads each list from the Jobs Every Hour API and keeps it (one hour by default, at least an hour). When the copy gets old, visitors still see it at once while WordPress refreshes it in the background. If the API cannot be reached, the last copy keeps showing; if there has never been a copy, the list shows a short, friendly note instead of an error. Requests time out after a few seconds and are limited per minute, so a burst of visitor searches cannot slow your site.

= No structured data on purpose =

The plugin does not add JobPosting structured data (schema.org). The same jobs appear on the employer's site and on Jobs Every Hour, and search engines treat repeated job markup on other sites as spam. Your pages stay safe.

= Optional: WP Job Manager import =

If [WP Job Manager](https://wordpress.org/plugins/wp-job-manager/) is active, **Job Listings → Import jobs** lets you save up to five searches. Once a day their jobs are added as job listings: title, company, location, salary, remote, and a short summary (not the full description, so your site does not carry duplicate content). The "Apply" button of each listing opens the job's page on Jobs Every Hour, which links to the employer. Listings whose job leaves your searches are marked expired automatically. The import is off until you turn it on.

== External services ==

This plugin shows jobs from the **Jobs Every Hour API**, a free public service run by Jobs Every Hour (https://jobseveryhour.com/). Without it the plugin has nothing to show.

**What is sent and when.** Your WordPress server (never your visitors' browsers) sends a request to `https://jobseveryhour.com/api/search` or to a feed under `https://jobseveryhour.com/api/v1/`:

* when a page with a job list is viewed and there is no fresh cached copy of that list (by default at most once an hour per list);
* when a visitor uses the job search form or the "Load more" button of a list;
* when you preview a list in the block editor, in Elementor or on the settings screen, or press "Test connection";
* once a day, only if you turn on the WP Job Manager import.

Each request contains search words, a place, the remote filter and a page number. For a list you set up, these are the settings you chose. When a visitor uses the job search form, they are the words and the place the visitor typed: whatever a visitor types in the form is passed on to the API as the search. The request also carries a User-Agent header with the plugin version and your site's address (WordPress sends its address with every outgoing request), and, like any web request, it reveals your server's IP address.

Nothing else about your visitors is sent: not their IP address, cookies, browser details or any account data. Visitors only reach jobseveryhour.com themselves when they click a job or the "See all jobs" link.

* Terms of use: https://jobseveryhour.com/terms/
* Privacy policy: https://jobseveryhour.com/privacy/
* API documentation: https://jobseveryhour.com/api/

== Installation ==

1. In your dashboard go to **Plugins → Add New**, search for "JobsEveryHour Job Listings", then **Install Now** and **Activate**.
2. Optional: open **Settings → Job Listings** to set a default keyword, place and layout, and check the live preview.
3. Add jobs to a page in any of these ways:
   * Block editor: add the **Job Listings** block (or a pattern from the **Job listings** category) and choose keywords, place and layout in the sidebar.
   * Elementor: drag the **Job Listings** widget onto the page.
   * Sidebars: **Appearance → Widgets → Job Listings**.
   * Anywhere else: the shortcode `[jobseveryhour]`.

= Shortcode options =

* `q` – keywords, e.g. `q="registered nurse"`
* `location` – city, state or country, e.g. `location="Austin, TX"`; `location="remote"` shows remote jobs
* `remote` – `1` for remote jobs only
* `count` – number of jobs, 1 to 50 (default 10)
* `layout` – `list`, `cards`, `table` or `compact`
* `columns` – 1 to 3, for cards
* `search` – `1` adds the search form
* `pagination` – `links` or `loadmore`
* `salary` – `1` for jobs that list a salary
* `entry` – `1` for entry-level jobs (no senior titles)
* `days` – posted in the last `1`, `3`, `7`, `14` or `30` days
* `category` – `healthcare`, `engineering`, `education`, `retail`, `finance` and other categories of the site
* `company` – every open job of one employer, e.g. `company="Stripe"`
* `sort` – `newest` (default) or `relevance`
* `see_all` – `0` hides the "See all jobs" link

Example: `[jobseveryhour q="teacher" location="Florida" layout="table" count="15" search="1" pagination="links"]`

== Frequently Asked Questions ==

= Is it really free? Do I need an API key or an account? =

Yes, it is free, and there is no key, sign-up or account. The Jobs Every Hour API is public and free for personal and commercial sites; it asks that you link to the jobs (every job in the list does) and read each list at most once an hour (the plugin does that for you).

= Where do the jobs come from, and are they real? =

From the career pages of more than 25,000 employers, read through their own hiring systems around the clock, and from USAJOBS for US federal jobs. Each job links to its page on Jobs Every Hour, which links to the employer's own posting, and listings are re-checked against the employer's site around the clock, so closed jobs drop out.

= Will it slow down my site? =

No. Lists are cached on your server and refreshed in the background, so visitors do not wait for the API. The stylesheet is only loaded on pages with a list, and there is no JavaScript at all unless you turn on the "Load more" button (a few lines that talk only to your own site).

= Can I show only jobs in my city, remote jobs, or one company's jobs? =

Yes. Use the Location field (a city, state or country), the "Remote jobs only" switch, or the "Only one company" field. You can add filters for salary, entry-level titles and posting date, or let visitors search with the form.

= Does it use cookies or track my visitors? Is it GDPR-friendly? =

The plugin sets no cookies, adds no tracking and does not load anything from other sites in your visitors' browsers. Only your server talks to the API. It sends the search words and place of your lists and, when a visitor uses the search form, the words and place that visitor typed. It never sends a visitor's IP address, cookies or other personal data. See "External services" above for the details.

= Does it work with my theme and with dark themes? =

The lists take your theme's fonts, text and link colors, and their lines and tints are mixed from the text color, so they fit light and dark themes alike. It is tested with Twenty Twenty-Five and Twenty Twenty-Four, including their dark styles. Developers can override the `--jehjl-*` CSS variables, such as `--jehjl-accent`.

= Can I hide the "See all jobs" link or show a credit? =

The "See all jobs" link opens the same search on Jobs Every Hour with every result; turn it off in **Settings → Job Listings** or with `see_all="0"`. A small "Jobs by Jobs Every Hour" credit is off by default and only appears if you switch it on.

= Does it add JobPosting schema for Google Jobs? =

No, on purpose. The same jobs already carry structured data on the employer's site and on Jobs Every Hour; copying it to other sites is treated as spam by search engines.

= What happens when Jobs Every Hour cannot be reached? =

Visitors keep seeing the last list your server saved. If no list was ever saved, they see a short note instead of jobs, and editors see the reason.

= Does the WP Job Manager import copy full job descriptions? =

No. It saves the title, company, location, salary and a short summary under 300 characters, and the application link points to the job's page on Jobs Every Hour. This keeps your site free of duplicate content.

== Screenshots ==

1. A "Find a job" page: the search form and job cards in three columns (Twenty Twenty-Five).
2. The list layout with salaries and posting dates, on a computer and on a phone.
3. The table layout for local jobs, with pay for every job.
4. Remote jobs as cards on a dark theme (Twenty Twenty-Five, Evening style).
5. The Job Listings block and its settings in the block editor.
6. Settings → Job Listings with the live preview and the shortcode helper.

== Changelog ==

= 1.0.0 =
* First release: block with variations and patterns, shortcode, classic widget and Elementor widget; list, cards, table and compact layouts; search form, filters, pages and "Load more"; settings with live preview and connection test; cached, background-refreshed requests; optional WP Job Manager import.

== Upgrade Notice ==

= 1.0.0 =
First release.
