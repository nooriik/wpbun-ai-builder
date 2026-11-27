// ---------------------------------------------------------------------- the capture, put into a page by a tool

// A tool that opens the page itself (wordpress/tools/clone-snapshot.mjs, the retired Chrome path of WPBun's side)
// evaluates this bundle in the page and calls __wpc.prepare(), __wpc.tag(), __wpc.read(view), __wpc.build().
window.__wpc = uiCaptureBuild.session( window, document, '' );
