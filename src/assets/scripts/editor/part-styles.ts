/**
 * Exposes the Part Styles panel as window.wpcEditor.PartStyles (script handle wpc-part-styles), so the blocks of plugins can
 * render it within their block, after adding their parts to window.wpcParts[blockName]. See Parts.php.
 */
import PartStyles from "./PartStyles";

const global = window as any;

global.wpcEditor = Object.assign(global.wpcEditor || {}, { PartStyles });
