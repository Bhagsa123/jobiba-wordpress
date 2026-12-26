=== Jobiba Careers ===
Contributors: jobiba
Tags: careers, jobs, job board, recruitment, woocommerce
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A careers page for your site in five ready-made templates, with your open jobs on Jobiba. Post jobs from WordPress; people apply on Jobiba.

== Description ==

Jobiba Careers connects your WordPress or WooCommerce site to your employer account on [Jobiba](https://jobiba.com), a job site.

It does two things:

* **A careers page on your own site.** Add the block "Jobiba Careers" (or the shortcode `[jobiba_careers]`) to any page. It lists your open jobs on Jobiba in one of five templates: Board, Cards, By place, Spotlight or Classic list. A job title opens the job's text on your site; the Apply button opens the job on Jobiba, where people apply.
* **Your site's look.** Every template uses your theme's own fonts. Choose your brand colour for the buttons and marks, or leave it empty to keep your theme's colours, and choose soft, round or square corners. From 5 jobs a template shows a search box, and from 4 jobs it shows filters by place and by job type where the jobs differ in them.
* **Job posting from WordPress.** Write a job under "Jobiba" in your dashboard and press Publish. The job is sent to your Jobiba account. Switching it to Draft, or moving it to the bin, closes it on Jobiba.

What to know before you install it:

* You need a Jobiba employer account and its API key. The account is free to open. Jobiba's own rules decide what a job costs: an account holds a number of free open jobs, and more are a paid post or a paid plan on jobiba.com. Nothing is sold inside this plugin.
* A person at Jobiba reads each new job before it goes live. Until then the job shows as "With Jobiba for review" in your dashboard and is not on the careers page.
* People apply on Jobiba, and you read applications in your Jobiba account. No applicant's name, contact details, CV or answers are sent to your site.
* Your site keeps its own copy of the list of jobs for 15 minutes (you can set 5 to 60), so a new or closed job can take that long to show.
* A job opened on your site (`?jobiba_job=...`) is marked "noindex" for search engines, because the job's own page is on Jobiba. Your careers page itself is a normal page of your site.
* The plugin adds no link or credit to Jobiba on your site unless you switch that on in its settings. The Apply buttons always go to Jobiba.
* The templates load nothing from another site: no fonts, images or scripts. The search box and the filters only hide jobs that are already on the page; they send nothing anywhere.

= WooCommerce =

On a WooCommerce store this is the same plugin. It reads and changes no order, product, customer or checkout, and it declares itself compatible with High-Performance Order Storage and the block-based cart and checkout. In the settings you can allow shop managers to post and close jobs; it is off unless you tick it.

== External services ==

This plugin connects to Jobiba (https://jobiba.com), the service it is made for. It does not work without it.

It sends requests from your site's server to `https://jobiba.com/api/v1/` in these cases:

* **When the careers page or a job is viewed** and your site's copy is older than the time you set: it asks Jobiba for your account's open jobs, or for one job's text. The request carries your account's API key and the plugin's own name and version (not your site's address). It carries nothing about the visitor.
* **When you publish or update a job in WordPress:** it sends that job's title, text, place of work, job type, level and pay, with your API key.
* **When a published job is switched to Draft, moved to the bin or deleted:** it asks Jobiba to close that job.
* **When you open the list of jobs in your dashboard or press "Check the connection":** it asks Jobiba what became of the jobs you sent (open, with Jobiba for review, not approved, closed) and how many applications each has. It receives a count, never a person's details.

A visitor's browser sends nothing to Jobiba from your pages. When a visitor presses Apply, their browser opens the job on jobiba.com in a new tab; from then on Jobiba's own terms and privacy policy apply.

Jobiba is provided by Jobiba AI Labs: [terms of use](https://jobiba.com/terms), [privacy policy](https://jobiba.com/privacy).

== Installation ==

1. Install and activate the plugin.
2. In your Jobiba employer account, open "API access" (https://jobiba.com/employer/dashboard/api-key) and make an API key.
3. In WordPress, open Jobiba → Settings, paste the key and save. The screen says which company it is connected to.
4. Press "Create a careers page", or add the block "Jobiba Careers" (or the shortcode `[jobiba_careers]`) to a page of your own and choose that page in the settings.
5. To post a job, open Jobiba → Post a job.

You can keep the key out of the database: put `define( 'JOBIBA_CAREERS_API_KEY', 'your key' );` in `wp-config.php`.

== Frequently Asked Questions ==

= Does it cost anything? =

The plugin is free. What a job costs is decided by Jobiba, on jobiba.com: an account holds a number of free open jobs, and more are a paid post or a paid plan there. When Jobiba does not take a job, the plugin shows Jobiba's own sentence that says why, and keeps the job here as a draft.

= Why is my new job not on the careers page? =

A person at Jobiba reads each new job before it goes live. The careers page lists a job once it is open on Jobiba, and your site keeps its copy of the list for a few minutes. "Refresh the jobs now" in the settings reads the list again at once.

= Where do people apply, and where do I see applications? =

On Jobiba. The Apply button opens the job on jobiba.com in a new tab. You read applications in your Jobiba employer account; the jobs list in WordPress shows how many each job has.

= Can I show the jobs somewhere else, such as the home page? =

Yes. Use the block or `[jobiba_careers limit="5" search="no"]` anywhere. A job title then opens on the careers page you chose in the settings. With `details="jobiba"` a job title opens the job on Jobiba instead.

= Can I change how the careers page looks? =

Yes. In Jobiba → Settings choose one of five templates: Board (a panel with your numbers and the search, then one wide card for each job), Cards (a grid of cards), By place (the jobs grouped under the place each one is in), Spotlight (your newest job in a large panel) or Classic list (a plain list that takes everything from your theme). You can also choose a colour and the shape of the corners. A block or a shortcode can use another template in one place: `[jobiba_careers layout="cards"]` (the names are `board`, `cards`, `places`, `spotlight` and `classic`).

= Does a job have its own page on my site for search engines? =

No. A job opened on your site is a view of your careers page and is marked "noindex", because the job's own page, with its job data for search engines, is on Jobiba.

= What happens to my jobs if I delete the plugin? =

Deleting the plugin removes its settings, the API key and the jobs written in WordPress from your site. It does not close your jobs on Jobiba: close them first, in WordPress or in your Jobiba account.

= Does it work with page caching plugins? =

Yes. The careers page is ordinary page content. If a caching plugin keeps the page longer than the time set in the plugin, a new or closed job shows when that cache is next refreshed.

== Screenshots ==

1. The Board template: a panel with your numbers, the search box and the filters, then one card for each job.
2. The Cards template.
3. The By place template: the jobs grouped under the place each one is in.
4. The Spotlight template in a chosen colour: your newest job in a large panel.
5. One job on the careers page, with the Apply button.
6. Posting a job from WordPress.
7. The settings, with the five templates, the colour and the corners.

== Changelog ==

= 1.1.0 =
* Five templates for the careers page: Board, Cards, By place, Spotlight and Classic list. Choose one in Jobiba → Settings, in the block, or with `layout="cards"` in the shortcode.
* A colour of your own for the buttons and marks, and soft, round or square corners.
* Filters by place and by job type beside the search box, and a styled view of one job with the Apply button at the top and at the foot.
* After this update the careers page uses the Board template. To keep the earlier look, choose "Classic list" in Jobiba → Settings.

= 1.0.1 =
* The settings screen checks each form's security token in the same place where it reads the form. Nothing works differently.

= 1.0.0 =
* First version: the careers page (block and shortcode), job posting, closing, and the WooCommerce compatibility declarations.

== Upgrade Notice ==

= 1.1.0 =
New templates for the careers page. After the update the page uses the Board template; choose "Classic list" in the settings to keep the earlier look.

= 1.0.1 =
A small tidy-up of the settings screen's code. Nothing works differently.

= 1.0.0 =
First version.
