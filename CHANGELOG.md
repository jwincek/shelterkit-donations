# Changelog

All notable changes to Shelter Donations (formerly Starter Shelter Donations) will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed
- **The cart and checkout no longer list a gift's fund, membership level or
  honoree type twice.** WooCommerce lists the product option the donor chose,
  and the plugin added a line saying the same. The plugin's line now appears
  only when the option doesn't match the choice, such as a fund whose
  variation was deleted. (#205)
- Two tests of the annual statement no longer fail early in the year. They
  dated this year's gift a fixed day, 7 February or 2 January, and a gift
  dated after today is scheduled rather than published, so it didn't count.
  They date it today now. The translation template's copyright line also
  moves to 2027, which CI compares.

## [4.6.1] - 2026-12-29

### Fixed
- **A paid order with a gift that couldn't be recorded no longer completes by
  itself.** With Complete Paid Gift Orders on, an order whose gift failed to
  be recorded, such as a memorial with no name, still went to Completed, where
  nobody would look for it. It now waits at Processing, with a note saying
  why. An order staff complete by hand stays completed.

## [4.6.0] - 2026-12-29

### Added
- **Site-wide limits on online gifts.** Settings → General has a new Gift
  Amounts section with a Minimum Gift ($10 to start) and a Maximum Gift
  ($100,000). They cover donations and memorial gifts. A form's own Minimum
  and Maximum Amount can be stricter but not looser, and a form no longer
  shows preset amounts it would refuse. Memberships, Quick Add and imports are
  not affected.
- **Paid gift orders can complete by themselves.** Settings → General has a
  new Complete Paid Gift Orders setting. With it on, a paid order of only gifts
  and memberships goes straight to Completed instead of stopping at
  Processing. An order with something to ship, or a card to send a memorial's
  family, still waits at Processing. Donors then get WooCommerce's "Completed
  order" email in place of "Processing order". It is on for new sites and off
  for sites that already have the plugin.

### Changed
- **Gifts under $10 are refused until the Minimum Gift is lowered.** A form
  set to take less, or an `?add-to-cart=ID&sd_amount=5` link, worked before.
- **The `starter_shelter_max_donation_amount` filter now covers the forms
  too.** It used to apply only to add-to-cart links. It is given the Maximum
  Gift setting.

### Security
- **The server now checks the minimum gift.** The forms checked their minimum
  only in the donor's browser, so a request made without the form could give
  any amount from $1, which is what bots testing stolen cards look for. The
  form's request also had no maximum. Both limits are now checked when a gift
  is added to the cart, by the form or by a link, and again at the cart and
  checkout.

## [4.5.0] - 2026-12-25

### Fixed
- **Business Slideshow arrives on its first slide.** Until its script ran,
  no dot was marked, the play button had no label or icon, and Tab reached
  the links on every slide. WordPress's server pass removed what the
  template printed for them, because they were bound to values only the
  script had. The server now works out the same values. A slideshow with
  autoplay off also arrives labelled "Play" instead of "Pause". (#172)
- **Business Slideshow's Pause button pauses on the first press.**
  Pointing at the slideshow, or tabbing into it, already paused it and
  switched the button to "Play", so the press meant to pause it started it
  again; a tap on a touchscreen seemed to do nothing. The pointer now
  holds the slides without changing the button. As the ARIA carousel
  pattern asks, keyboard focus arriving stops them until the visitor
  presses Play, the label alone says what the button does (it no longer
  has `aria-pressed`), and with reduced motion the slides start paused.
  (#176)
- **The Donation Form arrives with its default amount chosen.** Until its
  script ran, no amount button showed as chosen, and Add to Cart looked
  ready to press even when the form couldn't take a gift, such as with no
  donation product set up. The template now prints the form's starting
  state. WordPress's server pass can now work out every value the Donation
  Form, Campaign Progress and Donor Dashboard bind to, so they join the
  blocks it processes without it removing anything they print. (#172)
- **The Membership Form arrives as it will look once its script runs.**
  Until then, a business form showed the individual name field's label,
  placeholder and help, the business section stayed hidden, a form with a
  default level showed it unchosen and no summary, and the family note
  never showed for the family level. Add to Cart could also look ready
  with no level chosen. The template now prints the form's starting state,
  and the form joins the blocks WordPress's server pass processes. (#172)
- **The Memorial Form arrives as it will look once its script runs.**
  Until then, neither the dedication ("In Memory Of" or "In Honor Of") nor
  the honoree type showed as chosen, a form set to honor a pet asked for a
  "Person's Name", and Add to Cart looked ready before the honoree was
  named. The template now prints the form's starting state, and the form
  joins the blocks WordPress's server pass processes. (#172)
- **The Memorial Wall's Load More button no longer says "Loading…" too.**
  Until the script ran, the button showed both "Load More" and "Loading…",
  and the line under it ("Showing 12 of 30 items") was empty. The Previous
  and Next links now work without JavaScript for a search with "&" in it,
  and say they're unavailable when there's no such page. The wall joins
  the blocks WordPress's server pass processes, which works out its count,
  controls and pagination as the script does. (#172)
- **Four blocks' headings no longer skip a level.** Campaign Card,
  Campaign Progress, Memorial Wall and Members Wall always printed their
  titles as H3, so under a page title the outline jumped from H1 to H3.
  Each now has a heading level setting, H2 to H6, and defaults to H2, as
  ShelterKit Pets' listing does. A block placed under an H2 section
  heading should be set to H3. (#173)
- **The Reject Logo dialog handles keyboard focus.** It's now a modal
  dialog, so screen readers announce it by its heading, Tab stays inside
  it, and Escape closes it. Its reason and notes fields have labels.
  Closing it returns focus to the Reject button. After Approve or Reject,
  focus moves to the next logo's first button, or to the "no logos"
  message after the last one, instead of the top of the page. That
  message now matches the list: an emptied Rejected list no longer says
  "No logos pending review". (#174)
- **A failed Approve puts back the button's own label.** It showed an
  English "Approve", with an icon the Rejected list's button never had.
- **Reject Logo can't be sent twice.** A second click while the first
  was sending rejected the logo again.
- **The Memorial Wall's loading overlay stays inside the wall.** While a
  filter loaded, it painted over a theme's open menu dropdown and a
  sticky header. (#174)
- **The Memorial Form remembers its Default Values after a gift.** A form
  set to start on In Honor Of or Pet went back to In Memory Of and Person
  once a gift went into the cart, and on Reset, so a second gift needed
  both choosing again. (#181)
- **The Memorial Wall says "No memorials found." after a search on the
  page.** A search or filter that found nothing showed only "0 memorials":
  the message, and its Clear Filters link, were printed only when the page
  loaded with no memorials. Both are now always printed, and show and hide
  with the results. Clear Filters clears the wall in place when the script
  runs, and still loads the unfiltered wall without it. The message also
  moved out of the list of memorials, which may hold only memorials (the
  accessibility checker flagged its link there); it looks the same. (#183)
- **The Memorial Wall's Clear controls keep keyboard focus in the wall.**
  Both hide once nothing is filtered, and focus went with them to the top
  of the page. It now goes to the search box, or the first filter, once
  the results are in. (#183)
- **Searching the Memorial Wall for "&" no longer changes the names.**
  The highlighting matched the search inside the HTML escaping it had just
  added, so "Rosie & Max" showed as "Rosie &amp; Max"; a search for "amp",
  "lt" or "gt" could do the same. A name already on the page could gain
  another "amp;" with each highlight, and clearing the search didn't put
  it back until the page was reloaded. The highlights are now built from
  the plain text, and the tribute and donor name are fixed the same way.
  (#184)
- **Campaign Card's progress bar is named after its campaign.** A screen
  reader announced an unnamed progress bar, and the progress bar role was
  on the inner fill, which has no width at 0% and grows while the script
  animates it. The role and its values are now on the full bar, as in
  Campaign Progress, and the bar is named by the card's campaign heading,
  so each card on a page announces its own. (#187)
- **The Memorial Wall's cards are list items HTML allows.** Each card was
  an `<article>` with the list item role, which HTML doesn't allow, so the
  accessibility checker reported every card. They're now `<div>`s, both
  as the page loads and as the script adds them. Browsers already treated
  them as list items, so screen readers get the same list, and the wall
  looks the same. (#188)
- **The Memorial Wall's search box and filter dropdowns have names.** The
  type and year dropdowns had no label, so a screen reader announced only
  the chosen option, such as "All Types". They're now "Filter by type" and
  "Filter by year", next to the existing "Filter by dedication". The
  search box, named only by its placeholder, which disappears once someone
  types, is now "Search tributes". (#189)
- **The Logo Moderation screen's checkboxes and Bulk Actions have names.**
  Each card's checkbox had no label, so a screen reader announced only
  "checkbox", with no way to tell which logo it selects; it's now named
  after the business, such as "Select Corner Bakery". The Bulk Actions
  dropdown is labelled "Select bulk action", as in WordPress's own lists.
  The checkbox is also bigger: WordPress's 16px checkbox sat over the
  thumbnail's link, below the 24px minimum target size, so a near miss
  opened the logo. It's now 25px, in a white square that also toggles it.
  The script's handler for "select all" checkboxes the screen never
  printed is gone. (#191)

### Added
- **JavaScript tests** for the blocks' scripts, on Node's own test runner
  (`npm run test:js`), with a CI job on Node 20 and the newest LTS. (#176)

### Changed
- **Every interactive block now gets WordPress's server pass.** Contribution
  Tabs was the last left out, because its tabs showed which one is chosen
  through a value only its script had. The server now works that out too,
  so the tabs and the forms in them are processed together, and nothing
  they print changes. A test fails if a block joins the pass with a value
  the server can't work out. (#172)

## [4.4.0] - 2026-12-23

### Added
- Settings → Shelter Details has a "Social media" section for nine services.
  Core's Social Icons block can link to them, and a "Shelter social links"
  pattern shows an icon for each one filled in
  (jwincek/shelterkit-profile#10).
- A Site Health check for the shelter's contact details, and a Shelter
  Details section in Site Health → Info listing which details are filled in,
  never what they hold (jwincek/shelterkit-profile#15).
- Optional `AnimalShelter` structured data, which tells search engines the
  site is an animal shelter, with its name, address and phone. It is off
  until switched on under Settings → Shelter Details
  (jwincek/shelterkit-profile#13).
- The address and phone on one line for any paragraph, heading or button,
  from Shelter Details' block bindings (jwincek/shelterkit-profile#14).

### Changed
- The blocks share one accent with every ShelterKit block. Shelter Details
  1.6.0 prints it on every page and in the editor: the Brand color, or with
  none, the theme's own button colors (jwincek/shelterkit-profile#12). The
  forms and the Memorial Wall no longer write the Brand color into each
  block's style; a block's own Accent still wins inside it. The Contribution
  Tabs, Donor Dashboard, Members Wall, Business Slideshow and the My Account
  sub-menu use the shared accent too, in place of the theme's "primary" color.
- Without a Brand color the blocks change color on a theme with a
  `theme.json`: buttons, selected options and highlights take its button
  colors instead of its "primary" color or each block's own green, blue or
  rose. On Twenty Twenty-Five and Twenty Twenty-Four that is near-black, on
  Twenty Twenty-Three lime with black text, on Ipsum dark grey. A classic
  theme, where Shelter Details prints no accent, gets one blue in every block,
  the WordPress admin blue `#2271b1` that ShelterKit Pets also uses, even if
  its palette has a "primary" color (#139).
- The blocks' greys, borders and panels come from the theme's text color
  instead of theme colors that only some themes define (#139). A new shared
  stylesheet, `blocks/shared/tokens.css`, defines them once as shares of the
  text color, the way Twenty Twenty-Five and Ipsum define their own. Secondary
  text is 90% of it, hairlines 20%, field edges 70%, panels 4% and hover fills
  8%, the same shares ShelterKit Pets uses. Field edges at 70% reach the 3:1
  WCAG asks for controls in 23 of the 25 color variations of Twenty
  Twenty-Four, Twenty Twenty-Five and Ipsum; Twenty Twenty-Five's Afternoon
  and Morning stay just short, because their own body text is low-contrast.
  On a light theme, secondary text is darker than before, nearly the body
  text, and text fields, selects and the logo drop zone have a clearly darker
  edge.
- On a dark theme style, the blocks follow it: Campaign Card, Donor Stats,
  fields, the amount buttons and the panels take the theme's own background
  instead of white or light grey, and a selected option's tint is mixed with
  that background rather than with white. Campaign Card and Donor Stats no
  longer switch to dark cards by the visitor's system setting, which put dark
  cards on light sites.
- Shelter Details is now 1.8.0. Its Brand color help and the Accent panel's
  help say what a block uses with no color chosen, and its screen's
  introduction no longer mentions kennel cards, which only ShelterKit Pets
  prints. Donations works beside the ShelterKit Shelter Details plugin too:
  on a site with both, the newer copy loads. The translation template has
  the new strings.
- `bin/check-versions.sh` is replaced by `bin/versions.php`, the version script
  the ShelterKit plugins share from jwincek/shelterkit-dev v1.2.0. CI and the
  release run `bin/versions.php check`, which checks everything the old script
  did except the shared profile's version, which
  `bin/sync-shelter-profile.sh --check` already covers. It also checks
  composer's platform PHP, and that no `.asset.php` hard-codes a version.
  `bin/versions.php set X.Y.Z` sets the version for a release; the blocks keep
  their own.
- The release steps are now shared with the other ShelterKit plugins, in
  `release-plugin.yml` from jwincek/shelterkit-dev, which `release.yml` calls
  at a pinned version after this plugin's own checks. The GitHub release is
  now created before the WordPress.org deploy rather than after, so a failed
  deploy still leaves an installable zip. A tag must be on `main`, a failed
  release can be re-run from the Actions tab, and a pull request that changes
  the release setup or the version gets a dry run that publishes nothing.
- `bin/install-wp-tests.sh` and `bin/check-screenshots.sh` are now copies of
  the scripts shared in jwincek/shelterkit-dev 1.1.0, made and checked by the
  new `bin/sync-shelterkit-dev.sh` and a new CI job. The screenshot check now
  also counts `.jpg`, `.jpeg` and `.gif` files, leaves translated screenshots
  alone, and fails on two files for one number or an upper-case name. The
  release workflow's pin moves to v1.1.0, which changes nothing in it.
- `bin/build-dist.sh` is now the build script shared in jwincek/shelterkit-dev
  v1.3.0. It builds the same files as before and takes no argument, so
  `bin/build-dist.sh build` becomes `bin/build-dist.sh`. The top-level
  allowlist and the required files move to `build-allow` and `build-require`
  in `composer.json`. It no longer checks the shared profile's text domain,
  which `bin/sync-shelter-profile.sh --check` already covers. The release
  workflow's pin moves to v1.3.0.
- CI now runs the checks the ShelterKit plugins share from `ci-plugin.yml`
  in jwincek/shelterkit-dev, which `ci.yml` calls at the same pinned version
  as the release steps. Those jobs are now named "Shared CI / ...", and a new
  "CI passed" job fails when any job fails, so branch protection needs to
  require only that one. The WooCommerce integration tests stay Donations'
  own, now named by WordPress version. Following jwincek/shelterkit-profile#16,
  PHPUnit runs on PHP 8.1 with WordPress 6.9, 7.1 and 7.2 and on PHP 8.6 with
  7.2, in place of PHP 8.1, 8.2 and 8.3, and `php -l` runs on every PHP file
  on each version from 8.1 to 8.6. Plugin Check runs on WordPress 7.2, and the
  release checks that every built PHP file parses on PHP 8.1.
  `bin/versions.php` reads the WordPress versions CI tests from `ci.yml`'s
  `wp-versions`. Both workflows' shelterkit-dev pins move to v1.4.0.
- CI now lints JavaScript and CSS with `@wordpress/scripts`, as Pets does
  (`npm run lint:js` and `npm run lint:css`), and the scripts and styles are
  reformatted to the WordPress style, with unused code removed (#158).
  Seven translatable strings use "…" in place of "...", "30–60 seconds"
  uses an en dash, and "Required:", "Optional:" and "Notification sent:"
  lose their trailing space, so their translations need updating.
  `package.json` and the lint configs stay out of the plugin zip.

### Deprecated
- `Starter_Shelter\Helpers\block_color()` and `brand_color()`. Use
  `ShelterKit_Profile::block_color()` and `ShelterKit_Profile::brand_color()`,
  which every ShelterKit plugin shares. Both hand over to them, and nothing
  here calls `brand_color()` any more.

### Fixed
- The Contribution Tabs' active tab follows the Brand color, or the theme's
  button color, instead of staying green (#144).
- Text on the accent is readable on any Brand color. Buttons, selected
  amounts and badges put white text on a dark color and black text on a light
  one, chosen to reach 4.5:1 on the color and on its hover shade. They were
  always white, which a light Brand color made unreadable. A block's own
  Accent keeps white text.
- The Activity Log screen and CSV export no longer trigger PHP 8.5
  deprecation notices for entries outside an import or tool run.
- Help, captions, counts and other secondary text reach 4.5:1 on Twenty
  Twenty-Four, Twenty Twenty-Five, Ipsum and their dark styles (#139). On
  Twenty Twenty-Four the forms' help text took its lightest grey and read at
  2.37:1; elsewhere `#999` fallbacks read at 2.85:1. On a dark style, text on
  the light fallback panels read at 1.5:1, and text fields, selects and the
  amount buttons kept the browser's black text on the theme's dark
  background.
- Text fields and selects have an edge of at least 3:1 against the page on
  the same themes, as WCAG asks for controls. It was 1.3:1.
- The submit button's spinner takes the button's text color, so it shows on
  a light accent with black text.
- The Settings screen's tests no longer make WordPress raise two PHP
  deprecation notices in the test run: they now set the admin page globals
  a real visit sets, and fail if rendering the screen raises the notice
  again.
- The Import/Export screen no longer writes debug lines to the browser
  console on every visit, among them its settings with their security
  tokens. Its two error messages, for settings that didn't load and for a
  screen that failed to draw, are now translatable and are added as text,
  so an error message is never read as HTML (#158).
- Campaign Card and Campaign Progress text reads at 4.5:1 on every theme
  and with any bar color (#157). The percentage and the amount raised are
  in the text color instead of the bar color, and the Donate button and
  the label inside the bar are white or black, whichever reads on the bar
  color; the button's hover shade keeps it readable. On the default green,
  where white read at 3.8:1, that text is now black.
- Status text reads on dark styles and tinted pages (#164). The required
  `*`, field error messages and a field's error edge, a lit candle, Campaign
  Progress's "Campaign ended" and the Membership Form's "Logo selected" mix
  their red, amber or green with the theme's text color, so they are darker
  on a light theme and lighter on a dark one. They read at 3.4-3.9:1 on
  Twenty Twenty-Five's Evening, Ipsum's After Hours and Twenty Twenty-One,
  and the green at 2.8-3.8:1 on light themes; they now keep 4.5:1 on most
  color variations. Campaign Card's "Ended" badge has darker red text, and
  the Bronze donor level black text instead of white, so both reach 4.5:1.
- Text in the accent reads on tinted classic theme pages and with lighter
  theme accents (#165). Contribution Tabs' active tab, the donation, price
  and tier amounts, the memorial dedication and the Donor Dashboard's
  figures and links mix the accent 70% with the theme's text color instead
  of using it as it is. On Twenty Twenty-One the blue fallback read at
  3.6-3.9:1; it now reads at 5.2:1.
  - **With Shelter Details 1.7.0 the share is worked out for the page**
    (shelterkit-profile#21): as much of the accent, mixed with the text
    color, as reaches 4.5:1 there, up to 70%. So a dark Brand color on a
    dark style, or a light one on a light theme, reads too, which a fixed
    share could not reach. A form's own Accent gets a text color worked out
    the same way. Where the page's colors aren't known, the 70% mix stays.
- The My Account donor screens follow the theme's colors (#166). Their
  panels, secondary text and borders come from the blocks' shared tokens
  instead of fixed light greys, so on a dark style the panels stay dark:
  their text read at 1.5-3.0:1 there, and the active sub-navigation link at
  1.0:1. The memorial meta line, which read at 3.3:1 on every theme, is now
  secondary text. The expiry warning uses the status colors, and an
  expiring membership's amber tint is fainter so the text inside stays
  readable on a dark style. Cancel membership is outlined in the error
  color instead of red on the button's grey face, which a red that follows
  a dark style's text can't be read on. The Annual Statement is outlined
  instead of white. The styles
  are scoped to the account content and load as a stylesheet of their own,
  `assets/css/my-account.css`, instead of inline on WooCommerce's, which a
  theme can leave out.

## [4.3.0] - 2026-12-19

### Added
- **The Shelter Details Brand color colors the form and wall blocks** (#140).
  The Donation, Membership and Memorial Forms and the Memorial Wall use it
  for buttons, selected options and highlights when no Accent is chosen
  under Styles → Accent. A block's own Accent still wins, and with neither
  set the blocks look exactly as before. Shelter Details gains the Brand
  color field itself, with a color picker and a warning when white text on
  the color is hard to read.
- **The shelter's details in any block.** Paragraphs, headings and buttons
  can show the shelter's name, address, phone, email, website or Tax ID,
  through the "Shelter Details" binding in the block's settings. The text
  follows Shelter Details when it changes, and a block bound to a detail
  that is blank is left out of the page. Three patterns in a new "Shelter"
  category use it: contact details, contact buttons, and a copyright line
  with the Tax ID. This came with the shared Shelter Details code, release
  1.5.0.

### Changed
- **The shared Shelter Details code is now synced from its own repository**
  (#140). `includes/shelterkit/` is profile 1.5.0, made by
  `bin/sync-shelter-profile.sh` from a
  [shelterkit-profile](https://github.com/jwincek/shelterkit-profile)
  release, and a CI job fails if the copy differs from that release. It was
  1.3.0, copied by hand.
- **Shelter Details moved to Settings → Shelter Details.** It used to sit in
  the menu of whichever ShelterKit plugin carried the newest shared code, so
  on a site with Donations and Pets it could move between Donations and
  Pets as either updated. It now always lives under Settings, and its old
  addresses lead there.

## [4.2.2] - 2026-12-09

### Fixed
- **Four block settings can be changed in the editor** (#118). Each was
  used on the page but had no control:
  - Campaign Progress's bar color, with the same choices as Campaign
    Card's. The bar was always green.
  - The Membership Form's default level, the one selected when the form
    loads. It lists the levels of the form's membership type, and the page
    ignores a saved level that type doesn't have.
  - The Memorial Form's maximum gift, as the Donation Form already has.
  - An icon for each Contribution Tabs tab (Heart, People, Quote or none).

  A new test fails when a block reads a setting its editor can't change.
- **The Membership Form no longer offers a "Comparison Table" layout**
  (#118). The block allows only Cards and Simple List, so picking it made
  the editor preview fail, and the page showed cards.
- **Campaign Progress counts a membership drive in members** (#117). It
  summed donations for every campaign, so a drive aiming at 50 members
  showed "$0.00 raised of $50.00 goal" and never moved. It now shows
  "9 joined of 50 goal" and the drive's real progress, as Campaign Card
  does. The campaign REST endpoints, which Campaign Progress's
  auto-refresh reads, and the `shelter-donations/campaign` block-bindings
  source had the same bug. All of them now read the campaign-progress
  ability, which also reports a donation drive's donors.
- **Campaign figures no longer depend on two IDs matching.** The old
  queries matched a campaign's term ID against its term-taxonomy ID. The
  two are usually equal, but where they differ a campaign showed another
  term's gifts, or none.
- **Campaign Card's editor preview works with a donation drive chosen**
  (#114). The editor sends a number attribute as a float, and the card
  passed the campaign ID on to a function that takes an integer, so the
  preview failed with a 500 while the published page worked. Campaign Card
  and Campaign Progress now cast the ID. A new test sends every number
  attribute of every block through the editor's block renderer.
- **Campaign Progress is styled again** (#115). Its stylesheet styled class
  names the block no longer prints, so the bar had no track and its fill
  started partway along. It is rewritten against the block's markup, for
  each of its three layouts. A bar too thin for its percentage hides the
  label rather than clip it.
- **Blocks no longer restyle each other.** Campaign Card, Campaign Progress,
  Donor Stats and the Donor Dashboard print some of the same class names,
  and their rules applied to every block on the page: next to Campaign
  Progress, the card lost its bar and its button changed color. Each
  block's rules are now scoped to the block.
- **The Memorial Form's amount picker is styled.** Its rules were only in
  the Donation Form's stylesheet, so without a Donation Form on the page
  the amounts were small browser-default buttons. They are now in a shared
  stylesheet both forms load, and the picker takes the Memorial Form's
  color. Its species list, styled the same way, now has rules of its own.
  The picker's browser-default fieldset border and padding are gone in
  both forms.
- **Donor Stats icons show at full strength.** The icon itself was 10%
  opaque, so the icons were nearly invisible.
- **Form fields fit the form and use the theme's font.** The Donation
  Form's Dedication field ran 36px past the form's right edge, and the
  Memorial Form's Tribute Message used a monospace font. The fields and
  amount buttons in all three forms now use the theme's font.
- **A lit candle stays lit after a reload** (#119). The Memorial Wall's
  script never learned which candles the visitor had lit, because that
  list was to come from a function hooked to an action nothing fires. After
  a reload a lit candle showed unlit, and clicking it put it out. The
  Memorial Wall now passes the list to its script.
- **The gift forms' submit buttons no longer show "Processing…" before
  they're used** (#123). The busy text was hidden only by the form's
  script, so the editor preview always read "Add Gift to Cart
  Processing…", and so did the page until the script loaded. It now starts
  hidden.
- **Translated sites show the scripts' text in their own language** (#124).
  Text the plugin's scripts write was English on every site:
  - On the Memorial Wall: the candle labels and the candle button's
    screen-reader label, the memorial count, "Loading…", "Updating…", the
    page count, and the Person and Pet badges. The screen-reader label was
    English even before the script ran.
  - The Business Slideshow's Pause and Play labels.
  - The gift forms' minimum and maximum amount messages, and the Memorial
    Form's honoree label.
  - The Membership Form's name fields, its logo checks and its time-out
    message. The script asked for these by names the server didn't
    provide.
  - The Data Tools screen's progress and result messages, and its record
    type names; "Reject Logo" on Logo Moderation; and the Import / Export
    screen's fallback errors.
  - The names of the plugin's block bindings sources in the editor. A
    script registered the sources again with English names, over the
    translated ones WordPress registers. The script is removed.

  The candle count also uses the language's plural forms now. A new test
  fails when a script writes English outside a translation call, or asks
  for text the server doesn't provide.
- **Amounts are in the store's currency** (#125). Some of the plugin wrote
  amounts as "$" and a number, so a store selling in euros showed "$25":
  - The Donation and Memorial Forms' preset amounts, the symbol beside the
    custom amount field and the minimum below it. The symbol now sits on
    the side of the field the store puts it.
  - The Membership Form's prices, which also dropped the cents: a level at
    $12.50 showed as $13.
  - The forms' summaries, which now read as the forms' scripts write them
    ("$50.00").
  - The Reports, the plugin's dashboard page, a gift's amount field, and
    Product Sync Checker's messages.

  The campaign editor's help no longer says a donation drive's goal is in
  dollars.
- **The Membership Form's Simple List shows "/yr" only when memberships
  end** (#125). It showed it when they don't expire. The Cards layout
  already checked.
- **Counts use the site language's separators** (#125). Donor Stats, the
  Reports, the dashboard widget and Data Tools wrote "1,234" in every
  language, and so did Donor Stats' counter.

  A new test fails when an amount is written with "$", or a count with
  `number_format()`.
- **Product Sync Checker's messages can be translated** (#127). Its
  findings and the results of Repair Issues were English on every site,
  next to the notice's translated text, and each finding was labelled with
  its untranslated severity, such as "[warning]". They are translated now,
  with plural forms for the counts. A check cached in one language runs
  again for an admin who reads another.
- **The Membership Form's Cards layout draws cards with Show Benefits List
  off** (#128). The block drew cards only with the benefits shown, so with
  the toggle off, its default, Cards looked exactly like the Simple List
  and Columns did nothing. A form set to Cards with the benefits off now
  shows cards that end at the price: check pages that relied on it looking
  like the list. The inserter's preview of the block shows the benefits.
- **Each translatable string has one translator note** (#129). Eight
  strings were used in two places with different notes, and the
  translation template listed both without saying which use each was for.
  Two of them are different texts that share their English: "%1$s — %2$s"
  (a donor's name and email, or a membership's dates) and "And %d more."
  (memberships, or gifts). Each use now has a context, so a language can
  word them differently. CI now fails when generating the template warns.
- **Counts the Memorial Wall's script writes use every plural form of the
  site's language** (#130). After a candle was lit, or the wall was
  filtered, the script chose between the text for 1 and the text for 2: in
  Polish "5 candles" took the form for 2, and in French 0 took the plural.
  The script now gets each form and the form each number takes. The
  Load More count ("Showing 3 of 12 items") uses them too.
- **A visitor's click no longer puts out someone else's candle** (#131).
  Visitors who aren't logged in can light one candle per memorial per
  internet connection, so clearing cookies can't raise a count. The
  connection's record also decided what a click did, so a second person on
  the same connection (a household, an office, a phone network) clicked to
  light a candle and put out the first person's. A click now does what the
  visitor sees, lighting or putting out their candle, and the count changes
  only when the connection's candle does: the second person sees the
  candle lit, and the count stays the same.
- **Sites behind a proxy can give visitors their own address**, with the
  new `starter_shelter_client_ip` filter (#131). Anonymous candles read the
  connection's address directly, so behind a proxy or CDN every visitor
  shared one candle per memorial. Candles and the Activity Log now read
  the address through the filter; the Activity Log's own
  `starter_shelter_activity_log_client_ip` still applies after it.
- **A refused candle click no longer shows as done** (#133). The wall
  changes a candle as soon as it's clicked, and put it back only when the
  request couldn't be sent. When the server refused the click, the candle
  and its count stayed changed until a reload. That happened with a second
  click within 2 seconds from one connection, or a memorial unpublished
  since the page loaded. The wall now puts the candle back.
- **A logged-in visitor's candles are saved to their account** (#134). The
  wall sent its candle clicks without the REST nonce it gives logged-in
  visitors, and WordPress treats such a request as logged out. Their
  candles went to a cookie and their connection instead, so after a reload
  the wall, which reads their account, showed a candle they had lit as
  unlit, and clicking it to light it put it out. Clicks now carry the
  nonce, with the same fresh nonce as the wall's other requests when a
  cached page's has expired.
- **After an update, the forms, the Memorial Wall and Donor Stats keep
  working for returning visitors** (#136). The blocks' scripts loaded the
  shared store files by path, without a version, so a browser could pair a
  new script with the copy of a store it had kept from before the update.
  When the new script used a function the old copy lacked, the browser
  refused it, and the block did nothing until the copy expired. On the
  Donation Form, choosing an amount changed nothing and the gift couldn't
  be added to the cart. This release's scripts use three such functions.
  The stores now load by module ID, with a version that changes with each
  file, so an update never meets an old copy. **Purge any page cache after
  updating:** a page cached before the update has no entry for the IDs, so
  its blocks fail until the cache is purged.

### Removed
- **Code that never ran** (#119). None of it affected a site:
  - The `shelter-donations/donations` store, which requested a REST route
    that doesn't exist, and `stores.js` and `stores/index.js`, which only
    re-exported the stores and were never loaded.
  - The state seeding hooked to `wp_interactivity_init`. Each block's
    `render.php` seeds the state it needs.
  - The script modules registered from `register-stores.php`. They were
    hooked to `init` from a file loaded during `init`, so they were never
    registered, and nothing loaded them by ID. Every store loads through
    the view module a block declares. This includes the empty `candles.js`.
  - `should_enqueue_interactivity()`, which nothing called.
  - Campaign Card's Query Loop branch and `usesContext`. Campaigns are
    terms, not posts, so a Query Loop never supplied one.
  - Campaign Card's `refreshCampaign` action, which no directive called.

  A new test fails when a hook is added to an action nothing fires, or to
  `init` from a file loaded too late for it.

## [4.2.1] - 2026-12-08

### Security
- **A cart item's price can no longer be changed by the request that adds
  it.** The amount parameter meant for donation links was accepted for any
  product, so a crafted link could put a product from the shop, or any
  membership level, in the cart at a price of the visitor's choosing. Only
  a donation or memorial gift now takes its amount from the donor; a
  membership costs its level's price, and every other product keeps its
  own. Present since 2.0.0.

### Fixed
- **The Import / Export and Legacy Order Sync screens can be translated**
  (#110). Their 142 strings were in the translation template, but the
  screens' scripts never loaded translations, so on a site in another
  language both stayed in English. A new test fails when a script that
  translates its text doesn't load its translations.
- **Every PHP file refuses to run when requested directly.** 55 files that
  only declare a class, or return a field manifest, had no
  `defined( 'ABSPATH' ) || exit;` guard. Plugin Check flags a missing guard
  only where code runs at the top level, and WordPress.org's review asks for
  it in every file. `bin/build-dist.sh` now fails on any built PHP file
  without one.

### Changed
- **Tested up to WordPress 7.2.** The suites pass on 7.2 and on 6.9, the
  minimum the plugin states. CI now runs them on 6.9, 7.1 and 7.2, where it
  ran 7.0 alone, and runs Plugin Check on 7.2. `bin/check-versions.sh`
  fails when CI doesn't test the readme's "Requires at least" and "Tested
  up to", or when Plugin Check runs on another version.
- The Campaign Card and Donor Stats blocks put their Interactivity
  attributes in `get_block_wrapper_attributes()`, as Campaign Progress
  does, instead of echoing a string built earlier. WordPress.org's review
  flags such an echo even where it is escaped. The markup is unchanged.

### Removed
- **The check for a site still on 2.x or 3.0.** Since 4.0 the plugin read
  the 2.x option `sd_products_created`, and where it found it, stayed paused
  with a notice to install 3.2.1 first. WordPress.org's review flags a read
  of another prefix's option, and every known site has long since moved. A
  site on 2.x or 3.0 must still install 3.2.1 before any 4.x release: 4.2.1
  would find no data under the new names, show an empty plugin, and create
  its WooCommerce products again.

## [4.2.0] - 2026-12-06

### Added
- **Quick Add for donations and memberships**, beside Add New on the
  Donations and Memberships lists, as memorials already had (#75). Each
  enters gifts received by mail, in person or at an event, one or several
  at once, finding or creating each donor. Nothing is added unless every
  row is valid, and no one is emailed unless staff tick it.
  - A donation takes its fund, an optional dedication, a campaign and the
    day it was received. A gift with no donor named, such as cash from a
    donation jar, is filed under the shared Anonymous donor, as imports
    file such gifts. The receipt goes only when ticked.
  - A membership takes an individual or business level, the amount paid
    (empty for the level's price), a campaign and the day it was paid; it
    starts that day and runs a year, or doesn't end when memberships don't
    expire (#99). A business level needs the business's
    name; the logo is added afterwards on the membership's own screen. The
    welcome email goes only when ticked, and the screen says when a member
    has no email address, because no renewal reminder can reach them.
- The `shelter-memberships/create` ability declares its `date` input, the
  day the membership was paid. The ability already read it; the schema
  did not list it. It also takes `start_date` and `end_date` (#99).
- **The donation CSV import takes a point-of-sale export**, such as gifts
  taken through Square at an event (#78).
  - Only `amount` and `date` are required. A row without an email is
    matched to a donor by name, from `donor_name` or `first_name` +
    `last_name`. A row with no name either is filed under the shared
    Anonymous donor, as Quick Add files such gifts.
  - A new optional `transaction_id` column holds the sale's ID in the
    system it came from. It is stored on the donation, shown under Order
    Information, and exported. A row is matched to one already imported by
    transaction ID, amount and fund, so importing an export again adds
    nothing, while gifts from one payment to two funds both count. Rows
    without one are matched as before.
  - Amounts are read as written, such as `$1,250.00`. A refund's negative
    amount is still refused.
  - The `shelter-donations/create` ability takes a `transaction_id`.
- **Import Donations from Square** (#80), a card on Import / Export that
  reads Square's Item Detail export as Square writes it, so nothing has to
  be deleted or renamed in a spreadsheet first.
  - A line is a donation when its item is in the donation category
    ("Donations" unless changed), or when the item or its variation is
    named after a fund, such as "Medical Care" or "Medical Care Donation",
    which then gets the gift. A box makes custom amounts typed in at the
    register donations too. The other donations go to the General Fund.
  - Merchandise and other sales, and refunds, are left out, and the
    preview says how many. The lines of one sale that go to the same fund
    become one gift.
  - Each gift takes the customer's name, the sale's date and time, and its
    Transaction ID, so importing an export that overlaps one imported
    before adds only the new sales. A campaign name on the card adds every
    gift in the file to that campaign.
- **Send Year-End Statements**, beside Add New on the Donors list, emails
  every donor who gave in a year their giving statement at once (#94).
  Statements could only be sent one donor at a time.
  - The screen offers the last five years that have ended, and says how many
    donors gave in the chosen year, how many already have their statement
    and how many have no email address, before anything is sent.
  - The statements go out in the background, 20 at a time, through
    WooCommerce's Action Scheduler, so the page can be left. The screen
    shows how far the send has got, and the whole send is one entry in the
    Activity Log with each email under it. The
    `starter_shelter_statement_batch_size` filter changes the batch size,
    for a mail service that limits how fast a site can send.
  - A donor is sent one statement per year. A statement sent from the
    Donors list counts, so donors who already have theirs are skipped, and
    a send that stopped part-way can be started again to finish it. Send
    Statement on the Donors list still sends one again on request.
- **Members can turn renewal reminders off** (#93). The daily reminders
  already skipped a member who had, but nothing could save the setting.
  - My Account → My Memberships has a Renewal Reminders checkbox.
  - Each reminder ends with a "Stop renewal reminders" link, which works
    without signing in, for members who checked out as guests and have no
    account. It opens a page with a button; opening the link changes
    nothing, so mail filters that check the links in a message can't turn
    anyone's reminders off. The same page turns them back on.
- **Automatic emails wait on a copy of the site** (#98). Renewal reminders
  go out every day, and a statement send carries on batch after batch,
  with no one pressing a button. A staging copy or a restored backup has
  the same members and the same queue, so it would have emailed them too:
  a second time, with links to the copy, where opting out changes nothing
  on the live site.
  - The plugin records the live site's address the first time it sees a
    site WordPress calls production. Renewal reminders and statements to
    everyone go only from that address. At another address, or on a site
    WordPress calls local, development or staging, they wait.
  - A notice on the Dashboard and the plugin's screens says why, with a
    "This is the live site" button for a site that has moved. Confirming
    sends the reminders still due and carries on a paused statement send.
  - Receipts, and reminders and statements an administrator sends, still
    go. Each pause is written in the Activity Log.
- **Memberships that don't expire** (#99). Settings → General has a
  Memberships section, with the renewal reminder settings and a new
  **Membership Length**: 1 year, as before, or Doesn't expire.
  - A membership bought while memberships don't expire stays current until
    it is cancelled. No renewal reminder is sent for it, and Extend 30 Days
    and renewal leave it alone. My Account, the donor dashboard, the
    welcome email and the Memberships list say "Doesn't expire", and
    prices lose their "/year". It is stored with the end date 9999-12-31,
    which the CSV export keeps.
  - A member who buys another membership of the same type isn't renewing:
    the newer one replaces the earlier one, which ends the day before and
    moves to Past Memberships, so the Members Wall lists the member once,
    at the new level. Both payments count. If the newer one is refunded,
    cancelled, trashed or deleted, the earlier one is current again. An
    individual and a business membership don't replace each other. The
    Activity Log records each change. On the Memberships list, the earlier
    one reads Replaced, without Send Reminder or Extend 30 Days.
  - Changing the setting changes no membership already recorded. While
    memberships don't expire, the General tab says how many current ones
    still end on a date, and when the first ends, with a **Make them not
    expire** button. Memberships that have ended or were cancelled are left
    as they are. Without it, those members are sent renewal reminders.
  - For developers: `shelter-memberships/renew` refuses a membership that
    doesn't expire, with `membership_does_not_expire`. The
    `starter_shelter_membership_replaced` and
    `starter_shelter_membership_restored` actions fire as one membership
    replaces another and as the earlier one comes back.

### Changed
- **The "Automatic renewal" switch is gone from My Memberships** (#87).
  Nothing renews a membership automatically: turning the switch on saved a
  setting nothing read, and told the member renewal was on. It comes back
  when renewal does.
- My Memberships offers Rejoin on a past membership only to a member with
  no current one (#99).
- **A saved membership level's slug can't be changed** under Settings →
  Data. Memberships and their variations are filed under it: a changed
  slug left them under a level that no longer existed. A new level's slug
  is set as before.
- The membership form's level and amount are checked as the membership goes
  in the cart (#86). A level the type doesn't have is refused, and the
  level's price is charged whatever amount the request names. The form
  only ever offered the levels at their prices; a request made by hand
  could ask for any.

### Fixed
- **Renewal reminders are sent** (#90). No membership bought at checkout
  ever got one. The daily job looked for memberships "not cancelled" in a
  way that matched only memberships with a status saved, and only
  cancelling saves one. Now:
  - The job covers every membership ending between today and the reminder
    period (30 days unless changed) that hasn't had a reminder, not one
    day, so a day WP-Cron doesn't run loses no one.
  - **The first run after updating starts from the update.** It reminds
    members whose memberships end 30 days later, not everyone ending
    sooner, who would otherwise all be emailed at once. Members ending
    sooner aren't reminded, as before.
  - A member who has already renewed, or bought another membership of the
    same type that ends later, isn't reminded (#87). Nor is a cancelled or
    ended membership, a member who turned reminders off, or one with no
    email address.
  - Send Renewal Reminder on the Memberships list, and its bulk action,
    send through the same path as the daily job, so the job doesn't remind
    those members a second time, and they say why a reminder wasn't sent.
    Reminders sent from the list by earlier releases count too.
  - A day's reminders are one Activity Log entry, which counts failures as
    well. Reminders sent from the list are logged now too.
  - The Renew button in the reminder goes to the Membership Page setting,
    or the membership product's page when none is chosen. It linked to
    `/membership/`, which a site may not have. My Account's Renew and Join
    links use the product's page the same way.
- **A member who renews early keeps the time they had left** (#87). Every
  membership bought started on the day it was paid, so a member who renewed
  a month early lost that month and had two memberships at once. Now:
  - A membership bought before the member's current one of the same type
    ends is a renewal. It starts the day after the current one ends and runs
    a year from then, at the level bought, so a change of level takes effect
    then too. An individual and a business membership each renew only
    themselves.
  - Bought after the last one has ended, a membership starts the day it's
    paid, as before.
  - The member is thanked for renewing, and told when the renewal starts,
    rather than welcomed. The new **Membership Renewed** email is under
    WooCommerce → Settings → Emails. The Activity Log says "Pat renewed:
    Patron Membership, from June 2, 2027".
  - A renewal counts on the day it was paid: on the year-end giving
    statement, in the reports and in a campaign's progress. A renewal paid
    in December counts for that year, though it starts in the next.
  - Until it starts, a renewal isn't on the Members Wall or in the business
    directory, and isn't counted as an active member. My Memberships says
    when it starts, and says the current membership has been renewed instead
    of offering Renew. The donor dashboard says "Renewed until", and the
    Memberships list shows the renewal as "Starts June 2, 2027".
  - A renewal keeps the member's choice not to be listed publicly, and a
    business's name, website, description and approved logo, so the
    business stays in the directory without its logo being reviewed again.
  - Quick Add renews the same way, says when a row is a renewal, and sends
    the renewal thanks when ticked. Its "Email the welcome" box is now
    "Email the member".
  - The Members Wall and the business directory list each member once. A
    member who renewed early under an earlier release has two memberships
    that overlap, and was listed twice; the one that started last is listed.
  - Imports and Legacy Order Sync record memberships with their own dates,
    as history, so they don't renew. Syncing an order again no longer sets a
    membership's start date to the order's date.
  - For developers: `shelter-memberships/create` returns `renews`, the
    membership renewed, or 0. A renewal stores `_skdon_renews` and
    `_skdon_paid_date`, and a hydrated membership has `renews`, `paid_date`
    and `gift_date`, the day it counts as given. An email's `condition` can
    be negated with a leading `!`.
- **Membership and campaign end dates are read in the site's time zone**
  (#93). An end date is the last day a membership or campaign is active,
  as My Account's "Valid until" says. Most checks read it as midnight UTC,
  so in US time zones a membership showed as Expired, and a campaign as
  ended, from the evening before its last day, while east of UTC they ran
  on into the next. My Account, the donor dashboard, the Memberships list,
  the campaign blocks, the REST API, the reports and the CSV export now
  agree. On a campaign's last day, Campaign Progress says "Last day", and
  the day before, "1 day left" rather than "1 days left". My Account says
  "Expires today".
- For developers: `starter_shelter_membership_expiring` no longer sends the
  reminder email; it fires after the email is sent. Send one with
  `Cron\Renewal_Reminder::send()`, which says why when it doesn't.
  `send_manual_reminder()` is deprecated.
- **A trashed or deleted order's gifts stop counting** (#91). They went on
  counting in full: in the donor's lifetime giving, the reports and the
  year-end giving statement. Now:
  - Moving an order to the trash marks its gifts Refunded, as cancelling
    it does, and restoring it brings them back. This works with either
    WooCommerce order storage, from the orders list or from code.
  - Deleting an order permanently marks its gifts Refunded first. The
    records stay, with the order's number.
  - The Activity Log says what happened to the order, such as "Order
    #1234 moved to the trash: Pat Donor's gift of $40.00 no longer
    counts".
  - Orders trashed before this update: **Apply past refunds**, under Data
    Tools → Order Records, now covers them.
  - Orders deleted before this update: Order Records lists the gifts whose
    order no longer exists, with a **Stop counting these gifts** button.
    Nothing changes until it is pressed, because a site may have removed
    its orders for another reason.
- **Send Statement on the Donors list sends the year that has ended** (#94).
  It sent the current calendar year, so a statement sent in January, when
  shelters send them, covered a year that had barely begun and showed
  $0.00. The link now says which year it sends ("Send 2026 Statement"),
  and the year turns over at midnight in the site's time zone. My
  Account's printable statement already defaulted to the previous year
  and now uses the same rule.
- **A giving statement with a donation in it never went out.** The
  email's breakdown by fund read the summary in the wrong shape, and any
  year with a donation stopped it with an error. The plain-text version
  left the breakdown out. Both now list each fund given to.
- **Send Statement says what happened.** It said "Annual statement sent."
  whether or not an email went. It now names the year and the donor, and
  sends nothing, saying why, when the donor has no gifts that year, no
  email address, or the Annual Giving Summary email is turned off.
- **An imported membership keeps the dates in the file** (#99). The import
  passed the start and end dates to the membership ability, which ignored
  them, so every imported membership started on the day of the import and
  ended a year later. Restoring a memberships export reset every member's
  dates. The end date is now optional: left empty, it follows Membership
  Length.
- **A file the import refused showed nothing.** The card dropped the
  server's reason, such as missing columns, and simply showed no preview.
  It now shows it.
- On PHP 8.4, reading a CSV printed a deprecation notice for `fgetcsv()`.
  On a site that displays notices, that broke the import screen's
  responses. Each call now passes its escape character.
- **Importing from the Import / Export screen never skipped rows already
  imported** (#78). No card sent the option, so the import read it as off,
  and importing a file twice created every donation, membership and
  memorial twice. The Donations, Memberships and Memorials cards now have
  **Skip rows already imported**, on by default, with a line on how rows
  are matched. A new test fails when a card's columns or options differ
  from `config/import-export.json`.
- **Memorials typed "human", "honor" or "memory" in a CSV were refused.** The
  import accepted these older types, and the template suggested them, but
  the memorial ability takes only `person` or `pet`. The import now reads
  them as `person`, and the template lists the types the site uses.
- **A donations export re-imports the gifts of donors who have no email
  address**, under the donor's name. They failed before, because the import
  required an email and ignored the export's "Donor Name" column.
- The import cards' column lists match what each import takes. The
  Donations card listed `email` as required, and the Donations,
  Memberships, Memorials and Donors cards each left optional columns out.
  `campaign` is now listed for memberships and memorials, which already
  read it.
- **The ShelterKit Donations menu shows open on the Quick Add screens.** It
  showed closed, with only the record type's entry highlighted, because a
  screen with no menu entry of its own was registered with no parent, and
  WordPress set the menu's parent back to none as it drew the menu. Quick
  Add Memorials has done this since it was added. The screens are now
  registered under ShelterKit Donations, with their entries taken out of
  the menu before it is drawn.
- **A membership bought through the form is recorded at the level chosen**
  (#86). Every one was recorded at the first level: a $1,000 Benefactor
  membership was recorded as Single, though $1,000 was charged. The form
  put every membership on the membership product's first variation,
  because the variations' names, such as "Patron - $750", never matched
  the level it sends, and the membership took that variation's level. Now:
  - Each level is sold as its own variation, linked to the level as each
    fund's variation is linked to its fund. After updating, the first
    admin page links the variations the product has, by their names, and
    adds one for any level without. Saving the levels under Settings → Data
    adds a variation for a new level, and sets each variation's price to
    its level's.
  - The membership is recorded at the level chosen on the form. One bought
    on WooCommerce's own product page takes its variation's level, as
    before.
  - **Data Tools lists the memberships recorded at the wrong level**: those
    whose order says another level was chosen. **Record them at the level
    chosen** corrects each one's level and title, and the Activity Log
    records it. Nothing changes until it is pressed, because a level an
    administrator changed by hand would be listed too.
  - Product Sync looks for each level's variation as checkout does. It
    found a variation for every level while checkout used only the first.
    Repair adds a variation for a level that has none.
- **Membership levels are called by their names** (#77). Labels were read
  from a field the levels don't have, so a level showed as its slug in
  words, "Contributing", instead of the name set under Settings → Data,
  and a business level as the individual level with the same slug. The
  Memberships list, the Members Wall, My Account, the dashboard widget,
  the Activity Log, the reports, the logo review screen and new
  memberships' titles now say "Contributing Membership" or "Contributing
  Business Membership". Titles of memberships already recorded are left
  as they are.
  - The Memberships list's Tier column shows the level's price again.
  - Reports → By Tier counts individual and business levels apart. Two
    levels with the same slug were one row.
  - The log says "Pat joined: Patron Membership" rather than "Pat joined
    as Patron individual member".
- **Saving the membership levels under Settings → Data kept their
  benefits.** The screen edits a level's name and price, and every save
  dropped the benefits the form and the welcome email list.
- **A fund added under Settings → Data is offered on the donation product's
  own page.** Its variation was created, but not added to the product's
  list of funds, which WooCommerce's product page offers.
- **An import reports every row it couldn't import** (#84). Under **Skip
  rows with errors**, ticked by default, a failed row was counted as
  skipped, together with rows already imported, and left out of the error
  report, so nothing said which rows failed or why. Unticking it didn't
  stop the import either. The box is gone.
  - A row that can't be imported is left out and counted as "not
    imported", apart from rows already imported. The error report lists
    each one with its row number, the reason and the row as it was in the
    file, under the file's own column names.
  - A row with more values than the file has columns stopped the preview
    and the import with an error. It is now reported as not imported. A
    row that only ends with a comma, as a spreadsheet can leave it, is
    imported.
  - A blank line is not counted as a row.
- **Square's sale times are moved to the site's time zone** (#89). The
  Square import read each sale's date and time in the site's time zone,
  though Square writes them in the seller's and names it in its Time Zone
  column. When the two differed, every gift was hours off, and a late sale
  could fall on the next or previous day, or month, in Reports. The preview
  says when times are converted, and when it doesn't recognise the time
  zone, which leaves them as they are.
- **A campaign ID that names no campaign is ignored** (#89). An
  add-to-cart link with `sd_campaign=-5`, a form's request sent by hand,
  or `?campaign=-5` on the donation page filed the gift under campaign 5,
  a real and unrelated campaign.
- **Activating WooCommerce and this plugin together from WP-CLI logs no
  notices** (#89). The products were made before WooCommerce had started,
  and each logged "wc_get_product was called incorrectly". They are made
  once it has, or on the next admin page.
- For developers: `CSV_Importer::process()` and the import AJAX actions
  ignore a `skip_errors` option. Every `error_details` entry has `row`,
  `message` and `row_data`. The saved error report is stored with the
  file's columns, as `headers` and `rows`. `Helpers\campaign_id()` checks
  a campaign ID a visitor sent.
- **Gift forms keep working on a page served from a cache** (#88). The
  Donation, Membership and Memorial Forms write a security token into the
  page, and a token lasts a day at most. A page cache, such as LiteSpeed
  Cache, which keeps public pages for a week, kept serving the page after
  its token had died: every gift was refused with "Could not add to cart."
  until the cache was purged. Now a form whose token has died fetches a
  fresh one and adds the gift. If even that fails, it says the page is out
  of date and asks the visitor to reload it.
  - The Memorial Wall's filters, search and Load More, and Campaign
    Progress's refresh when it is set to refresh, failed the same way:
    WordPress refuses a dead token even from a visitor who isn't logged in. Only logged-in visitors
    are given one now, and a logged-in visitor's page fetches a fresh one
    when it has died.
  - For developers: the add-to-cart handler answers a dead nonce with JSON,
    `{ "code": "stale_nonce" }` and a 403, not a bare `-1`. The new
    `skdon_cart_nonce` AJAX action returns a fresh add-to-cart nonce. The
    shared config's REST `nonce`, and the Memorial Wall's `restNonce`, are
    empty for a visitor who isn't logged in.
- **The Donor Dashboard's Recent Gifts lists memberships and memorial
  gifts** (#92), as the gift count and lifetime giving beside it count
  them. It listed donations only, each labelled "General" from a field
  nothing writes. Each gift now says what it was for: a donation its fund,
  such as "Medical Care", a membership its level, such as "Patron
  Membership", and a memorial gift "In memory of Bella" or "In honor of
  Bella". A refunded gift isn't listed, as it isn't counted.
  - For developers: the `shelter-reports/recent-activity` ability takes a
    `donor_id`, for one donor's gifts. Each item carries a donation's
    `allocation`, a membership's `membership_type` and a memorial gift's
    `dedication_type`. `Helpers\gift_label()` describes a gift from such an
    item.
- For developers: `Helpers\get_tier_label()` takes the membership type as a
  second argument. Reports' `memberships.by_tier` is keyed by type and
  slug ("business:contributing"), and each entry carries its `type`,
  `tier` and `label`. The REST `/tiers` route, the
  `shelter-donations/tier` block binding and the editor's level data returned no levels; they read them
  from the wrong place. The new `starter_shelter_membership_level_corrected`
  action fires for each membership Data Tools records at the level chosen.

### Removed
- Data saved that nothing read (#93). Values already stored are left as
  they are.
  - Cancelling a membership no longer stores the reason on it. The
    Activity Log records the reason and shows it in the membership's
    History, as before, and the `starter_shelter_membership_cancelled`
    hook still receives it.
  - Cancelling no longer sets the donor's `_skdon_is_member` to false.
    Nothing set it to true or read it.
  - **Extend 30 days** no longer adds a note to the membership, which
    nothing showed. The Activity Log records the extension and who made
    it.

## [4.1.0] - 2026-12-02

### Added
- **An Accent color for the Donation Form, Membership Form, Memorial Form
  and Memorial Wall blocks**, under Styles → Accent. It colors the block's
  buttons, selected options and highlights: the submit button, Load More and
  the page links, the selected amount, the tier prices, the order summary
  and the dedication card. A palette color is stored by name, so the block
  follows the theme when the palette changes. With no accent chosen, every
  color is unchanged. On a theme that styles buttons, such as Twenty
  Twenty-Five, the buttons stay the theme's until an accent is chosen. The
  panel warns when white text on the chosen color would be hard to read.

### Security
- **The Campaign Card and Campaign Progress blocks' progress-bar color is
  validated.** It was written into the block's `style` attribute escaped
  only as an attribute, so a value containing `;` added CSS declarations of
  its own, past the filtering WordPress gives the styles in a post's HTML.
  It is now used only if it is a hex color, as the block's color control
  stores; anything else falls back to the default green.

### Fixed
- **WordPress 7.2 would have framed the Contribution Tabs, Donation Form,
  Membership Form and Memorial Form blocks.** Each declared a default 1px
  border, 8px corners and padding (2rem in the forms) that never showed:
  up to WordPress 7.1, shadow support replaces a block's declared `style`
  attribute and drops its default. WordPress 7.2 fixes that, so every
  instance without border or padding settings of its own would have gained
  a border in the text color and grown wider. The blocks no longer declare
  the attribute, and look on 7.2 as they always have. A border or padding
  chosen in the editor is unaffected.
- **Typography → Size now sizes the whole block.** The Campaign Card,
  Campaign Progress, Donation Form, Members Wall, Membership Form, Memorial
  Form and Memorial Wall blocks offer the control, but headings, amounts,
  buttons and labels kept their fixed sizes, so only plain text followed it.
  Their sizes are now multiples of the block's size once one is chosen. With
  no size chosen, every text size is unchanged. Text fields stay at 16px or
  more, since iOS zooms the page into a smaller field.
- **The Block spacing control did nothing** on the Donation Form, Membership
  Form, Memorial Form and Memorial Wall blocks. WordPress applies it only to
  blocks with layout support, which these don't have. They no longer offer
  it.

### Removed
- **Unused `selectors` entries** in the Donation Form (`button`,
  `amountButton`, `input`) and Campaign Progress (`progressBar`,
  `progressFill`) blocks. WordPress reads a block's selectors only under
  `root` and the names of style features, so nothing used them.

## [4.0.1] - 2026-12-02

### Fixed
- **Apostrophes vanished from plain-text emails.** A plain-text receipt or
  family notification read "Max OBrien" for "Max O'Brien" and "Well always
  miss you" for "We'll always miss you". WooCommerce turns a plain-text
  email's HTML entities back into characters and deletes any it doesn't
  know, and the `&#039;` that `esc_html()` writes for an apostrophe was one
  of them. The plugin's emails now turn it back into an apostrophe first.
- **Searching the Memorial Wall for a name with an apostrophe found
  nothing.** WordPress adds a backslash before a quote in the request, and
  the wall searched for `O\'Brien`. The wall's search, filters and page
  number, the My Account pages and the printable statement now read the
  request through one function, which removes it.

### Changed
- **Values are escaped where they are printed.** WordPress.org's review
  tools ignore `phpcs:ignore` notes, so an echo of a value escaped a few
  lines earlier reads as unescaped. Templates, blocks and admin screens now
  escape at the echo; the printed HTML is unchanged. The echoes left as they
  are print markup WordPress builds and escapes (a block's wrapper
  attributes and Interactivity context), rendered blocks, or a CSV
  download, and each says so where it is printed. A unit test keeps the
  pattern out.
- **A memorial's editor save is recognized by the editor's nonce.** What
  follows a save in the editor (the donor's lifetime giving, the memorial's
  "created" entry) runs when the edit screen's nonce for that memorial, or
  Quick Edit's nonce, verifies. It used to check only that the posted ID
  matched.

## [4.0.0] - 2026-12-01

### Changed
- **A batched CSV import keeps its upload in the plugin's own, closed
  folder,** `uploads/shelterkit-donations/imports`, instead of the uploads
  root, where nothing stopped a direct request for it. An import that never
  finished used to leave the file, with donors' names, emails and
  addresses, for good; files older than a day are now deleted, including
  those earlier versions left in the uploads root.
- **The "Some donation products need to be created" notice** shows only on
  the Dashboard, the Plugins screen and the plugin's own screens. It used
  to show on every admin screen, and dismissing it lasted one page load.
- **The admin scripts' handles and data objects use the `skdon` prefix**
  (`skdon-reports`, `skdonReports` and so on). Code that enqueued after or
  read one of the `sd` names needs the new one.
- **The candle cookie is `skdon_candles`.** The candles a visitor lit
  before updating, under the old `sd_candles` cookie, show as unlit to them
  until they light them again. The counts are unchanged.

### Removed
- **The move from the 2.x names.** Releases 3.1 to 3.2.1 moved a site's
  data from the `sd_` names to `skdon_` on its first request. 4.0 has no
  move, no `wp shelterkit-donations migrate-prefix` command and no migration
  guides. A site still on Shelter Donations 2.x or ShelterKit Donations 3.0
  must install 3.2.1 first: on such a site 4.0 stays inert and says so on
  the Dashboard and the Plugins screen. Also gone: the copy of a cart's item
  data saved in a session before the move.
- **The old `sd_` AJAX and admin-post action names.** 3.1.0 to 3.2.1 still
  answered them for cached pages. Purge any page cache when updating, or a
  cached form fails until it is purged.

### Fixed
- **A new install could take over another plugin's data.** 3.1 to 3.2.1 ran
  the move from the 2.x names on every new install, so a site where another
  plugin used a name on its lists, such as an `sd_donation` post type, would
  have had that plugin's posts, terms and meta renamed. 4.0 has no move.
- **Uninstall left options behind.** With "Delete all data on uninstall"
  on, options added since 3.1 survived: the settings version and the notice
  of switches turned on, the family-notification repair and its notice,
  and the date repair. Uninstall now reads a list of every stored name, and
  a test fails when the code writes one that isn't on it.
- **Copying the default product images overwrote uploads of the same
  name,** including an earlier copy another product still used.
- **30 strings reached translators without their translator comment,** or
  with another string's. Each was one of a pair of messages a ternary chose
  between. WP-CLI 3's `make-pot` drops a comment written before a branch, and
  gives a string the comment written inline on the line above in place of its
  own. Each message now has its own statement, and a unit test keeps the
  pattern out.

## [3.2.1] - 2026-12-01

### Security
- **Donors', families' and gifts' details were readable by anyone.** A
  memorial holds the family's email and postal address, the donor, the
  amount and the order, and every release before this one gave all of it
  to visitors:
  - in the Memorial Wall page's HTML, for every memorial it showed;
  - from the public Memorial list and get abilities, their Abilities REST
    routes, and `/wp-json/shelter-donations/v1/memorials`;
  - from the core REST API, which also listed every donor, donation and
    membership by name, anonymous gifts included.

  The public now sees a memorial's tribute and nothing else: the honoree,
  type, dedication, message, photo, date, candles and the donor's name
  (or "Anonymous"). Donors, donations and memberships are for
  administrators only in core REST.
- **A memorial that wasn't on the site could still be read** through the
  get ability, whether a draft, private, pending, trashed, refunded or
  password-protected. It now answers as if the memorial didn't exist, and
  candles can be lit only on a memorial on the site.
- **The memorial list's donor filter tied anonymous memorials to their
  donors.** It now works for administrators only.
- **An Editor could change or delete any record over the REST API.** The
  plugin's post types used WordPress's "post" capabilities. Every one is
  now the capability the plugin's own screens require, Manage Options.
- **Block bindings gave any record's fields to anyone who can write a
  post,** in a preview. They now give others only a published memorial's
  public fields, and a donor their own record.

Pages cached before this update still hold the old Memorial Wall: purge
the page cache after updating.

### Fixed
- **The forms, Memorial Wall and business slideshow broke on WordPress
  7.2** (December 8), which drops two deprecated Interactivity API
  behaviours. On 7.2-RC4, with no error anywhere:
  - every section the donation, memorial and membership forms hide showed:
    the business fields and tiers, the family-tier note, the logo preview
    and the anonymous-gift explainer;
  - no submit button disabled, so the membership and memorial forms could
    be sent before a tier or honoree was chosen;
  - the Memorial Wall's search highlight and the business slideshow's
    autoplay never ran.

  Each now works the same on 7.2 as on 7.1. The Memorial Wall's editor
  tip no longer uses the Tip component 7.2 deprecates, and no longer says
  visitors can search donor names: the wall searches honorees only.

## [3.2.0] - 2026-11-19

### Added
- **Quick Add for memorials.** A Quick Add button beside Add New on the
  Memorials list opens a screen for memorial gifts received by mail or in
  person.
  - **One or several at once.** Each memorial is created the way checkout
    creates one, so it counts toward the donor's lifetime giving, is filed
    under its year and appears on the memorial wall. No WooCommerce order is
    created.
  - **The donor:** someone on file, found by name or email, or a new donor
    by name, with an email if there is one. A new name with no email that
    matches a donor on file is asked about, rather than recorded twice.
  - **Per memorial:** in memory or in honor; person or pet; amount; the date
    received; a tribute; a campaign; whether to keep the donor's name off
    the memorial; and the family the donor asked to be told.
  - **No emails by default.** The donor's confirmation goes only when "Email
    the donor a confirmation" is ticked, and the family's only when "Email
    the family now" is.
  - **All or nothing.** One mistake adds nothing, and the screen comes back
    with what was typed and what to fix.

### Changed
- **The activity log shows an import as one entry.** A CSV import, a
  legacy memorial import or a Legacy Order Sync used to add one entry per
  record, which buried everything else: 275 of the development site's 357
  entries came from six test imports. Each run is now one line, such as
  "CSV import of spring-gifts.csv: 120 rows, 100 created, 20 skipped",
  with a link to the entries it wrote. A run left unfinished still shows,
  as started. (#37)
- **Every entry records where it came from:** checkout, a payment webhook,
  an admin screen, an import, a scheduled task, WP-CLI, the REST API or the
  website. The log can be filtered by it. (#37)
- **Entries store what happened, not a finished sentence.** The sentence is
  written when the log is shown, in the viewer's language, and a donor is
  stored by ID, not by name, so their current name is shown. Searching by a
  donor's name still finds their entries. Entries written before this
  update keep the sentence they were written with. (#37)
- **The activity log records admin tools, settings and edits.** (#36)
  - Purge, Backfill & Repair, Recalculate, Reset Sync Flags, Repair merged
    records, Apply past refunds, matching a refund, Product Sync repair,
    reprocessing an order and the daily renewal reminders are each one entry
    saying who ran it and what it changed, for example "Purged 41 records:
    Memorial". Each record a tool changed or deleted has an entry under it.
  - Settings show old → new values (anything that looks like a credential
    keeps its name only). Membership tiers, pet species and donor levels are
    logged too, and funds added, retired, restored or renamed.
  - An edit to a donation, membership, memorial or donor records each field
    with its old and new value, in one entry per record. A donor's entry names
    the fields without their values. Totals and flags the plugin maintains
    itself, and changes another entry already describes (a refund, a
    cancellation), are left out.
  - Deleting, trashing and restoring a record, a donor's profile or address
    being updated, each order of a Legacy Order Sync and each renewal
    reminder are recorded too.
- **You choose how long the activity log keeps entries.** Settings →
  General → Data Management has two periods: routine entries (gifts
  recorded, emails sent; 90 days by default) and admin actions (settings
  changes, Data Tools runs and what they changed, edits to records; 2 years
  by default). Each can be set to Forever. A cleanup that deletes anything
  says so in the log. The first cleanup after an update waits a day, so a
  site has time to choose. A period of 0 or less, which used to delete every
  entry, is ignored. (#38)
- **Tools → Export / Erase Personal Data cover donors.** Export includes a
  donor's profile, their gifts and the activity log entries about them.
  Erase removes their name, address and the IP address from those log
  entries, which stay so the log still says what happened. Donor and gift
  records are kept as financial records; the erase result says so, and an
  admin can delete the donor record if it must go. (#38)
- **An import's entries can be deleted** from the import's own view in the
  Activity Log: the import's own entry stays, and the deletion is recorded.
  A tool's entries can't be deleted, because they are the record of what an
  admin did. (#38)
- **Each record shows its own history.** Donation, membership, memorial
  and donor screens have a History panel listing the record's latest
  entries, including what imports and tools did to it, with a link to all of
  them in the Activity Log. A donor's history includes their gifts. (#39)
- **Activity Log entries link to the record and the order they're about,**
  and **Export CSV** downloads the current view: the same filters, every
  page, and cells starting with "=" made safe for spreadsheets. (#39)

- **Three feature switches now do what they say.** Allow Anonymous
  Donations, Enable Donation Dedications and Enable Memorial Family
  Notifications (Settings → General → Features) did nothing: the forms and
  the checkout kept offering all three. Turned off, each is now off on every
  form, whatever that form's own block settings say, and at checkout, and
  the cart ignores it if it's posted anyway. Gifts already marked anonymous
  stay anonymous, staff can still mark one by hand or notify a family from
  the memorial's screen, and orders placed earlier still show their values.
  Until #50 was fixed, saving another tab stored these switches as off, so
  the update turns each one stored as off back on, once: the site keeps
  offering what it always has, and a notice names what was turned on. (#49)
- **The Emails tab says where the sender is set.** The plugin's emails are
  WooCommerce emails, so their sender name and address are the ones under
  WooCommerce → Settings → Emails → Email sender options. (#49)

### Removed
- **The plugin's checkout fields.** (#57)
  - **Classic checkout:** they asked again for what the forms had already
    collected. The honoree's name was required there, then ignored.
  - **Block checkout** (WooCommerce's default): it never showed them.

  Each form now collects everything about its gift. Orders placed through
  the old fields are still read.

  Also gone is the classic checkout's "Support a Campaign (optional)"
  choice. A gift is attached to a campaign by the campaign's card or link,
  or by the donation form's own campaign setting.
- **The `starter_shelter_memorial_family_notification` action.** Notify
  Family fired it, and nothing listened to it. Code that wants to know when
  a family has been told should use `starter_shelter_family_notified`
  (memorial ID, recipient), which fires once the email has gone, from
  checkout or Notify Family. (#58)
- **Settings that did nothing.** (#49)
  - Email From Name and Email From Address. See the Emails tab.
  - Logo Moderation Notifications. No such email existed. Pending logos
    show on the dashboard and in the menu badge, as before.
  - Send Annual Giving Statements. Nothing sent statements automatically.
    The statement in My Account and the donors list's Send Statement action
    work as before.

  Their stored values are deleted when you update.
- **The donors list's View Dashboard action.** It read a setting no screen
  offered, so it never appeared. Had it appeared, it would have shown the
  admin's own dashboard: the Donor Dashboard shows the logged-in donor. (#49)
- **Five sections of `config/settings.json` nothing read:** `fiscal_year`,
  `currency`, `organization`, `features` and `defaults`. Their settings live
  under Settings, Shelter Details and WooCommerce. (#49)

### Fixed
- **Dates were read as UTC, so on a site west of UTC they were wrong.** The
  plugin stores dates in the site's local time, but read them as UTC and
  then showed them in the site's time zone. On a site in New York every
  date showed five hours early, and a day-only date showed as the day
  before (a membership ending March 1 "ended February 28"). Sites set to
  UTC saw nothing wrong. (#62)
  - **The editor saved the shift back.** Opening a donation and pressing
    Update, with nothing changed, moved it back five hours, each time. On a
    Pacific-time site, three saves took a gift from 08:04 to 16:04 the day
    before. Across midnight that moves a gift into another month or year.
    It also changed the date's format, which made the reports leave a gift
    out of the last day of a period. Saving a memorial dropped its time.
    And every save logged a date change nobody made.
  - **The data it wrote:** CSV imports shifted every date. New memberships
    could start, and renewals end, a day early. Data Integrity could file a
    memorial under the wrong year. Reports labelled each month's bar with
    the month before.
  - **Times shown:** the Activity Log and each record's History panel
    showed every entry hours off, eight in Los Angeles: the offset was
    applied twice. Logo Moderation's "Uploaded … ago" was off by the same.
    Renewal reminders were scheduled for 9 AM UTC, not 9 AM at the shelter.

  Dates are now read in the site's time zone everywhere. The editor
  changes a date only when you do. Dates earlier saves left in the wrong
  format are put right once, when you update. Times already moved by
  earlier saves can't be recovered.
- **Several Campaign Cards on one page all showed the last card's figures.**
  The page drew each card right, then, once it loaded, gave every card the
  last card's progress, total and donors. With three cards that read as two
  donation drives at "$0.00 raised, 0 donors, 18%". Two Donor Stats blocks
  on one page had the same fault. Each block now keeps its own figures.
  (#64)
- **The Donor Dashboard's "View All Gifts" link was a dead link**, to a My
  Account page that doesn't exist. It now opens Giving History. Its
  buttons, link and gift list also used class names its stylesheet didn't
  have, so the link sat under the buttons and the rows didn't line up.
  (#64)
- **The donor search on the donation, membership and memorial screens had
  no styles,** and showed as a plain box. (#64)
- **The block checkout lost a donation's dedication and a pet's species.**
  The plugin collected both only in checkout fields, which only
  WooCommerce's classic checkout shows, so on the block checkout nothing
  offered them.
  - **The donation form** now has an optional Dedication line. It follows
    Settings → General → Enable Donation Dedications, and each form can hide
    it.
  - **The memorial form** asks for the species when the gift remembers a
    pet.

  Both reach the order, and the record, with either checkout. (#57)
- **A family the donor asked to be told was never emailed.** (#58)
  - **At checkout:** the Memorial Family Notification email's condition read
    a field nothing stored, so it never went out, whatever the donor asked.
  - **From the Memorials list:** Notify Family, both the link and the bulk
    action, fired a hook no email listened to. It still said "Family
    notification sent", recorded the family as notified and logged it.
  - **The email itself:** its template would have stopped with an error had
    it ever been sent.

  Now the family is emailed at checkout when the donor asks. Notify Family
  sends the email, and if it can't, says why: no family email address, or
  the email is turned off in WooCommerce. A memorial counts as notified only
  once the email has gone, from either place, so a family emailed at
  checkout isn't offered Notify Family again.
- **Memorials marked "family notified" with no email sent are offered
  Notify Family again.** Before this fix only the broken action recorded
  that date, so every date stored says a family was emailed when they
  weren't. Updating clears those dates once. The memorials appear under
  Memorials → "Pending" family notifications, a notice says how many, and
  the activity log records it. (#58)
- **The memorial emails assumed the honoree had died.**
  - **The family email** told the family of someone honored while living
    that the gift was "in loving memory", with condolences. It now follows
    the gift: in memory of someone, or in honor of someone.
  - **Its default subject** is "A gift in tribute to …".
  - **The donor's confirmation** said "In Memory Of" whichever it was.

  (#58)
- **Reports' Fiscal Year ignored the Fiscal Year Start Month setting** and
  always ran from July 1. It now starts on the 1st of the month set. And
  with no year chosen, it used the calendar year, so from January until the
  start month it showed a fiscal year that hadn't begun, with nothing in it.
  It now shows the one today falls in. The same goes for the dashboard
  statistics and the Donor Stats block's Fiscal Year. (#49)
- **Every memorial was "created" twice.** Each memorial bought at checkout
  sent the donor two "Your memorial … has been created" emails, and its
  amount was added to the donor's lifetime giving twice. The legacy memorial
  import counted each memorial twice too. A memorial added in wp-admin was
  "created" as an empty draft and never when it was published, so it didn't
  count toward lifetime giving at all. Each memorial is now created once.
  Memorials entered in wp-admin or imported from history still email no one
  by themselves. Lifetime giving already stored is too high by the
  memorials counted twice: run **Data Tools → Recalculate** after updating
  to rebuild it from the records. (#53)
- **Saving one Settings tab reset the other.** The screen saves one tab at a
  time, and each save rebuilt every setting from that tab alone. Saving the
  Emails tab turned renewal reminders off (so the reminder emails stopped),
  set the reminder period back to 30 days, and cleared the Donation and
  Membership pages behind the donate and join links. Saving General emptied
  the Emails settings. A save now changes only the tab that was saved. A
  site that has saved the Emails tab should check Settings → General after
  updating, because values lost before this fix can't be recovered. (#50)
- **Data Tools → Purge never finished when a record was in the trash.** It
  deleted everything except trashed records, but counted them as remaining,
  so it kept asking for batches that deleted nothing. Trashed records are now
  purged too. (#36)

## [3.1.0] - 2026-11-17

### Changed
- **Stored data moves from the `sd_` prefix to `skdon_`.** WordPress.org asks
  for prefixes of at least four characters, and other plugins use `sd_`.
  Post types, taxonomies, meta keys, options, WooCommerce's saved email
  settings, the activity-log table and its cron event all move on the first
  request after updating. It happens before the plugin starts, so nothing
  ever runs against half-moved data. Meta is renamed only on the plugin's
  own records, logo attachments, products and orders, so another plugin's
  `_sd_` keys stay untouched. URLs, add-to-cart links, CSS classes and form
  field names do not change. A live 2.x site should follow
  `migration-scripts/MIGRATION-skdon-prefix.md`, which also covers rolling
  back (`wp shelterkit-donations migrate-prefix --reverse`). (#30)
- **The unread `_sd_date` copy of each donation's date is removed**, and
  memorials older than 1.1.2 get the five separate family-notification
  fields in place of the single nested value nothing else reads. (#30)

### Fixed
- **Refunded and cancelled gifts kept counting.** The plugin listened only
  for orders being paid, so a refund or cancellation left its donation,
  membership or memorial in Reports, Donor Statistics, the donor's lifetime
  giving and the annual giving statement. Now:
  - A gift refunded in full, or on an order that is cancelled or fully
    refunded, gets the status **Refunded**. It stays in the admin lists,
    keeps its amount for the history, and no total counts it.
  - A gift refunded in part counts for what the shelter kept; its original
    amount and the refunded amount are kept beside it.
  - A refund that names no order lines is applied when the order has one
    line. On an order with several, it is flagged, and **Data Tools → Order
    Records** asks which gift it returned.
  - Deleting a refund, or moving an order back out of Cancelled or
    Refunded, undoes the change.
  - Every change is in the activity log.
  - **Data Tools → Order Records → Apply past refunds** applies refunds
    and cancellations made before this release.

  Statements already sent are not re-sent. (#34)
- **The Donor Dashboard never showed the dashboard.** A donor saw "Loading
  your dashboard…" and nothing else: the block asked its script for a
  start-up step and two values that didn't exist, and the data it would
  have fetched came from routes that don't exist. Nothing on the dashboard
  changes after the page loads, so it is now rendered in full on the server
  and loads no script. Its gift count and "Donor Since" now come from the
  donor's records; they read stored totals nothing ever wrote, so it always
  said 0 gifts. (#42)
- **A donor's page broke on their second visit within the hour.** The
  plugin caches which donor record belongs to the logged-in user, and on a
  site without a persistent object cache the cached value came back in a
  form that stopped PHP with an error. The Donor Dashboard page, and any
  page with a block bound to the donor's details, then broke part-way
  through. (#42)
- **Campaign Progress lost its percentage, donor count and progress value
  for screen readers** as soon as the page's scripts loaded, and **its
  auto-refresh never ran**. With a refresh interval set, the figures now
  update in place. (#42)
- **Legacy Order Sync emailed donors about past gifts**, and so would CSV
  import, which creates records the same way. Every record sent the same
  email as a new gift: a donation receipt, "Your memorial … has been
  created", a membership welcome, a family notification. Records made from
  history now send nothing; checkout still sends every email.
- **Legacy Order Sync merged an order's second line into its first line's
  record.** An order with an individual and a business membership ended up
  with one membership holding the individual line's values; two gifts to
  different funds became one donation; a memorial could be taken over by
  another order from the same donor for the same honoree. Every record now
  carries the order line it came from, and the sync matches by line. **Data
  Tools → Order Records** lists the records earlier syncs merged and
  repairs them: each goes back to the line that created it, and the other
  line gets its own record. (#40)
- **A paid line from one of the plugin's products was skipped without a
  word when its SKU matched no product mapping**, and the order was logged as
  processed successfully; with no line matching at all, the order was not
  processed or noted. The plugin now knows its products by ID, so such a line
  is an error on the order and in the activity log, Data Tools → Order
  Records lists the order, and the dashboard counts it. (#35)
- **Reprocess recorded the lines that had already succeeded a second time.**
  A line that already has its record is now skipped.
- **Legacy Order Sync lost the tier of older, singular membership products**
  ("Shelter Membership - Family"), so those lines failed. It now reads the
  tier from that name form and from a `membership-type` attribute that names
  a tier. A line it doesn't recognise is now listed by name in the order's
  sync results and note instead of being passed over. The unused name
  patterns in `config/sync.json` are removed. (#13)
- **Export Selected did nothing on Donations and Memorials, and opened a
  blank "0" page on Memberships.** It now downloads the same CSV as the
  Export page, limited to the checked records. Like that page, it is
  offered only to administrators; editors can see the lists but not export
  donors' details. (#31)
- **Data Tools → Reset Sync Flags always said "Request failed."** It posted
  an action nothing handled. It now has a handler, and both it and the
  Legacy Order Sync screen use one shared reset. Resetting chosen orders no
  longer turns a negative id into a real order's. (#32)
- **Amounts follow the store's currency everywhere.** Server-rendered
  amounts used to be US dollars with US separators whatever the store was
  set to, and Donor Statistics' counter switched from "$50.00" to "$50" as
  it animated. Both now use WooCommerce's symbol, position, decimals and
  separators. (#28)
- **The blocks' shared settings never reached the page.** They were
  registered on an action WordPress never fires, so the client formatted
  money as "$" and the Campaign and Donor Dashboard stores requested
  `undefined…` instead of the REST API. (#28)
- **Donor Statistics' auto-refresh never ran.** Each refresh threw before
  its request. It now runs, asks for the block's own period, and keeps any
  figure the server doesn't send instead of dropping it to 0.
- **Uninstalling with "Delete all data" removed other plugins' settings.**
  It deleted every option and transient whose name began with `sd_`. It now
  deletes the plugin's own options by name, and also those still under the
  2.x names. (#30)
- **The donation, membership and memorial forms never showed a confirmation
  or an error.** They read each form's state through
  `state.forms['<form id>'].…`, which the Interactivity API cannot follow,
  so "Added to cart", "Please wait a moment" and every other message stayed
  hidden. The processing spinner never appeared, and the radio buttons
  loaded with nothing selected. The memorial form now starts on "In Memory
  Of" and "Person", and membership on "Individual". (#20)
- **The Donor Statistics block can now be inserted.** It never had an editor
  script, so it was missing from the inserter, and a page that already held
  one showed it as unsupported in the editor. It now has a sidebar for the
  period and which figures to show, plus a live preview. (#25)
- **Sites upgraded from 2.x stopped recording donations and memorials.**
  3.0.0 renamed two product SKUs along with the plugin, but existing
  products keep the SKU they were created with, so their order items were
  no longer recognised and were skipped with no error or order note. The
  2.x SKUs are restored, listed as frozen in CONTRIBUTING, and pinned by a
  test. (#16)
- **None of the blocks could be inserted on a fresh install.** Every editor
  script loaded before the packages it reads and threw. Each block now ships
  an `edit.asset.php` declaring its dependencies, which also lets editor
  strings be translated for the first time. (#17)
- **On classic themes the forms, walls and dashboard did nothing.** Their
  front-end modules never declared `@wordpress/interactivity`, so it was
  missing from the import map unless something else on the page (a block
  theme's Navigation block, WooCommerce's mini-cart) happened to add it.
  Each block now ships a `view.asset.php`. (#18)
- **The donation, membership and memorial forms showed a success tick,
  "Proceed to Checkout" and an empty error box before anything was
  clicked.** The stylesheet that hides them until needed was attached by a
  handle the 3.0.0 rename had changed, so it never loaded. (#19)
- The shared shelter-profile copy registered itself as 1.2.0 while carrying
  1.3.0 code, so it could lose version negotiation to an older sibling copy
  that drops fields on save. It now registers as 1.3.0, and
  `bin/check-versions.sh` fails if the two drift apart again. (#24)
- **The activity log missed most events.** Its table was only created when
  its screen was first opened, and it only listened inside wp-admin, so
  donations completed at checkout, by a payment webhook or from WP-CLI were
  never recorded. Activation now creates the table, existing sites get it
  on their next request, and the log listens on every request. Entries made
  outside wp-admin do not record an IP address, so donors' addresses are not
  stored. (#22)
- The activity log's 90-day cleanup never actually ran, because its
  callback was only registered in wp-admin and WP-Cron runs elsewhere. It
  now runs, so **entries older than 90 days are removed** on the first run
  after updating (the `starter_shelter_activity_log_retention_days` filter
  changes the period). The event is also cleared on deactivation and
  uninstall instead of outliving the plugin. (#22)
- **Gifts to most funds were never recorded.** The donation ability only
  accepted General Fund and Spay/Neuter Clinic, so a paid gift to any other
  fund was rejected when the order was processed. A fund with no matching
  product variation was quietly recorded as General Fund. The Donation
  Allocations setting is now the one list every part of the plugin uses: the
  form, the ability, the product variations (created for every fund, and
  linked by slug rather than by matching labels) and what is recorded, which
  is now the fund the donor chose. A fund that isn't on the list is refused
  at "Add to cart", before payment, instead of after. (#21)
- **Removing a fund now retires it** rather than deleting it: it leaves the
  donation form, while past gifts, reports and filters keep it. A saved
  fund's slug can no longer be edited, since past gifts are filed under it.
  Retired funds can be restored. (#21)
- "Spay/Neuter Program" (`spay-neuter`) and "Spay/Neuter Clinic"
  (`spay-neuter-clinic`) were one fund under two slugs. It is now
  `spay-neuter-clinic` everywhere. Saved settings, older forms and existing
  variations are carried over on the next admin page load, and the label you
  chose is kept. (#21)
- **The Product Sync notice no longer cries wolf.** It tested "virtual" on
  each variable product itself, which WooCommerce never treats as virtual,
  so every site carried four warnings that Repair could not clear. It now
  checks the variations, which is what decides whether checkout asks a donor
  for a shipping address, and Repair makes them virtual. (#23)
- **A product SKU that stops orders being recorded is now an error**, worded
  as such, instead of one warning among many. Repair sets the SKU back. If
  another product already has that SKU, Repair says so rather than
  guessing. (#23)
- The sync checker no longer expects an "In Honor Of" memorial variation.
  Honouring someone is a dedication, recorded separately, and memorial
  products need only Person and Pet. (#21)

## [3.0.0] - 2026-08-24

### Changed
- Two superseded editor assets removed (`block-editor.js`, `block-editor.css`);
  nothing referenced them. `memorial-panel.js` is kept as the record of a
  documented decision and is excluded from the build.
- **Renamed to ShelterKit Donations** (`shelterkit-donations`), joining
  ShelterKit Pets in the ShelterKit family. Public identity only: the
  plugin name, slug, text domain, directory, main file and repository. The
  `Starter_Shelter\` namespace, `STARTER_SHELTER_*` constants and `sd_` prefix
  are unchanged, as is every stored identifier — post types, taxonomies,
  `_sd_*` meta, options, cron hooks, the 12 `shelter-donations/*` block names
  and the 9 Interactivity store namespaces. Nothing in the database moves, so
  placed blocks keep rendering. Follow `migration-scripts/MIGRATION-3.0.0.md`.
- Author is now Jerome Wincek, matching the rest of the family.
- The annual statement's letterhead reads the shared shelter profile first and
  falls back to the WooCommerce store address only when that is blank.

### Added
- Eight screenshots, an icon and a banner for the WordPress.org listing.
- The build fails if the shared ShelterKit files carry a sibling plugin's text
  domain, and its leak guard is an allowlist of what may ship rather than a
  list of what may not.
- The shared `ShelterKit_Profile` class (`includes/shelterkit/`), carried
  byte-identically by every ShelterKit plugin and loaded by highest version —
  the Action Scheduler pattern. Adds a **Shelter Details** screen holding the
  shelter's name, address, contact details and tax ID in one option
  (`shelterkit_organization`) that every family plugin shares.
- `tax_id` on the shared profile, taking it to 1.2.0. It reads as a Donations
  concern because a receipt is where people see it, but it identifies the
  shelter: schema.org carries it as `Organization.taxID`, which the
  `AnimalShelter` emitter in ShelterKit Pets can consume, and a theme footer is
  the other obvious consumer.
- `Helpers\starter_shelter_tax_id()`, reading the shared profile and falling
  back to this plugin's own `org_ein` setting for installs that filled it in
  before the profile existed.

### Fixed
- **The shelter's details could be entered in two places.** Adopting the shared
  Shelter Details screen left this plugin's own Organization fields beside it,
  so name, address, phone and EIN each had two homes and nothing said which the
  receipts read. The fields are gone from the settings screen and a one-time
  migration carries what an install already had, filling only profile fields
  that are empty.
- **Every admin screen still said "Shelter Donations".** The rename was applied
  to the hyphenated slug, a pattern that cannot match the spaced display name,
  so the menu, page titles, dashboard widget and order meta boxes were all left
  on the old brand. 42 strings. The WooCommerce product name is deliberately
  unchanged: its title is copied into every order line item and the legacy-sync
  matcher keys off it.
- `ShelterKit_Profile::save()` merged into the stored option rather than
  replacing it, so an older copy of the shared class winning the version
  negotiation can no longer drop fields it does not declare.
- **The emailed annual contribution statement never showed the shelter's tax
  ID.** Both templates read `get_option( 'starter_shelter_ein' )`, an option no
  code path ever wrote — the settings screen saves to
  `starter_shelter_options['org_ein']`. Every emailed statement printed the
  literal `[EIN Number]`, and no amount of configuring could change it. The
  admin-printed receipt read the correct key, which is why the two receipt
  paths disagreed.
- A statement for a shelter with no tax ID recorded omits the line rather than
  printing a placeholder.
- ShelterKit Pets registered the shared Shelter Details screen whenever the
  profile class existed, rather than when its own copy won the version
  negotiation — so a site running two ShelterKit plugins would have seen one
  menu entry per plugin, all editing the same option. Both plugins now gate on
  `ShelterKit_Profile_Versions::winner()`, which is what the comment above that
  code already claimed.

### Added
- `bin/build-dist.sh` builds the runtime-only distribution package from
  `.distignore`, with a leak guard that fails the build if a development file
  reaches the output or a runtime file goes missing. CI, the release workflow
  and Plugin Check all consume the same package, so there is no second exclude
  list to keep in sync.
- `bin/check-versions.sh` verifies the version recorded in the plugin header,
  the `STARTER_SHELTER_VERSION` constant, `readme.txt`'s `Stable tag`,
  `CHANGELOG.md` and the `.pot` all agree, along with `Requires at least`,
  `Requires PHP` and composer's platform floor. WordPress.org serves whatever
  `Stable tag` names, so drift there ships the wrong version silently.
- `bin/check-screenshots.sh` verifies `screenshot-N.png` files pair with the
  readme's `== Screenshots ==` captions. The binding is positional, so a gap
  fails silently on the listing page.
- `bin/capture-screenshots.js` drives a browser over the admin screens and
  public blocks to produce screenshot drafts.
- `.github/workflows/release.yml` publishes on a version tag: validates version
  metadata and screenshots, runs the same gates as `main`, builds the package,
  deploys to WordPress.org SVN, and attaches an installable zip to the GitHub
  release. The SVN step is skipped until the repository secrets exist.
- CI gained a version-consistency job and a Plugin Check job. Plugin Check runs
  against the built package rather than the repository, so it sees what users
  receive.
- `.wordpress-org/` for the listing assets (icon, banner, screenshots), which
  SVN keeps as a sibling of `trunk/` rather than inside it.
- `readme.txt` gained a `== Screenshots ==` section.

### Fixed
- Admin settings redirects use `wp_safe_redirect()` rather than
  `wp_redirect()`.
- The four `SHOW TABLES LIKE` existence checks in the activity log, legacy sync
  page and order scanner go through `$wpdb->prepare()`, matching the one in
  `uninstall-cleanup.php` that already did.
- `readme.txt` declared `Tested up to: 7.0` against WordPress 7.1 — the only
  error Plugin Check reported. The plugin now reports zero.

### Changed
- `phpcs.xml` was shadowing `phpcs.xml.dist`. PHPCS prefers the former, which
  loaded only `PHPCompatibilityWP`, so `composer lint` had been passing while
  the entire WordPress standard — including every `WordPress.Security.*` sniff
  — was skipped. `phpcs.xml` is removed and `phpcs.xml.dist` is now a full
  `WordPress` ruleset whose exclusions are style-only and individually
  documented. Errors went from 17,878 under the intended ruleset to the
  security-sniff sites listed in the repository README.
- Roughly 520 mechanical style violations auto-fixed (trailing whitespace,
  embedded-PHP spacing, cast spacing, inline control structures). Indentation
  is unchanged — four spaces remains the house style and the indent sniff is
  excluded for that reason.
- `.distignore` matches `AUDIT-*.md` as a glob rather than listing the files by
  name, and now also excludes `README.md`, `CHANGELOG.md`, the build directory,
  `.wordpress-org/`, and three superseded editor assets that were never
  enqueued. `.gitattributes` was brought back in step with it.

## [2.0.1] - 2026-07-05

### Fixed
- WordPress 6.7+ "translation loading for the `shelter-donations` domain was triggered too
  early" notice on every admin request. `Meta_Boxes::init()` (running at `plugins_loaded`)
  eagerly built the meta-box config, whose projection translates manifest labels before the
  `init` action. Hook registration now uses a new keys-only
  `Field_Manifest::get_meta_box_post_types()` (never translates), and the translated config
  is built lazily on first access — the same pattern `List_Columns` already used.

## [2.0.0] - 2026-07-05

### Changed
- **Renamed the plugin's public identity to `shelter-donations`** ("Shelter Donations") in
  preparation for the first WordPress.org release, joining the `shelter-*` plugin family
  (shelter-pet-sync, shelter-events-wrapper). This is a **breaking release** for existing
  installs — follow `migration-scripts/MIGRATION-2.0.0.md` when upgrading a live site.
  - Text domain: `starter-shelter` → `shelter-donations` (plugin header, all gettext calls,
    translation template renamed to `languages/shelter-donations.pot`).
  - Main plugin file: `starter-shelter.php` → `shelter-donations.php` (existing installs must
    reactivate; the plugin directory must be renamed to `shelter-donations/` to match the slug).
  - Block namespace: `starter-shelter/*` → `shelter-donations/*` (12 blocks), including the
    Interactivity API store namespaces and block-binding sources. **Stored content that uses
    these blocks must be migrated** with `wp search-replace` — see the migration guide.
  - Editor bootstrap global: `window.starterShelterBlocks` → `window.shelterDonationsBlocks`.
  - WP-CLI command: `wp starter-shelter validate` → `wp shelter-donations validate`.
  - Display name, log prefixes, and metadata (composer, PHPCS ruleset, Plugin/Author URI)
    updated to the new identity; Author is now "VCPA Humane Society", crediting the
    organization the plugin was originally built for.
- **Unchanged on purpose** (no data migration needed): the `Starter_Shelter\` PHP namespace and
  `STARTER_SHELTER_*` constants (internal-only), all `starter_shelter_*` hook/filter/cron names,
  all `sd_*` option/meta keys and post types, and WooCommerce product/order data.
- Dist packaging: `.distignore` now also excludes dev artifacts (`phpcs.xml.dist`,
  `.editorconfig`, `.wp-env.json`, PHPUnit caches, `AUDIT-*.md`, `migration-scripts/`).

## [1.2.0] - 2026-06-23

### Added
- **My Account → Annual Statement** now produces a real, printable tax receipt. The "Print / Save as PDF" button opens a standalone, print-optimized contribution statement (no theme/account chrome) that auto-opens the browser print dialog — so members get a PDF via their browser with no server-side PDF dependency. It itemizes the year's donations, memorials, and memberships with a grand total, includes the organization details (from the WooCommerce store settings) and the donor's name/address, and carries a deductibility note that's filterable (`starter_shelter_receipt_tax_note`) so a site can add its EIN / 501(c)(3) language. The donor is resolved from the session, so a member only ever prints their own statement. (Previously the Print button just reloaded the full account page.)
- **My Account → Donor Dashboard** now has an editable **Contact Details** form (name, phone, mailing address), pre-filled from the donor record. Saving posts through the nonce-verified PRG handler and the owner-scoped `shelter-donors/update-profile` + `shelter-donors/update-address` abilities — completing the self-service set (previously the account area was entirely read-only).
- **My Account → My Memberships** now lets members manage their memberships directly: an **auto-renew toggle** and a **Cancel membership** action (with confirm) on each active membership, plus the existing Renew link (now pointing at the configured membership page instead of the site home). Both post through the same nonce-verified PRG handler, which checks the membership belongs to the current user's donor before acting; cancellation runs through the `shelter-memberships/cancel` ability. Cancelling clears the term so the member also drops off the public Members Wall.
- **My Account → My Memberships** now lets a member control their public recognition: a "List me on the public Members Wall" preference (opt-out model) that members can toggle themselves. This is the self-service counterpart to the Members Wall — previously a member had no way to opt out. Posts back via a nonce-verified PRG handler that resolves the current user's own donor (so a user can only change their own record), sets `is_anonymous` across their memberships, and the recognition-wall ability honors it immediately. Logic lives in WooCommerce-free `My_Account::set_recognition_preference()` / `is_listed_publicly()` (integration-tested).
- New **Members Wall** block (`starter-shelter/members-wall`) — a static (SSR, no-build) tiered recognition wall of active members who haven't opted out, grouped into membership-level sections ordered highest-first. Business members show their approved logo (toggleable) and link to their website; individuals show their display name. Inspector controls: group-by-tier, show-logos, columns, max-items. Backed by a new public read ability `shelter-memberships/recognition-wall` (active + not anonymous; resolves business name or donor display name; sorts by tier amount then name). **Opt-out model:** members appear unless `is_anonymous` is set — so placing this block publishes the names/logos of all current active members. Renders nothing on the front end when no members qualify.
- New **Business Member Slideshow** block (`starter-shelter/business-slideshow`) — a no-build, Interactivity-API (WP 6.9/7.0) carousel of active business members with an approved logo. All eligible members are server-rendered into a CSS-transform track and rotated client-side (no fetch/loading state); off-screen slides are `inert` for correct tab order and screen-reader behavior. Autoplay pauses on hover/focus, respects `prefers-reduced-motion`, and offers prev/next + play-pause + dot controls; an explicit pause isn't overridden by hover. Each logo links to the member's website (`target="_blank" rel="noopener noreferrer"`) when set; the business-name caption is an optional block attribute (plus autoplay toggle, interval, and max-items in the inspector). Backed by a new public read ability `shelter-memberships/business-directory` (active + `membership_type=business` + `logo_status=approved` + resolvable logo, sorted by business name) and a new `logo_url` computed field on `sd_membership` (mirrors the memorial `photo_url`). Renders nothing on the front end when no members qualify.
- Memorial wall now has a **Dedication filter** dropdown (All Dedications / In Memory Of / In Honor Of) alongside the existing Type (person/pet) filter — the two axes are independent and compose. Mirrors the type filter end-to-end: `shelter-memorials/list` gained a `dedication` input (`all`/`memory`/`honor`), `list_memorials()` adds a `dedication_type` query constraint, and the block render + Interactivity store thread it through the `memorial-dedication` URL param (server re-render on change, bookmarkable, carried through pagination + load-more, and reset by Clear). No new block attribute — the control defaults to "all".
- PHPUnit test suites (PHPUnit 9.6 — the version the WordPress core test framework supports) with CI jobs across the PHP 8.1–8.3 matrix. The manifest validator checks structural contracts statically; these tests cover runtime behavior it can't see.
  - **Unit suite** (`composer test`, `unit-tests` job): pure functions, no WordPress bootstrap — the memorial/dedication helpers (`normalize_memorial_type`, `normalize_dedication_type`, `get_memorial_type_label`, `get_dedication_type_label`) and `Donor_Lookup::sanitize_display_name`. The few WP functions these call (`__`, `wp_strip_all_tags`) are stubbed in `tests/bootstrap.php`; runs in ~15ms with no database.
  - **Integration suite** (`composer test:integration`, `integration-tests` job): boots a real WordPress 7.0 + MySQL (no WooCommerce — the code under test is WC-free and the plugin self-guards) and exercises the create/list data flows across all three entities: memorials (donor display-name preference, dedication persistence + filter, anonymous path, hydrator computed labels, CSV Dedication column), donations (allocation default + override, anonymous, donor lifetime-giving accumulation, pre-resolved donor_id, campaign attach, list-by-allocation), and memberships (tier/type/amount, +1-year term, tier-amount fallback, business fields, lifetime giving, and renewal extending an active term + recording the order). Also covers the SQL aggregation reports — `shelter-donations/get-stats` (totals, count, distinct-donor count, average, by-allocation breakdown, campaign scoping), `shelter-reports/dashboard-stats` (cross-entity roll-up of donations / active+new memberships / memorials / donor totals), and the type-aware `shelter-reports/campaign-progress` (donation-drive raised vs membership-drive member-count, goal/progress/remaining math, tier filtering, the 100%-cap, and is_active) — the hand-written SUM/COUNT queries the Query builder can't express and where a silent miscount would hide. Backed by `bin/install-wp-tests.sh`, a curl-based (no-svn) installer for the WP test library; see `tests/README.md`.
  - Tooling: `phpunit/phpunit ^9.6` in `require-dev`; `config.platform.php` pinned to 8.1.0 and `composer.lock` committed for reproducible CI; the CI `integration-tests` job runs against a MySQL service container.
- `dedication_type` (In Memory Of / In Honor Of) is now surfaced on the display layers, not just stored. Three places: the **memorial wall** block shows it as an eyebrow label above each honoree name (both the SSR fallback and the Interactivity client template); the admin **Memorials list table** shows it as a sub-line under the Type (Person/Pet) badge; and the **memorial CSV export** gains a "Dedication" column. Driven by a new `dedication_type_label` computed field on the `sd_memorial` manifest (mirroring `memorial_type_label`), backed by two new helpers `Helpers\normalize_dedication_type()` and `Helpers\get_dedication_type_label()`. Legacy rows with an empty `_sd_dedication_type` read as "In Memory Of" (the field default).
- Memorial admin edit screen now exposes the memorial-form's two orthogonal axes — **Dedication** (In Memory Of / In Honor Of) and **Honoree Type** (Person / Pet) — as separate fields in the (classic) meta box, instead of the single conflated `human/pet/honor` select. Rendered declaratively from the manifest. (An alternative block-editor sidebar UX exists in `assets/js/memorial-panel.js` but is parked/un-enqueued — see that file's header for why and how to revive it.)
- New first-class `dedication_type` memorial field (`memory` / `honor`, default `memory`, `show_in_rest`). Wired end-to-end: manifest field + `shelter-memorials/create` input + `create` ability persists `_sd_dedication_type` + product input-mapping reads `_sd_dedication_type` from cart/order item meta. This **closes a data-loss gap**: the memorial-form already collected the customer's In Memory / In Honor choice and the cart handler saved it to order-item meta, but it was never mapped into the memorial post — so the wall couldn't distinguish a memorial from an honorarium. New memorials (customer-submitted and admin-entered) now persist it.
- New `shelter-reports/campaigns-progress` (plural) batch ability returns campaign-progress entries for many campaigns in 2-3 SQL queries: one GROUP BY for donation totals, one GROUP BY for membership counts, plus a `update_termmeta_cache` prime. Per-campaign tier_filter falls back to a focused count (rare path). Reports → Campaigns tab now uses this single call instead of N invocations of the singular `shelter-reports/campaign-progress`; the singular version stays as-is for one-off lookups (e.g., campaign-card).
- `shelter-reports/campaign-report` ability is now type-aware. Donation drives return `{ progress: { total_raised, ... }, donations: [...] }` (unchanged shape); membership drives return `{ progress: { member_count, percent_of_goal, remaining }, memberships: [...] }`. The per-campaign CSV export on the Reports → Campaigns tab now produces a membership-shaped CSV (Member / Email / Tier / Type / Start / End / Status / Amount) for membership drives, and an enriched donation CSV (Date / Donor / Email / Amount / Allocation) for donation drives. The summary block at the top of the file now also shows campaign type and uses "Joined" instead of "Raised" for membership drives.
- Reports campaign filter now also scopes the stats cards and donation-trend chart (previously only per-record tables filtered). Three additional abilities gained a `campaign_id` input property and accompanying SQL: `shelter-donations/get-stats`, `shelter-reports/dashboard-stats`, `shelter-reports/donation-trend`. Each adds an `INNER JOIN wp_term_relationships + wp_term_taxonomy` only when `campaign_id > 0`, then constrains `tt.term_id = %d`. Donor totals (lifetime / new-in-period) deliberately stay unfiltered — donors aren't directly campaign-tagged; we'd need a transitive join through donations/memberships which changes the metric's meaning. Notice copy under the filter now reflects the new scope.
- Reports tabs (Donations, Memberships, Memorials) now have a Campaign filter dropdown. Picking a campaign filters the per-record table to that campaign's conversions; stats cards remain period-wide for comparison and the page surfaces a notice clarifying the scope. The CSV Export carries the filter through (filename suffix `-campaign-{id}`). To support this, `shelter-memberships/list` and `shelter-memorials/list` gained a `campaign_id` input property and the callbacks now thread it into `Query::for(...)->whereInTaxonomy('sd_campaign', ...)`. `shelter-donations/list` already supported the param.
- `membership-form` editor inspector now exposes a Campaign picker, mirroring `donation-form`. Behaves identically: admin-set value wins over URL auto-tagging, no campaign locking when the picker is unset.
- Auto-tag donations and memberships to a campaign via `?campaign={id}` in the page URL. New helper `Helpers\resolve_campaign_id_from_request()` reads the query var, validates it against `sd_campaign`, and returns the term ID (or 0). `donation-form` and `membership-form` block renderers now use it as a fallback when no `campaignId` block attribute is set, so a click through campaign-card lands on the form page and the resulting donation/membership is attached to the originating campaign — the existing cart→order→ability `_sd_campaign_id` plumbing carries it through. `membership-form` gained a `campaignId` attribute (it had none), state/context wiring, "Supporting: {name}" badge, and `campaign_id` is now appended to its cart-submission formData.
- New `donation_page` and `membership_page` settings (Settings → General → Pages). `campaign-card` uses them to build the CTA target — donation drives link to the donation page, membership drives link to the membership page, both with `?campaign={id}` appended. Same settings replace the hardcoded `home_url('/donate/')` in `donor-dashboard/render.php` and `class-my-account.php::render_no_donor_message()`. When a page is unset the button is hidden rather than emitting a broken link, so admins notice the missing CTA and configure it. Two new helpers: `Helpers\get_donation_page_url()` and `Helpers\get_membership_page_url()`.
- `campaign-card` block now has an editor inspector: campaign picker (sourced from `window.starterShelterBlocks.campaigns`), display-option toggles (goal / raised-or-joined / donors / end date / donate button), and a progress-bar color swatch. Server-side render in the canvas previews the selected campaign.
- `campaign-card` button label is now type-aware: "Donate Now" on donation drives, "Join Now" on membership drives.
- `campaign-card` editor preview now loads the block's style.css (via new `editorStyle` declaration in block.json), so the progress bar and stats render the same in the editor as on the frontend.

- **My Account → My Candles** — a new sub-section listing the memorials a member has lit a candle for (a personal "memorial garden"), linking to each. Candles are a permanent tribute (no expiry); candles lit while logged out merge into the member's account on login (`merge_anonymous_candles_on_login`). User-scoped, so it works even for a logged-in visitor without a donor profile.
- **Full data backup (CSV ZIP)** on the Import / Export page — a "Download full backup" button bundles the donors / donations / memberships / memorials CSVs plus a README into one ZIP (`admin_post_sd_export_all`). Intended before uninstalling with delete-data enabled. (A hard export gate inside `uninstall.php` isn't possible — plugin deletion runs server-side with no way to stream a download — so the backup lives in the plugin UI.) `Csv_Exporter::build_csv()`/`build_archive()` expose the CSV content for bundling.
- **"Delete all data on uninstall" setting + `uninstall.php`.** Data is **preserved by default** — donation/membership/memorial/donor records are financial and tribute data, so uninstall never deletes them unless an admin explicitly opts in (a new Data Management setting, off by default, that warns to back up first). When enabled, the purge removes plugin-owned data only — the four CPTs + meta, the three taxonomies' terms, the activity-log table, `sd_*` options + the settings blob, candle user-meta, and transients — and always keeps WooCommerce products (referenced by orders) and the media library. Cleanup lives in `includes/uninstall-cleanup.php` (core/`$wpdb` only, network-aware).
- **WooCommerce HPOS compatibility** is now declared (`custom_order_tables` via `FeaturesUtil::declare_compatibility` on `before_woocommerce_init`). The plugin already read/wrote orders through the `WC_Order` API and branched on `OrderUtil` for its one raw order query, so it was HPOS-safe — declaring it stops WooCommerce flagging the plugin as incompatible and unblocks admins enabling HPOS.
- **WooCommerce-enabled test lane** (`composer test:wc`, `wc-tests` CI job): boots real WooCommerce and installs its tables (`bin/install-woocommerce.sh`), then exercises the order pipeline against the live WC runtime — the cart→order-item-meta **write** half (`save_cart_item_to_order`), the order→entity **read** half driven by a real status transition (which also satisfies the create abilities' `internal` permission), the no-double-process guard, and checkout-field save. Complements the WC-free integration suite.
- Backup **restore now round-trips campaign associations and logo/photo references.** Memberships and memorials gained a "Campaign" export column (donations already had one); on import the campaign is relinked by **name** (find-or-create the `sd_campaign` term) since term/post IDs change on restore. Memberships export/import a "Logo Attachment ID" and memorials a "Photo ID"; same-site restore relinks because the media library is preserved. Still **not** auto-restored: campaign goals/end-dates, candle counts, the activity log, and settings (documented in the backup README and the Import/Export UI).
- Memorial admin edit screen now exposes the **Family Mailing Address** and **send-physical-card** fields. The memorial form already collected them (and they have canonical flat storage read by the family-notification email), but the admin meta box omitted them, so an admin couldn't see or set them.

### Changed
- `My_Account::get_current_donor_id()` is now memoized per request (a non-persistent object-cache group). It runs an uncached `sd_donor` meta query and is called on every account page by the menu filter, the sub-nav, and each rendered section; the lookup body moved to `lookup_donor_id()`.
- My Account donor area is consolidated under a single **"My Giving"** menu item instead of five separate top-level account-menu entries (Donor Dashboard, Giving History, My Memberships, My Memorials, Annual Statement). The sub-sections now live in an in-page **sub-navigation** (tab bar) rendered on each donor page with the current section marked active, and "My Giving" stays highlighted in the WooCommerce account menu across all of them. Declutters the account menu; all endpoints remain registered and directly linkable.
- My Account endpoints are now real, overridable template files under `templates/myaccount/` (`donor-dashboard`, `giving-history`, `my-memberships`, `my-memorials`, `annual-statement`) instead of a ~400-line inline `switch` in `My_Account`. `render_template()` already preferred a theme override (`yourtheme/starter-shelter/myaccount/<name>.php`) then the plugin file; the dead inline fallback (`render_inline_template`) is removed. Markup is unchanged — themes can now customize the donor account UI without touching the plugin. (Each template runs in the plugin's WooCommerce namespace; overrides should keep the `namespace`/`use` header or use fully qualified function names.)
- Reports → Campaigns tab rebuilt on the type-aware `shelter-reports/campaign-progress` ability. New columns: Type (donation drive / membership drive pill), Goal (formatted per type — `$X` vs `Y members`), Progress ("$3,200 / $5,000 (64%)" or "75 / 100 members (75%)" with a fill bar), Ends (formatted end date), Status (Active / Ended pill), Actions. Replaces the previous table that hard-coded `_sd_goal` + a custom `get_campaign_raised()` helper (now removed) and surfaced `$campaign->count` mislabeled as "Donations" — that count was actually all-type post attachments. The tab now also displays a small note that it shows lifetime progress, since the page-level period selector doesn't apply per-campaign.
- `List_Columns` column configuration is now built lazily on first access instead of during plugin bootstrap, so `__()` calls no longer run before the `init` hook.
- `validate_item_meta()` return type relaxed from `true|WP_Error` to `bool|WP_Error`; the `true` literal type requires PHP 8.2+ and the plugin still declares an 8.1 floor.
- `campaign-card` block.json: removed `"ancestor": []` (empty array meant "no valid ancestors", hiding the block from the inserter even though it was registered). Added `"editorScript": "file:./edit.js"`.
- `campaign-card` donate button no longer carries `wp-element-button`, so themes stop overriding the configured `progressBarColor`. Added `box-sizing: border-box` to the card and descendants to prevent the full-width button overflowing the card (root cause: `width: 100%` + `padding: 0.875rem 1.5rem` under default `content-box`).

### Fixed
- My Account membership CTAs no longer link to the site home. The "Rejoin" (past membership) and "Become a Member" (no memberships) buttons now use the configured membership page (`Helpers\get_membership_page_url()`) and are hidden when no page is set — matching the campaign-card behavior of not emitting a broken link. The Giving History empty state gained a "Make a Donation" CTA (to the configured donation page) instead of a dead end.
- Object/array entity fields (e.g. donor `address`, `communication_preferences`) now hydrate correctly. `Entity_Hydrator` reads all meta in one bulk `get_post_meta( $id )` call, which returns PHP-serialized strings, but the array caster only ran `json_decode` — so every object field hydrated to `[]` (the donor address showed empty in My Account, computed `formatted_address` was blank, etc.). The caster now `maybe_unserialize`s first, falling back to JSON. Surfaced while building the My Account profile editor.
- The `owner_or_admin` ability permission now resolves ownership from an entity post id (`membership_id` / `memorial_id` / `donation_id`) via the post's donor, not only from a `donor_id`/`user_id` in the input. Previously an owner-scoped ability whose input is an entity id — e.g. `shelter-memberships/cancel` (input `membership_id`) — could never pass for a non-admin, so members couldn't self-cancel; admin still always passes.
- Membership `is_anonymous` is now persisted and hydrated. It was accepted in the membership ability/checkout schema (a shared field) but `create()` never wrote `_sd_is_anonymous` and the entity didn't declare it, so it was a read-with-no-writer — a member could never actually opt out. Now declared on the `sd_membership` entity (mirrors `sd_memorial`) and written by `create()`, so the public Members Wall can honor it.
- Memorial wall paged pagination is now consistent after client-side filtering. Two issues: the "Page X of Y" label was static server-rendered text (no binding), so it kept showing the unfiltered total (e.g. "Page 1 of 4" with 2 results) — it's now bound to live state. And the nav's `hidden` binding never took effect because `.sd-pagination--paged { display: flex }` overrode the `[hidden]` attribute, so the (correctly disabled) pager stayed on screen for single-page result sets; added a `.sd-pagination[hidden] { display: none }` rule. The nav is also now rendered whenever pagination is enabled (with the correct initial `hidden` state) rather than only when the initial set spans >1 page, so broadening a shared filtered URL can reveal it.
- Memorial wall loading state now stays visible for the whole request instead of clearing after ~1s while the old grid lingers. Filtering, search, and paged pagination now fetch results from the Abilities REST endpoint and replace the grid client-side (the same path "Load More" uses) rather than going through the Interactivity Router, whose `navigate()` resolved a beat before the swapped content painted — decoupling `isLoading` from the actual fetch. The URL is still kept in sync via `history.pushState` (a `popstate` listener reloads on back/forward so the rendered filters match the URL). This also fixes a latent bug in that REST call: it used `POST` to `…/shelter-memorials%2Flist/run`, but the read-only list ability requires **GET** with `input[...]` query params and a literal slash in the route — so the previous call (and Load More) returned 404/405. The REST base + nonce now come from the block context instead of a `wpApiSettings` global that isn't enqueued on the frontend.
- Memorial wall **"In Memory Of" dedication filter** now returns legacy memorials whose `_sd_dedication_type` was never written. Those rows display as "In Memory Of" (the normalize-on-read default) but the filter used a strict `_sd_dedication_type = 'memory'` equality, so they were excluded — making the filter look like it only worked for "In Honor Of" (which always has an explicit value). New `Query::whereDefaulted()` matches the value OR a missing/empty meta when the value is the implicit default; `list_memorials()` and the wall's SSR fallback use it for the dedication filter.
- Memorial wall now gives visible feedback while a filter/search/pagination is applying: the results count announces "Updating…" (it's an `aria-live` region, so screen readers hear it too), the grid sets `aria-busy`, and the filter controls are disabled with a wait cursor for the brief navigation. (The grid already dimmed with a spinner overlay; this makes the in-flight state unmistakable and prevents racing filter changes.)
- `shelter-donations/create` and `shelter-memberships/create` no longer emit a PHP 8 "Undefined array key" warning on the pre-resolved `donor_id` path (importers/sync). Both built the post title from `$input['donor_name'] ?? $input['donor_email']`, but that path supplies neither; the title now falls back to the donor record's title via `get_the_title( $donor_id )`. Surfaced by the new integration tests.
- Memorial donor display name now reflects the name entered on the tribute form. `create` set the memorial's denormalized `_sd_donor_display_name` from the resolved donor record's `_sd_display_name`, but `get_or_create_donor` doesn't overwrite an existing donor's display name — so a returning billing email showed the stored donor name instead of what the giver typed for that tribute. Now prefers the supplied `donor_name` (sanitized the same way the donor record is), falling back to the donor record only when no name was supplied.
- Per-campaign CSV export filename no longer embeds the page-level period selector's default value ("month"). The Campaigns tab is inherently lifetime + per-campaign — period doesn't apply. Filenames are now `shelter-campaign-{id}-{date}.csv` instead of `shelter-campaign-month-campaign-{id}-{date}.csv`.
- `shelter-reports/campaign-report` was reading `get_term_meta( $campaign_id, 'goal', true )` instead of the prefixed `_sd_goal` — the goal field was silently null for every campaign report, leaving `percent_of_goal` and `remaining` null in every CSV summary block. Now reads the canonical key (matching `campaign_progress` and the `Campaign_Admin` term-meta writer).
- `List_Columns` row layout no longer scrambles after Quick Edit. `register_columns()` and `register_sortable()` called `get_current_screen()` to disambiguate post type, but that global is null during `wp_ajax_inline_save()` — the filter then fell through to WP's default columns (`cb`, `title`, `date`), and the AJAX-returned row HTML didn't match the 8-cell table on the page. Filters now capture `$post_type` in a closure at registration time, removing the screen lookup entirely.
- Resolved "Translation loading was triggered too early" notice from `List_Columns::init()` running on `plugins_loaded` (same root cause as the 1.1.1 `Checkout_Fields` fix).
- WC Blocks mini-cart now refreshes after a form submit without requiring a page reload. The plugin was firing only `wc-blocks_added_to_cart` (the success event), but WC's mini-cart frontend uses a two-phase lazy-load — only `wc-blocks_adding_to_cart` is wired up initially, and the success listener isn't registered until the bundle finishes loading. Now firing both events (`adding_to_cart` before the fetch, `added_to_cart` on success with explicit `detail.preserveCartData: false` so the mini-cart refetches via the WC Store API).
- CI: `php -l` matrix step ran `find ... | grep -v 'No syntax errors'`, which exits non-zero on success — the job was reporting a clean codebase as a failure. Switched to `xargs -n1 php -l` so the step actually validates 8.1–8.3 compatibility.
- CI: added `phpcs.xml` (PHPCompatibilityWP ruleset, `testVersion=8.1-`); the `PHPCS Lint` job had been exiting 2 (usage error) every run because no config file was present.
- My Account **Annual Statement** year selector no longer disagrees with the rendered statement. The default was the prior (completed) tax year, but the dropdown only lists years that have contributions — so on a site whose gifts are all in the current year, the selector showed one year while the body rendered another ("$0.00") and the member's real totals were hidden. The default now falls back to the most recent year with data, and the resolved year is always present in the selector.
- **Order processing is guarded against concurrent double-processing.** The processed-flag check was check-then-set, so duplicate gateway webhooks — or a webhook racing an admin status change in a separate request — could each create a full set of donation/membership/memorial records. Processing now runs under a per-order MySQL advisory lock (`GET_LOCK`) with a fresh, HPOS-aware in-lock re-check of the processed flag.
- The **memorial create ability now assigns its campaign term** (`wp_set_object_terms`). Donations and memberships already did; memorials accepted `campaign_id` in the input schema but never attached the term, so a memorial could not belong to a campaign at all. Surfaced by the backup round-trip tests.
- **Block accessibility.** The Business Slideshow slide-picker used an invalid ARIA pattern — `role="tablist"` with `aria-selected` on plain `<button>`s and no tabs/tabpanels/`aria-controls` (and `aria-selected` is invalid on a button). It's now a labelled `role="group"` using `aria-current` for the active slide (consistent with the carousel's own roles). Members Wall tier sections are now labelled by their heading (`aria-labelledby`).

### Security
- **CSV / formula injection** neutralized across all exports (reports, entity exports, the import error/template files). A user-controlled cell beginning with `=`, `+`, `-`, `@`, tab, or CR (e.g. a donor or campaign name like `=HYPERLINK("//evil","x")`) is prefixed with a single quote so it can't execute when an admin opens the file in Excel/Sheets; genuine numbers are untouched. New `Helpers\esc_csv_field()` / `fputcsv_safe()` route every `fputcsv()` call.
- **Anonymous-donor privacy.** The public Business Directory now honors the recognition opt-out (`is_anonymous`) like the Members Wall already did — an opted-out business is no longer exposed there. And the public memorial-wall search no longer matches the donor's name, so a visitor can't confirm an anonymous gift by searching the giver's name; search targets the honoree (the public subject) only. Donors still find their own (incl. anonymous) memorials privately via My Account.
- **Memorial candle anti-abuse is now enforced.** `has_anonymous_candle()` — the documented per-IP guard — was defined but never called, so an anonymous visitor could clear the `sd_candles` cookie to re-increment a memorial's candle count without bound (throttled only to 1 per 2s). The server-side IP-hash transient is now authoritative for anonymous toggles; the cookie is a display hint only.
- Removed a dangling `wp_ajax_sd_quick_stats` registration that pointed at a non-existent handler (would fatal if invoked) — found during an AJAX / `admin_post` authorization audit that otherwise confirmed every state-changing handler is both nonce- and capability-guarded.

## [1.1.1] - 2026-04-07

### Added
- Interactive "light a candle" feature on the memorial wall: per-user candle state, optimistic UI toggle, REST-backed persistence, server confirmation with rollback on failure.
- `LICENSE` file (GPL-2.0+).

### Changed
- Memorial wall candle interactivity moved into the `starter-shelter/memorials` Interactivity store so per-item `data-wp-each` context is available to the toggle action and derived state. The `starter-shelter/candles` namespace is now state-only (lit-list), seeded server-side via `wp_interactivity_state()`.
- Checkout field definitions in `Checkout_Fields` are now built lazily on first access instead of during plugin bootstrap, so `__()` calls no longer run before the `init` hook.
- Memorial wall block now omits empty filter keys from `shelter-memorials/list` ability input to satisfy schema validation, instead of passing `null` for `year`/`search`.

### Fixed
- Resolved "Translation loading was triggered too early" notice from `Checkout_Fields::init()` running on `plugins_loaded`.
- Resolved "Missing callback for ability" warnings for `shelter-{donations,memberships,memorials}/list` by adding explicit `callback` overrides in `config/abilities.json` (the auto-derived function name `list` collided with a PHP reserved keyword).
- Memorial wall block returning zero items when querying via the `shelter-memorials/list` ability (schema validation rejected `null` filter values).
- Removed the temporary `error_log` debug call in `register-bindings.php` left over from binding development.

## [1.0.0] - 2026-XX-XX

### Added
- Config-driven architecture with JSON definitions for entities, abilities, products, emails, and post types.
- Core infrastructure: Config loader with `$ref` resolution, Entity Hydrator, Query builder, CPT Registry.
- WordPress 6.9+ Abilities API integration with 16 registered abilities across donations, memberships, memorials, donors, and reports.
- WooCommerce integration: Product Mapper, Order Handler, Checkout Fields, Cart Handler, My Account endpoints.
- Four variable WooCommerce products: General Donations, In Memoriam Donations, Individual Memberships, Business Memberships.
- Custom post types: `sd_donation`, `sd_membership`, `sd_memorial`, `sd_donor`.
- Nine custom blocks: donation-form, membership-form, memorial-form, memorial-wall, memorial-archive, campaign-card, campaign-progress, donor-dashboard, donor-stats.
- Block Bindings sources for shelter post data, post meta, term data, and pattern overrides.
- Interactivity API stores for memorials, donations, memberships, campaigns, and donor dashboard.
- Config-driven WooCommerce email integration with HTML and plain-text templates.
- Admin pages: Settings, Reports, Dashboard Widget, Logo Moderation, Import/Export, Legacy Order Sync, Data Integrity, Activity Log.
- Auto-generated meta boxes from entity config.
- Custom list table columns for all CPTs.
- CSV import/export with validation and legacy memorial parsing.
- Legacy order sync tooling for migrating historical WooCommerce orders.
- Membership renewal reminder cron job.
- REST API controller for ability-backed endpoints.
- Block editor enhancements: custom block category, editor-only assets.
- Single memorial template (block-based and classic fallback).
