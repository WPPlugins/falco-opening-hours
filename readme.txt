=== Falco Opening Hours ===
Contributors: falcolab
Tags: opening hours, business hours, open now, store hours, schema
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Opening hours with "Open now", holidays and special days, more locations and Google structured data. Ready in one minute, all free.

== Description ==

Falco Opening Hours shows your hours and tells visitors, right now, if you are open: "Open now · until 19:00", "Closes in 20 min", "Closed · Opens tomorrow at 09:00".

A short guide opens when you activate it: choose the hours that look like yours (shop, office, continuous, restaurant), write the name of your business, and a page with your hours is created for you.

= Everything you need =

* Up to 4 time slots per day, closed days, open 24 hours, slots after midnight (19:00 - 02:00).
* "Copy Monday to all working days".
* Holidays and special days: closures for a day or a period, extra openings with their own hours, a note for visitors ("Summer holidays"). One click adds the national holidays of the year.
* The status is calculated in the visitor's browser in the time zone of your site, so it is always right, even with page cache.
* Styles: table of the week with today highlighted, one line with today, or only the "Open now" badge (perfect in the header).
* Optional bar at the top of every page on closed special days.
* More locations, each with its own hours.
* Google structured data (OpeningHoursSpecification) with name, kind of business, phone and address, on the home page and on the pages with the hours.
* Live preview while you edit.
* Block (also in widget areas) and shortcode `[falco_hours]`, `[falco_hours style="status"]`.
* Days and times in the language of the site. No jQuery, no external requests.
* Copy all locations to another site with one file.
* English, Italian, French, Spanish, German.

= Free and complete =

Every feature is free. There is no "Pro" version. No account needed.

== Installation ==

1. Install and activate the plugin.
2. Follow the guide: choose your kind of hours and write your business name.
3. Change days, times and holidays in the plugin page.

== Frequently Asked Questions ==

= The status is wrong by one hour =

Check the time zone in Settings > General: the plugin uses it. Choose a city (for example Rome) instead of "UTC+1", so summer time is handled automatically.

= Can I show only "Open now" in the header? =

Yes: `[falco_hours style="status"]` or the block with the style "Only Open now".

== External services ==

The plugin does not contact any external service.

== Privacy ==

No personal data is collected and nothing is sent to other services. If a visitor closes the closure bar, the browser tab remembers it (session storage) until it is closed.

== Screenshots ==

1. Week, holidays and live preview.
2. The hours on a phone with "Open now".
3. The guide.

== Changelog ==

= 1.0.3 =
* Tested with WordPress 7.2.

= 1.0.2 =
* Deleting the plugin on a network of sites removes its data from every site.
* Settings are loaded together with the other WordPress options: one database query less on every page.

= 1.0.1 =
* A place code that does not exist shows nothing. "Add a special day" proposes today also after midnight. Safer data for Google.
* Import settings: every value is now checked like in the settings form.
* Removed the "Falco Network" card: it will come back only when it really works.

= 1.0.0 =
* First version.
