# Donation Goal

A WordPress block that shows how much you have raised towards your goal.

![The Donation Goal block showing NZ$2,500 raised of NZ$8,000](playground/screenshot.png)

You do not need Stripe or any other payment account. Donations can come in as cash, by bank transfer or in any other way. The block shows the total, and the list of donations stays with you.

## Try it

**[Open the demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/ellenbauer/donation-goal/main/playground/blueprint.json)**. It runs in your browser with a made-up total. There is nothing to install, and you can change anything you like.

## Use it on your site

1. Download `donation-goal.zip` from the [latest release](https://github.com/ellenbauer/donation-goal/releases/latest).
2. In WordPress, go to Plugins > Add Plugin > Upload Plugin, then activate it.
3. Add the **Donation Goal** block to a page and set your goal.

It needs WordPress 6.6 and PHP 7.4 or newer.

## Where the total comes from

**A Google Sheet.** The block adds up the amounts and updates by itself.

1. Make a tab with a `Date` and an `Amount` column.

   | Date | Amount |
   | --- | --- |
   | 2026-12-01 | 50 |
   | 2026-12-05 | 1,250.50 |

2. Go to File > Share > Publish to web. Choose **only that tab**, not the entire document, and click Publish.
3. Paste the link into the block settings and click **Read sheet now**.

The block checks the sheet about once an hour. Rows that cannot be read are not counted, and the block settings tell you which ones. If Google cannot be reached, the last total stays on your site.

**Typed in.** No sheet? Type the total into the block settings and change it when new donations come in.

## Keeping names private

Anyone who has the link to a published tab can read that tab, so it should only have dates and amounts. You can still keep names in the same Google Sheet:

1. Keep your full list in a tab called `Private`, for example with Date, Amount and Name in columns A, B and C.
2. Add a second tab and put `={Private!A:B}` in its first cell. It now copies only the dates and amounts.
3. Publish only the second tab.

The block never shows the link or single donations to visitors. WordPress saves only the dates and amounts, even if the tab has other columns.

A normal share link ("Anyone with the link") works too, but it opens **every** tab in the sheet. Do not use it for a sheet with names.

## What it does not do

It does not take payments, and it does not count donations from payment forms yet. Developers can add them with the `donation_goal_total` filter:

```php
add_filter( 'donation_goal_total', function ( $total ) {
	$total['cents'] += 5000;
	return $total;
} );
```

## Status

This is a first version, made to try out the idea. Feedback and changes are welcome, see [CONTRIBUTING.md](CONTRIBUTING.md).

License: [GPL-2.0-or-later](LICENSE)
