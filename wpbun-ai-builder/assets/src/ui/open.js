/*
 * The shared modules of assets/src/ui/ and the screen's own script, in one function: a module is a variable of this
 * function (uiDom, uiRest, ...), never a global. ui/close.js ends it. A bundle lists the modules it uses
 * (assets/src/bundles.json); wordpress/tests/structure.php checks that it names no other.
 */
( function () {
'use strict';

