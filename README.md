# Donation Goal

A WordPress block that shows how much you have raised towards your goal.

![The Donation Goal block showing NZ$2,500 raised of NZ$8,000](playground/screenshot.png)

You do not need Stripe or any other payment account. Donations can come in as cash, by bank transfer or in any other way, and the block shows the total.

## Try it

**[Open the demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/ellenbauer/donation-goal/main/playground/blueprint.json)**. It runs in your browser with made-up donations. There is nothing to install, and you can change anything you like.

## Use it on your site

1. Download `donation-goal.zip` from the [latest release](https://github.com/ellenbauer/donation-goal/releases/latest).
2. In WordPress, go to Plugins > Add Plugin > Upload Plugin, then activate it.
3. Add the **Donation Goal** block to a page and set your goal.

It needs WordPress 6.6 and PHP 7.4 or newer.

## Where the donations come from

Each block uses one of these, so nothing is counted twice.

**Added by hand.** Select the block and click **Add donation**. To see, change, delete or download all donations, go to Tools > Donations.

**A Google Sheet.** Give the sheet a `Date` and an `Amount` column, set sharing to "Anyone with the link" and paste the link into the block settings.

| Date | Amount |
| --- | --- |
| 2026-12-01 | 50 |
| 2026-12-05 | 1,250.50 |

- The block checks the sheet about once an hour. **Read sheet now** checks it straight away.
- Rows that cannot be read are not counted, and the block settings tell you which ones.
- If Google cannot be reached, the last total stays on your site.
- Anyone with the link can open the sheet, so do not put donor names in it. If there are other columns, the plugin does not save them.

## What it does not do

It does not take payments, and it does not count donations from payment forms yet. Developers can add them with the `donation_goal_entries` filter:

```php
add_filter( 'donation_goal_entries', function ( $entries ) {
	$entries[] = array( 'date' => '2026-12-24', 'cents' => 5000 );
	return $entries;
} );
```

## Status

This is a first version, made to try out the idea. Feedback and changes are welcome, see [CONTRIBUTING.md](CONTRIBUTING.md).

License: [GPL-2.0-or-later](LICENSE)
