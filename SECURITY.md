# Security policy

## Reporting a vulnerability

Please report security problems privately, through GitHub:
**[Report a vulnerability](https://github.com/jwincek/shelterkit-donations/security/advisories/new)**
(the Security tab of this repository). Please do not open a public issue, pull
request or forum post for anything that could put a site or a donor at risk
before it is fixed.

A useful report says:

- the plugin version, and the WordPress, WooCommerce and PHP versions;
- what an attacker can do, and what they need first (logged out, a customer
  or subscriber account, a shop manager);
- steps to reproduce it, ideally on a fresh install with only WooCommerce and
  this plugin active.

Reports are handled by the maintainer. You will be credited in the advisory
and the changelog unless you would rather not be. If you hear nothing after a
reasonable time, the WordPress.org Plugins Team can be reached at
plugins@wordpress.org for plugins listed there.

## Supported versions

Only the latest release receives security fixes. Updating is the fix.

## What is public by design

Some things are readable by anyone on purpose, and are not vulnerabilities in
themselves:

- **Published memorials**, the tribute a donor chose to make public: the
  honoree's name, the kind of memorial, the pet's species, the dedication, the
  tribute message, the photo, the date, the candle count, and the donor's
  display name, which reads "Anonymous" for an anonymous gift. They appear on
  their pages, through `GET /wp-json/shelter-donations/v1/memorials` and
  through the `shelter-memorials/list` and `shelter-memorials/get` abilities.
  Password-protected memorials are not public.
- **Candles.** Anyone can light a candle on a published memorial, and the count
  is public. Which candles a visitor lit is not shown to anyone else.
- **Campaigns and totals**: each campaign's name, description, goal, amount
  raised, progress, donor and member counts and end date, through
  `GET /wp-json/shelter-donations/v1/campaigns` and the
  `shelter-reports/campaign-progress` ability, and the site-wide total and
  donor count through `GET /wp-json/shelter-donations/v1/stats`. These are
  totals; no single gift is shown.
- **Giving options**: the funds a gift can go to, and the membership levels
  with their prices.
- **The member recognition wall and business directory**: active members who
  have not opted out, with their display name and level, and for business
  members an approved logo and their website.
- **Adding a gift or a membership to the cart** works for logged-out visitors,
  as any shop's cart does.

What should **not** be public, and is worth reporting if you find a way to it:

- a donor's email, address or phone number, their giving history, the amount
  of any single gift, and their annual statement. A logged-in donor sees only
  their own; administrators see everyone's;
- on a memorial, anything the list above leaves out: the donor's real name
  when the gift was anonymous, the amount, the order, and the name, email and
  address of the family who was notified;
- any unpublished or password-protected memorial;
- members who opted out of recognition, and business logos not yet approved;
- another user's donations, memberships, memorials or statements;
- any write action (settings, imports, exports, editing records, approving
  logos, creating donors) without the matching capability and nonce.

## Out of scope

- Problems in WooCommerce itself or in a payment gateway: please report those
  to their developers. This plugin adds the fields and the records, not the
  payment handling.
- WordPress core and other plugins: report those to their own projects. For
  WordPress core, that is the
  [WordPress HackerOne program](https://hackerone.com/wordpress).
