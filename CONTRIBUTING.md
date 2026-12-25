# Contributing

You are welcome to use this code, change it and build on it.

- **Ideas and problems:** [open an issue](https://github.com/ellenbauer/donation-goal/issues). You do not need to write code.
- **Changes:** fork the repository, make your change and open a pull request. For a bigger change, please open an issue first.

## Run it on your computer

There is no build step. You need [Node.js](https://nodejs.org). In the plugin folder, run:

```
npx @wp-playground/cli@latest server --auto-mount --login
```

Then open the address it shows. Reload the page to see your changes.

## Run the tests

```
php tests/run.php
```

These check how dates, amounts and sheets are read. They also run on every pull request.

## Where things are

| File | What it does |
| --- | --- |
| `block/` | The block: settings, editor and what visitors see |
| `includes/total.php` | Works out the total |
| `includes/sheet.php` | Reads and saves a copy of the Google Sheet |
| `includes/parse.php` | Turns text into dates and amounts |
| `includes/rest.php` | Lets the block settings read a sheet straight away |

Please never put real donor names or real sheets in issues, tests or screenshots.
