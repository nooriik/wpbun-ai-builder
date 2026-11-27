<?php
/**
 * Audit 1 (docs/wordpress-builder/audit-1.md): audit-1.php as one group of tests/run.php, a process of its own
 * (it needs the WordPress in memory, which cannot share a process with run.php's stubs); each check counts.
 */

subsuite( 'audit 1: history, permissions, uninstall (audit-1.php)', 'audit-1.php', array( 'free' => 7, 'pro' => 2 ) );
