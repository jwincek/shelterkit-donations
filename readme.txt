=== ShelterKit Donations ===
Contributors: jeromewincek
Tags: donations, memberships, memorials, animal-shelter, nonprofit
Requires at least: 6.9
Tested up to: 7.2
Stable tag: 4.6.1
Requires PHP: 8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Donations, memberships, and memorials for animal shelters, built on WooCommerce checkout — with campaigns, donor accounts, and recognition walls.

== Description ==

ShelterKit Donations gives an animal shelter (or any small nonprofit with similar needs) a complete contribution system on top of the WooCommerce checkout it may already use:

* **Donations** — allocation-based giving tiers (general fund, medical fund, etc.) plus "In Memoriam" tribute donations, all processed through standard WooCommerce checkout, so every payment gateway you already have keeps working.
* **Memberships** — tiered memberships for individuals and businesses, renewed each year or set not to expire, with renewal reminders, self-service cancellation, and an opt-out public recognition wall. Business members can submit a logo (admin-moderated) and appear in a rotating showcase.
* **Memorials** — a public memorial wall honoring people and pets, "in memory of" and "in honor of" dedications, visitor candle-lighting, and family notification emails.
* **Campaigns** — time-boxed donation or membership drives with goals, live progress bars, and campaign-filterable reporting.
* **Donor accounts** — donors see their giving history in My Account, manage contact details and memberships, control their public recognition, and print an itemized annual contribution statement for tax time.
* **Gifts received offline** — Quick Add enters donations, memberships and memorials that arrive by mail, in person or at an event, one or several at once, finding or creating each donor. No one is emailed unless you tick it.
* **Reporting & data tools** — an admin dashboard with campaign- and type-aware reports, year-end giving statements emailed to every donor at once, CSV import/export (Square's sales export included), and a full-backup ZIP export for pre-uninstall safety.

= Blocks =

Twelve blocks, all server-rendered with no build step: Donation Form, Membership Form, Memorial Form, Memorial Wall, Memorial Archive, Members Wall, Business Member Slideshow, Campaign Card, Campaign Progress, Contribution Tabs, Donor Dashboard, and Donor Stats. Interactive behavior (filters, candles, slideshows, live stats) uses the WordPress Interactivity API.

= Built on modern WordPress =

The plugin requires WordPress 6.9 because its operations are registered through the Abilities API with JSON Schema validation — every create/list/report operation is a discrete, schema-checked ability, which is also what makes the plugin's data layer scriptable and testable. It declares WooCommerce HPOS compatibility and honors donor anonymity everywhere names could appear.

= Part of ShelterKit =

ShelterKit is a family of plugins for animal shelters. **ShelterKit Pets** puts your adoptable animals on your own site; **ShelterKit Donations** handles contributions, memberships and memorials; a companion plugin covers events. Each one works on its own, and they share a single "Shelter Details" screen under Settings — your shelter's name, address, contact details, tax ID and brand color are entered once and used by whichever of them is installed. The family was originally built for and battle-tested on [vcpahumane.org](https://vcpahumane.org), the Venango County Humane Society, and is designed so any shelter can use it.

= Privacy =

Donor data lives in your WordPress database as private custom post types; nothing is sent to third-party services. Donors can be anonymous, members can opt out of public recognition, and CSV exports are hardened against spreadsheet formula injection. Uninstall preserves data by default (an explicit opt-in deletes it).

== Installation ==

1. Install and activate **WooCommerce** (9.0 or newer) — ShelterKit Donations processes contributions through WooCommerce checkout.
2. Install and activate **ShelterKit Donations**. On activation it creates four WooCommerce products: General Donations, In Memoriam Donations, Individual Memberships, and Business Memberships.
3. Visit **ShelterKit Donations → Settings** to configure allocations, membership tiers, and donor levels.
4. Add the Donation Form, Membership Form, or Memorial Form block (or the all-in-one Contribution Tabs block) to a page.

== Frequently Asked Questions ==

= Does it require WooCommerce? =

Yes, for taking payments — contributions go through the standard WooCommerce checkout, so every gateway, tax, and email setting you already have applies. Admin data management works without WooCommerce active, but the contribution forms need it.

= Why WordPress 6.9+? =

The plugin's operations are built on the Abilities API introduced in WordPress 6.9. There is no fallback for older versions.

= Is this only for the shelter it was built for? =

No. It was originally built for the Venango County Humane Society (vcpahumane.org), but every label, allocation, tier, and species list is configurable, and nothing is hard-coded to one organization.

= Where is donor data stored, and can donors stay anonymous? =

Everything is stored locally as private custom post types (donations, donors, memberships; memorials are public). Donors can give anonymously, and members can opt out of the public Members Wall from their own account.

= Can I add gifts taken at an event, or sales from Square or another point-of-sale system? =

Yes. For a few, use Quick Add on the Donations list. For many, use ShelterKit Donations → Import / Export → Import Donations with a CSV file. Only the amount and the date are required:

* A row without an email address is matched to a donor by name.
* A row with no name either, such as cash from a donation jar, is filed under the shared Anonymous donor.
* Each sale's ID from the point-of-sale system goes in a `transaction_id` column. Importing the same export again then skips the gifts already imported.

For Square, use Import Donations from Square with Square's Item Detail export (Reports → Item sales → Export → Item Detail CSV), unchanged:

* Items in your donation category are donations, and so are items or variations named after one of your funds, such as "Medical Care", which go to that fund. Other donations go to the General Fund.
* Amounts typed in at the register count as donations when you check the box for them.
* Merchandise and other sales, and refunds, are left out. The preview says how many.
* Each gift gets the customer's name, or the shared Anonymous donor, and Square's Transaction ID, so importing overlapping exports adds each sale once.
* A campaign name adds every gift in the file to that campaign, such as the event they were taken at.

= How do I send donors their year-end giving statements? =

Use Send Year-End Statements on the Donors list. Choose the year, and the screen says how many donors gave that year, how many already have their statement and how many have no email address. Then send. The statements go out in the background through WooCommerce's scheduler, a few at a time, so you can leave the page.

Each donor is sent one statement for a year, so sending again later reaches only donors who don't have theirs yet, such as a new donor whose gift was entered late. To send a donor theirs again, for example after adding a gift they made that year, use Send Statement on that donor's row. Donors can also print their own from My Account.

= Can I set a smallest or largest gift? =

Yes. Under Settings → General, Gift Amounts has a Minimum Gift, $10 unless you change it, and a Maximum Gift, $100,000 unless you change it. They apply to every donation and memorial gift made online, and are checked again at checkout. A form can set a narrower range of its own in its block settings, but not a wider one. Memberships cost their level's price, and gifts you record yourself can be any amount.

= Why do paid gifts stay at Processing in WooCommerce? =

WooCommerce holds a paid order at Processing until someone has shipped it, and it treats gifts the same way. Turn on Complete Paid Gift Orders under Settings → General and a paid order of only gifts and memberships is marked Completed at once. It is already on if you started with a version that has it. An order that also has something to ship, or asks for a card to be sent to a family, still waits at Processing. Gifts are recorded either way.

Donors then get WooCommerce's "Completed order" email instead of "Processing order". Check its wording under WooCommerce → Settings → Emails. Orders already at Processing are not changed.

= When are membership renewal reminders sent? =

Each member gets one reminder, 30 days before their membership ends unless you change it under Settings. If a day is missed because no one visited the site, the next day's run catches up. Members who have already renewed, cancelled or turned reminders off aren't sent one.

Members turn reminders off in My Account → My Memberships, or with the link at the end of each reminder, which works without an account. You can send one yourself with Send Renewal Reminder on the Memberships list.

= What happens when a member renews early? =

They keep the time they have left. A membership bought before the member's current one of the same type ends is a renewal: it starts the day after the current one ends and runs a year from then, at the level bought. The member is sent a thank-you for renewing rather than the welcome. A renewal counts on the day it was paid, in reports and on the year-end giving statement. A membership bought after the last one has ended starts the day it's paid.

= Can memberships last until they are cancelled? =

Yes. Under Settings → General, set Membership Length to Doesn't expire. New memberships then stay current until they are cancelled, and no renewal reminders are sent for them. If a member buys another membership, the newer one replaces the earlier one, so the Members Wall lists them once.

Memberships already recorded keep their end dates. The General tab says how many current memberships still end on a date and offers to make them not expire too.

= Why does my staging site say automatic emails are paused? =

Renewal reminders and year-end statements sent to everyone go out on their own, so a copy of your site, such as a staging site or a restored backup, would email your members too. The plugin records your live site's address and sends these emails only from there, and also holds them on any site WordPress calls local, development or staging. Receipts, and emails you send yourself, still go.

If your site has moved to a new address, press "This is the live site" in the notice. Reminders still due go out at the next daily run, and a paused statement send carries on.

= How are memorial candles counted? =

A logged-in visitor's candles belong to their account. Visitors who aren't logged in can light one candle per memorial per internet connection, so clearing cookies can't raise a count. People who share a connection, such as a household or an office, share that candle.

If your site sits behind a proxy or CDN that WordPress can't see past, every visitor seems to share one connection. Ask your host to pass visitors' addresses through, or use the `starter_shelter_client_ip` filter. The Activity Log reads visitors' addresses the same way.

= Does uninstalling delete my data? =

No — uninstall preserves all data by default. Deletion is an explicit opt-in, and the admin tools include a full-backup CSV ZIP export you can take first.

Even when you opt in, the WooCommerce products the plugin created (and their images) are left in place, because your past orders refer to them. Delete them from Products if you no longer need them.

== Screenshots ==

1. The donation form. Donors choose an amount and the fund it goes to, and can add a dedication or give anonymously; checkout runs through WooCommerce.
2. The memorial wall. Tributes to people and pets, searchable and filtered by type, dedication and year, with candles visitors light.
3. Members grouped by tier, with business supporters' logos and a slideshow of them. Members can leave the wall from their own account.
4. Campaign cards. Each drive shows its goal, progress, deadline and a button to give or join.
5. A donor's own dashboard: lifetime giving, membership and renewal date, and recent gifts.
6. Reports. Totals, a donation trend and a breakdown by fund, for any period or campaign, with a CSV export.
7. Quick Add, for donations, memberships and memorials that arrive by mail, in person or at an event, one or several at once. Here, a check from a donor on file and the cash from a donation jar. No one is emailed unless you tick it.
8. Every record keeps its history: here, a memorial bought at checkout, the family emailed, then the tribute edited.
9. Funds, membership tiers, pet species and donor levels are settings, not code, so the plugin fits your shelter.
10. Export any record type as CSV, or download a full backup before uninstalling.
11. A day of Square sales at an event, imported from Square's own export. Gifts go to the fund their item is named after; merchandise and other sales are left out, and importing the same days again adds nothing.

== Changelog ==

= 4.6.1 =
* Fixed: with Complete Paid Gift Orders on, a paid order whose gift couldn't be recorded, such as a memorial with no name, was still marked Completed. It now waits at Processing, with a note saying why.

= 4.6.0 =
* New: a Minimum Gift ($10 to start) and a Maximum Gift ($100,000) for donations and memorial gifts, under Settings → General. Gifts under $10 are refused until you lower the minimum, also on forms and links set up for less.
* Security: the server now checks both limits when a gift is added to the cart, and again at checkout. The forms checked their minimum only in the browser, so a request made without the form could give any amount from $1.
* Forms leave out preset amounts they would refuse.
* New: Complete Paid Gift Orders, under Settings → General, marks a paid order of only gifts and memberships Completed instead of leaving it at Processing. It is off on sites that already have the plugin, because donors then get WooCommerce's "Completed order" email.
* For developers: the `starter_shelter_max_donation_amount` filter now covers the forms as well as add-to-cart links.

= 4.5.0 =
* Campaign Card, Campaign Progress, Memorial Wall and Members Wall have a heading level setting, and their titles are now H2 by default instead of H3, so the page outline no longer skips a level. Set a block placed under an H2 section heading to H3.
* The Donation, Membership and Memorial Forms, the Memorial Wall and the Business Slideshow arrive looking as they will once their scripts run: the default amount, level and dedication chosen, the first slide shown, and Add to Cart unavailable until a gift is ready.
* The Business Slideshow's Pause button pauses on the first press. Keyboard focus stops the slides until the visitor presses Play, and with reduced motion they start paused.
* The Memorial Form keeps its Default Values after a gift. The Memorial Wall says "No memorials found." after a search, keeps keyboard focus when filters are cleared, and searching for "&" no longer changes the names.
* Accessibility: names for the Memorial Wall's search box and filters, Campaign Card's progress bar, and the Logo Moderation screen's checkboxes and Bulk Actions. The Reject Logo dialog is a modal that keeps keyboard focus, and the logo checkboxes are bigger.

= 4.4.0 =
* The blocks share one accent with ShelterKit Pets: your Brand color, or without one, your theme's button colors instead of green. Text on the accent is black or white, whichever reads.
* Greys, borders, status colors and text in the accent follow your theme, and stay readable on dark styles and classic themes. So do Campaign Card, Campaign Progress and the My Account donor screens.
* Shelter Details 1.8.0: social media profiles for the Social Icons block, a Site Health check for your contact details, and optional structured data for search engines.
* For developers: `Starter_Shelter\Helpers\block_color()` and `brand_color()` are deprecated. Use `ShelterKit_Profile::block_color()` and `brand_color()`.

= 4.3.0 =
* Shelter Details has moved to Settings → Shelter Details. It used to sit under the Donations menu, or under Pets on a site with ShelterKit Pets too, and could move between them as either plugin updated. Old links lead to the new place.
* New Brand color in Shelter Details. The Donation, Membership and Memorial Forms and the Memorial Wall use it for buttons, selected options and highlights, unless a block has its own Accent under Styles. With neither set, they look as before.
* Paragraphs, headings and buttons can show the shelter's name, address, phone, email, website or Tax ID, and follow Shelter Details when it changes. Three new patterns in a "Shelter" category use them: contact details, contact buttons, and a copyright line with the Tax ID.

= 4.2.2 =
* After an update, the forms, the Memorial Wall and Donor Stats keep working for visitors who had been to the site before. Their browsers could pair a new script with an old copy of the plugin's shared scripts, and the block did nothing. Purge any page cache after updating.
* Campaign Progress counts a membership drive in members ("9 joined of 50 goal"), and is styled again. Campaign figures no longer depend on a campaign's two IDs matching.
* The editor has controls for four settings that had none: Campaign Progress's bar color, the Membership Form's default level, the Memorial Form's maximum gift and an icon for each Contribution Tabs tab. The Membership Form no longer offers a Comparison Table layout, which made its editor preview fail.
* The Membership Form's Cards layout draws cards with Show Benefits List off. A form set to Cards with the benefits off looked like the Simple List, and now shows cards.
* Amounts are in the store's currency throughout, including the forms' preset amounts and the Membership Form's prices, which also lost their cents. Counts use the site language's separators.
* Translated sites show the scripts' text in their own language, with every plural form the language has. Product Sync Checker's messages can be translated.
* Memorial candles: a lit candle stays lit after a reload, a logged-in visitor's candles are saved to their account, and a click the server refuses is put back. Two people on one internet connection no longer put out each other's candles.
* New: the `starter_shelter_client_ip` filter, so that behind a proxy or CDN each visitor lights their own candles.
* Blocks no longer restyle each other. The Memorial Form's amount picker, Donor Stats' icons and the forms' fields are styled as intended.
* The gift forms' buttons no longer read "Processing…" before they're used, and Campaign Card's editor preview works with a donation drive chosen.

= 4.2.1 =
* Security: a crafted link could put any product in the shop, or any membership level, in the cart at a price of the visitor's choosing. Only a donation or memorial gift now takes its amount from the donor; a membership costs its level's price, and every other product keeps its own.
* Tested up to WordPress 7.2.
* The Import / Export and Legacy Order Sync screens can be translated.
* Every PHP file refuses to run when requested directly.
* Upgrading from Shelter Donations 2.x or ShelterKit Donations 3.0: install 3.2.1 first. 4.2.1 no longer recognises such a site and pauses there: it would find none of the site's data and create its WooCommerce products again.

= 4.2.0 =
* Renewal reminders are sent. A membership bought at checkout never got one. So that members aren't all emailed at once, those whose memberships end less than 30 days after updating aren't reminded.
* A member who renews early keeps the time they had left: the renewal starts when the current membership ends, and the new Membership Renewed email thanks them.
* Fixed: every membership bought through the form was recorded at the first level, whatever level was paid for. Data Tools → Order Records lists those recorded at the wrong level and corrects them.
* Membership levels are called by the names set under Settings → Data, not their slugs.
* A trashed or deleted order's gifts stop counting. For orders trashed or deleted before updating, use Data Tools → Order Records.
* Gift forms on a page served from a cache, such as LiteSpeed Cache, kept failing with "Could not add to cart." once the page was a day old. They now work.
* New: memberships that don't expire, under Settings → General → Membership Length.
* New: Quick Add for donations and memberships, as for memorials.
* New: Send Year-End Statements emails every donor who gave in a year their statement. Send Statement sends the year that has ended, and a statement with a donation in it no longer fails.
* New: Import Donations from Square reads Square's sales export as it is, and the donation import takes other point-of-sale exports.
* Imports skip rows already imported, list every row they couldn't import with the reason, and keep an imported membership's dates.
* Members can turn renewal reminders off, in My Account or from the reminder.
* Renewal reminders and statements to everyone wait on a copy of the site, such as a staging site or a restored backup.
* Membership and campaign end dates follow the site's time zone, so a membership no longer shows as Expired the evening before its last day.
* The Donor Dashboard's Recent Gifts lists memberships and memorial gifts, each with what it was for.
* My Memberships no longer has an "Automatic renewal" switch: nothing read it.

= 4.1.0 =
* The Contribution Tabs, Donation Form, Membership Form and Memorial Form blocks keep their look on WordPress 7.2, which would have added a border and padding to them.
* Typography → Size now sizes the whole block, headings, amounts and buttons included, in the Campaign Card, Campaign Progress, Donation Form, Members Wall, Membership Form, Memorial Form and Memorial Wall blocks.
* The Donation, Membership and Memorial Forms and the Memorial Wall no longer offer a Block spacing control that did nothing.
* New: an Accent color for the Donation, Membership and Memorial Forms and the Memorial Wall, under Styles → Accent.
* The Campaign Card and Campaign Progress blocks accept only a hex color for the progress bar.

= 4.0.1 =
* Apostrophes no longer vanish from plain-text emails.
* Searching the Memorial Wall for a name with an apostrophe finds it.
* Output is escaped where it is printed, and public page parameters are read in one place, as WordPress.org's review asks.

= 4.0.0 =
* Upgrading from Shelter Donations 2.x or ShelterKit Donations 3.0: install 3.2.1 first. 4.0 no longer moves data stored under the old names; on such a site it stays paused and says so.
* Uninstalling with "Delete all data on uninstall" now removes every option the plugin stored. Options added since 3.1 used to stay behind.
* Every translatable message reaches translators with its own note, including 30 that lost theirs to a change in WP-CLI 3.
* A batched CSV import keeps its upload in a closed folder of its own, and an import left unfinished is cleaned up after a day.
* The "donation products need to be created" notice appears only on the Dashboard, the Plugins screen and the plugin's own screens.
* The admin scripts and the candle cookie use the plugin's full prefix. Code that read the old `sd` names needs the new ones.

= 3.2.1 =
* Security: visitors could read the details of donors, the families named in memorials, and gifts — on the Memorial Wall page and through the public and REST APIs. The public now sees a memorial's tribute and nothing else. Update now, then purge any page cache.
* Security: an Editor could change or delete any record over the REST API, and block bindings gave any record's fields to anyone who can write a post.
* Ready for WordPress 7.2: on 7.2 the donation, memorial and membership forms showed every hidden section and never disabled their submit buttons, and the Memorial Wall's search highlight and the business slideshow stopped.

= 3.2.0 =
* New: Quick Add enters one memorial or several from the Memorials list, finding or creating each donor, with an optional confirmation email.
* The donation form has an optional Dedication line, and the memorial form asks for a pet's species. Both now reach your records on WooCommerce's block checkout, which never showed the old checkout fields.
* Fixed: a family the donor asked to be told was never emailed, at checkout or by Notify Family, though the memorial was marked notified. Updating re-offers those memorials.
* Fixed: on a site not set to UTC, dates showed hours early, or a day early, and saving a donation in the editor moved its date back each time. Times already moved can't be recovered.
* Fixed: every memorial was created twice, emailing the donor twice and counting twice towards their lifetime giving. Run Data Tools → Recalculate after updating.
* Fixed: saving one Settings tab reset the others, and several settings did nothing. Three switches that never worked are turned back on, and a notice names them.
* Fixed: several Campaign Cards or Donor Stats blocks on one page all showed the last one's figures; the Donor Dashboard's "View All Gifts" link was a dead link.
* The activity log records admin tools, settings and edits, shows each record's history, and keeps entries for as long as you choose. Donors are covered by WordPress's personal data export and erasure.

= 3.1.0 =
* Refunds and cancellations now reach your records. A gift refunded in full is marked Refunded and leaves every total, the donor's lifetime giving and their annual statement. A gift refunded in part counts for what you kept.
* Every paid order line now becomes exactly one record. Fixed: Legacy Order Sync merged an order's second line into its first, and emailed donors about gifts made long ago. Data Tools → Order Records repairs earlier merges.
* Fixed: sites upgraded from 2.x stopped recording donations and memorials after 3.0.0.
* Fixed: gifts to most funds were rejected when their order was processed.
* Fixed: no block could be inserted on a fresh install, and on classic themes the forms, walls and dashboard did nothing.
* Fixed: the forms never showed their confirmation, the Donor Dashboard never got past "Loading", Campaign Progress lost its figures, and Donor Statistics never refreshed.
* Amounts follow your store's currency settings everywhere.
* Fixed: the activity log missed most events, and Export Selected and Data Tools → Reset Sync Flags did nothing.
* Stored data moves from the `sd_` prefix to `skdon_` on the first request after updating. Existing installs: read migration-scripts/MIGRATION-skdon-prefix.md first.

= 3.0.0 =
* Renamed to **ShelterKit Donations**, joining ShelterKit Pets in the ShelterKit family. Your data is unaffected — donations, donors, memberships, memorials, settings and every placed block carry over untouched.
* New shared **Shelter Details** screen holding your shelter's name, address, contact details and tax ID. Enter them once; every ShelterKit plugin you install reads the same record.
* Fixed: the emailed annual contribution statement printed the literal text "[EIN Number]" instead of your tax ID. It read a setting that nothing ever saved, so no configuration could correct it. The printed receipt was unaffected, which is why the two disagreed.
* Fixed: the annual statement's letterhead took its address from your WooCommerce store settings — the address goods ship from, which matches the shelter only by coincidence. It now uses the Shelter Details address, falling back to the store address when that is blank.
* A statement for a shelter with no tax ID recorded now omits the line entirely rather than printing a placeholder.
* Your shelter's name, address, phone and tax ID are now entered once, on Shelter Details, instead of also having their own fields under Settings. Anything you had already filled in is carried across for you.
* Fixed: the admin screens still said "Shelter Donations" after the rename — the menu, page titles and the dashboard widget now all read ShelterKit Donations. The WooCommerce product keeps its existing name so your order history stays intact.

= 2.0.1 =
* Fixed a WordPress 6.7+ "translation loading triggered too early" notice on admin pages: meta-box configuration (which translates field labels) is now built lazily after the `init` action instead of at `plugins_loaded`.

= 2.0.0 =
* Renamed the plugin's public identity to `shelter-donations` (formerly "Starter Shelter Donations") for the first WordPress.org release.
* Breaking for existing installs: the plugin folder, main file, text domain, and block namespace changed. Follow `migration-scripts/MIGRATION-2.0.0.md` from the GitHub repository when upgrading a pre-2.0.0 site.
* No data changes: all content, settings, donors, and WooCommerce products are preserved.

= 1.2.0 =
* Printable annual contribution statement (tax receipt) in My Account.
* Self-service donor contact details, membership auto-renew/cancel, and public-recognition opt-out.
* New Members Wall and Business Member Slideshow blocks; memorial Dedication filter.
* Full-backup CSV ZIP export, uninstall.php with preserve-by-default retention, HPOS compatibility declaration.

Full changelog: https://github.com/jwincek/shelterkit-donations/blob/main/CHANGELOG.md

== Upgrade Notice ==

= 4.6.1 =
Update before turning on Complete Paid Gift Orders: a paid order whose gift couldn't be recorded now waits at Processing instead of being marked Completed.

= 4.6.0 =
Online donations and memorial gifts under $10 are now refused, also on forms set up for less. To take smaller gifts, lower Minimum Gift under Settings → General after updating. The server now checks the limits, not only the browser. Purge your page cache after updating.

= 4.5.0 =
Campaign Card, Campaign Progress, Memorial Wall and Members Wall titles are now H2 by default instead of H3; set any under an H2 section heading to H3. Forms and the Memorial Wall arrive ready before their scripts run. Purge your page cache after updating.

= 4.4.0 =
Without a Brand color, buttons and highlights take your theme's button colors instead of green; set one under Settings → Shelter Details to choose your own. Text and fields are easier to read, also on dark styles. Purge your page cache after updating.

= 4.3.0 =
Shelter Details moves to Settings → Shelter Details, and old links lead there. New: a Brand color for the forms and the Memorial Wall, and Shelter patterns that show your shelter's contact details anywhere on the site.

= 4.2.2 =
Purge any page cache after updating: pages cached before the update load the new scripts without what they need, and the plugin's forms and other interactive blocks on them stop working until it's purged. A Membership Form set to Cards with the benefits off now shows cards.

= 4.2.1 =
Security release: fixes a flaw that let a crafted link change the price of a cart item. Update promptly. From Shelter Donations 2.x or ShelterKit Donations 3.0, install 3.2.1 first.

= 4.2.0 =
Renewal reminders start going out, though not to members whose memberships end less than 30 days after updating. Afterwards, open Data Tools → Order Records to stop trashed or deleted orders' gifts counting and to correct membership levels, then purge any page cache.

= 4.1.0 =
Update before WordPress 7.2: it keeps the Contribution Tabs and the Donation, Membership and Memorial Forms from gaining a border and padding.

= 4.0.1 =
Fixes apostrophes in plain-text emails and Memorial Wall searches for names with an apostrophe.

= 4.0.0 =
Major release. From Shelter Donations 2.x or ShelterKit Donations 3.0, install 3.2.1 first: 4.0 no longer moves data stored under the old names. From 3.1 or later, update as usual, then purge any page cache.

= 3.2.1 =
Security release, also needed for WordPress 7.2: visitors could read donors' and families' contact details and gifts. Update now, then purge any page cache. From 2.x, first read MIGRATION-skdon-prefix.md in the GitHub repository.

= 3.2.0 =
Fixes family emails, dates on sites not set to UTC, and double-counted memorials. From 2.x, first read https://github.com/jwincek/shelterkit-donations/blob/v3.2.1/migration-scripts/MIGRATION-skdon-prefix.md. Then run Data Tools → Recalculate and check Settings → General.

= 3.1.0 =
Moves stored data to new names on the first request, and makes refunds count. Back up first. From 2.x, follow MIGRATION-skdon-prefix.md in the GitHub repository; afterwards, run Data Tools → Order Records.

= 3.0.0 =
Renamed to ShelterKit Donations. Your data carries over and placed blocks keep working. Fixes an emailed annual statement that printed [EIN Number] instead of your tax ID: re-enter it under Shelter Details after upgrading. Existing installs: see MIGRATION-3.0.0.md in the GitHub repository.

= 2.0.0 =
Breaking rename release (folder, main file, text domain, block namespace). Existing pre-2.0.0 installs must follow the migration guide in the GitHub repository; fresh installs are unaffected.
