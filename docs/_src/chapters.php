<?php
/**
 * Order of the documentation pages. Every entry = one page <slug>.html, built from
 * pages/<slug>.html (an HTML fragment starting with its <h2>). The menu, the breadcrumb, the
 * previous / next links and the numbering (chapter N, sections N.k) follow this order.
 * A new chapter: add it here and write pages/<slug>.html.
 */

return array(
	'guide' => array( 'overview', 'install', 'quickstart', 'options', 'metabox', 'values', 'fields' ),
	'ref'   => array( 'ref-inputs', 'ref-choices', 'ref-colors', 'ref-media', 'ref-editors', 'ref-layout', 'ref-content' ),
	'dev'   => array( 'hooks', 'security', 'development' ),
);
