# Contributing

Thank you for helping. Bug reports, fixes and small improvements are welcome.

- **Bugs and ideas:** open an issue. Say what you did, what you expected and what happened, with your WordPress and
  PHP versions.
- **Security problems:** do not open an issue. See [SECURITY.md](SECURITY.md).
- **Pull requests:** keep each one to one change, and explain why it is needed.

Before you open a pull request:

```
php tests/run.php
php tools/build-classmap.php --check
node tools/build-plugin-assets.mjs --check
```

- Add or change a test for the behaviour you change.
- After adding, moving or removing a class file, run `php tools/build-classmap.php` and commit the classmap.
- Change scripts and stylesheets in `wpbun-ai-builder/assets/src/`, never in `assets/build/`. Then run
  `node tools/build-plugin-assets.mjs` and commit both.
- The plugin supports PHP 7.4 and WordPress 6.6. Do not use newer PHP syntax.
- Follow the WordPress coding standards. Escape output, check nonces and capabilities, and sanitise input.
- Write interface text in plain, short sentences.

By contributing you agree that your contribution is licensed under GPL-2.0-or-later.
