# Jobiba Careers for WordPress and WooCommerce

A free plugin that connects a WordPress or WooCommerce site to the company's employer account on
[Jobiba](https://jobiba.com), a job site. One plugin serves both: WooCommerce is itself a WordPress plugin.

![The Board template of the careers page, with a search box and filters](media/banner-1544x500.png)

## What it does

- **A careers page on your own site.** Add the block "Jobiba Careers" or the shortcode `[jobiba_careers]` to any
  page. It lists your open jobs on Jobiba in one of five templates: Board, Cards, By place, Spotlight or Classic
  list. A job title opens the job's text on your site. The Apply button opens the job on Jobiba, where people
  apply.
- **Your site's look.** Every template uses your theme's own fonts. Choose your brand colour for the buttons and
  marks, or leave it empty to keep your theme's colours, and choose soft, round or square corners. From 5 jobs a
  template shows a search box, and from 4 jobs it shows filters by place and by job type where the jobs differ in
  them. They only hide jobs that are already on the page.
- **Job posting from WordPress.** Write a job under "Jobiba" in your dashboard and press Publish. The job is sent to
  your Jobiba account. Switching it to Draft, or moving it to the bin, closes it on Jobiba.
- **WooCommerce.** The same plugin. It declares itself compatible with High-Performance Order Storage and the
  block-based cart and checkout, and one setting lets shop managers post and close jobs (off unless you tick it).
  It reads and changes no order, product, customer or checkout.

## Pictures

The pictures show a made-up bakery's site with sample jobs.

| Board | Cards |
| --- | --- |
| ![The Board template](media/screenshot-1.png) | ![The Cards template](media/screenshot-2.png) |

| By place | Spotlight, in a chosen colour |
| --- | --- |
| ![The By place template](media/screenshot-3.png) | ![The Spotlight template in a chosen colour](media/screenshot-4.png) |

| One job, with its Apply button | Posting a job from WordPress |
| --- | --- |
| ![One job on the site with its Apply button](media/screenshot-5.png) | ![Posting a job from the WordPress dashboard](media/screenshot-6.png) |

![The settings: the five templates, the colour and the corners](media/screenshot-7.png)

## What to know first

- You need a Jobiba employer account and its API key. The account is free to open. Jobiba's own rules decide what a
  job costs: an account holds a number of free open jobs, and more are a paid post or a paid plan on jobiba.com.
  Nothing is sold inside the plugin.
- A person at Jobiba reads each new job before it goes live. Until then the job shows as "With Jobiba for review"
  in your dashboard and is not on the careers page.
- People apply on Jobiba, and you read applications in your Jobiba account. No applicant's name, contact details, CV
  or answers are sent to your site. The jobs list in WordPress shows how many applications a job has, and no more.
- Your site keeps its own copy of the list of jobs for 15 minutes (you can set 5 to 60), so a new or closed job can
  take that long to show.
- A job opened on your site is marked "noindex" for search engines, because the job's own page is on Jobiba. Your
  careers page itself is a normal page of your site.
- The plugin adds no link or credit to Jobiba on your site unless you switch that on in its settings. The Apply
  buttons always go to Jobiba.
- The templates load nothing from another site: no fonts, images or scripts.
- To use another template on one page, set it on the block, or write `[jobiba_careers layout="cards"]`. The keys
  are `board`, `cards`, `places`, `spotlight` and `classic`.

## Install

1. Download the plugin from its page on Jobiba: https://jobiba.com/marketplace/wordpress
   (the file itself: https://jobiba.com/downloads/jobiba-careers.zip).
2. In your WordPress admin open Plugins, Add New, Upload Plugin, choose the file, then install and activate it.
3. In your Jobiba employer account open "API access" (https://jobiba.com/employer/dashboard/api-key) and make an
   API key.
4. In WordPress open Jobiba, Settings, paste the key and save. The screen says which company it is connected to.
5. Press "Create a careers page", or add the block or the shortcode to a page of your own and choose that page in
   the settings.
6. To post a job, open Jobiba, Post a job.

The plugin is not in the WordPress.org plugin directory yet.

You can keep the key out of the database: put `define( 'JOBIBA_CAREERS_API_KEY', 'your key' );` in `wp-config.php`.

## Requirements

WordPress 6.3 or later and PHP 7.4 or later. It was run on WordPress 7.2 with WooCommerce 11.4 and PHP 8.3. It uses
only syntax that PHP 7.4 has, but it has not been run on PHP 7.4 itself.

## What the plugin sends, and where

The plugin talks to one service, Jobiba, at `https://jobiba.com/api/v1/`, from your site's server:

| When | What is sent |
| --- | --- |
| The careers page or a job is viewed and your site's copy is older than the time you set | A request for your account's open jobs, or for one job's text. It carries your API key and the plugin's name and version (not your site's address), and nothing about the visitor. |
| You publish or update a job in WordPress | That job's title, text, place of work, job type, level and pay, with your API key. |
| A published job is switched to Draft, moved to the bin or deleted | A request to close that job. |
| You open the jobs list in your dashboard or press "Check the connection" | A request for what became of the jobs you sent and how many applications each has. A count comes back, never a person's details. |

A visitor's browser sends nothing to Jobiba from your pages. When a visitor presses Apply, their browser opens the
job on jobiba.com in a new tab; from then on Jobiba's [terms of use](https://jobiba.com/terms) and
[privacy policy](https://jobiba.com/privacy) apply.

## Files

| Path | What it is |
| --- | --- |
| `jobiba-careers.php` | The plugin's main file: its header, constants and start-up. |
| `includes/` | The code: the one place that calls Jobiba, the site's copies of the jobs, the careers page, job posting, the settings, the WooCommerce part. |
| `blocks/careers/` | The block "Jobiba Careers". |
| `assets/` | The careers page's style (all five templates) and its small search and filter script, and the admin style. |
| `readme.txt` | The plugin's readme in WordPress's own format. |
| `uninstall.php` | What is removed when the plugin is deleted. It closes nothing on Jobiba. |
| `media/` | The pictures on this page, and the icon and banner for the plugin's page in the WordPress.org directory. They are not part of the plugin. |

Plain PHP, CSS and JavaScript: no build step and no dependencies. To work on it, clone this repository into
`wp-content/plugins/jobiba-careers`.

## About this repository

The plugin is written in Jobiba's main code base and published here from it, so the two never differ. Found a
fault, or miss something? Open an issue here or write to info@jobiba.com. A pull request is read as a proposal: the
change is made in the main code base and then published here.

## Licence

GPL-2.0-or-later. The full text is in `LICENSE`.
