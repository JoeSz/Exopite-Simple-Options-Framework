<?php
/**
 * Exopite Simple Options Framework documentation: builds the HTML pages from the sources in
 * this folder (same system as the Exopite CMS documentation, one language).
 *
 *   php docs/_src/build.php
 *
 * Sources (docs/_src/):
 *   chapters.php        order of the pages (part => slugs)
 *   texts.php           texts of the page frame
 *   pages/<slug>.html   one chapter: an HTML fragment (<section class="top" id="<slug>">
 *                       with an <h2> title and <h3 id="..."> sections)
 *   pages/index.html    the start page; <!--chapters--> becomes the list of chapters
 *   img/                screenshots (written by screenshots.mjs)
 *   assets/             doku.css, doku.js (jQuery plugins), jquery-4.0.0.min.js
 *
 * Output (docs/): <slug>.html, index.html, img/, assets/. The folder can be published as it
 * is, e.g. with GitHub Pages ("/docs" folder); Jekyll skips folders starting with "_".
 * Per page: the menu with the current chapter open (its sections are the scroll spy targets),
 * the breadcrumb, previous / next. Links "#id" to another chapter become "<slug>.html#id";
 * an id that exists nowhere stops the build. Headings are shifted one level up in the output
 * (chapter <h2> -> <h1>, <h3> -> <h2> ...): every page has exactly one <h1>.
 * Files of earlier builds that no longer exist in the sources are removed from the output.
 */

if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}

// Settings.
$src  = __DIR__;
$out  = dirname( __DIR__ );
$date = date( 'Y-m-d' );

/**
 * Stop the build with an error message.
 *
 * @param string $message The error.
 */
function fail( string $message ): never {
	fwrite( STDERR, "ERROR: $message\n" );
	exit( 1 );
}

/**
 * Escape a text for HTML.
 *
 * @param string $text The text.
 */
function e( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

/**
 * Text of a heading's inner HTML (tags removed, entities decoded, spaces folded).
 *
 * @param string $html Inner HTML of the heading.
 */
function heading_text( string $html ): string {
	return trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( strip_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
}

$chapters = require $src . '/chapters.php';
$texts    = require $src . '/texts.php';
$version  = '';
if ( preg_match( "~const VERSION = '([^']+)'~", (string) file_get_contents( dirname( $out ) . '/exopite-simple-options/exopite-simple-options-framework-class.php' ), $vm ) ) {
	$version = $vm[1];
}

$order = array();
foreach ( $chapters as $part => $slugs ) {
	foreach ( $slugs as $slug ) {
		$order[] = array(
			'slug' => $slug,
			'part' => $part,
		);
	}
}

// Read and check the sources.
$pages   = array();
$numbers = array();
$ids     = array();
foreach ( $order as $i => $c ) {
	$slug = $c['slug'];
	$file = "$src/pages/$slug.html";
	if ( ! is_file( $file ) ) {
		fail( "missing source pages/$slug.html" );
	}
	$html = (string) file_get_contents( $file );

	// Numbering by the position in chapters.php (a number written in the source is replaced):
	// chapter "N. Title", sections "N.k Title".
	$num              = $i + 1;
	$numbers[ $slug ] = (string) $num;
	$html             = (string) preg_replace( '~(<h2[^>]*>)\s*(?:\d+\.\s+)?~', '${1}' . $num . '. ', $html, 1 );
	$k                = 0;
	$html             = (string) preg_replace_callback(
		'~(<h3 id="([^"]+)"[^>]*>)\s*(?:\d+\.\d+\s+)?~',
		function ( array $m ) use ( $num, &$k, &$numbers ) {
			++$k;
			$numbers[ $m[2] ] = "$num.$k";
			return $m[1] . "$num.$k ";
		},
		$html
	);

	if ( ! preg_match( '~<h2[^>]*>(.*?)</h2>~s', $html, $m ) ) {
		fail( "pages/$slug.html has no <h2>" );
	}
	if ( ! str_contains( $html, 'id="' . $slug . '"' ) ) {
		fail( "pages/$slug.html: the section id must be '$slug'" );
	}
	preg_match_all( '~<h3 id="([^"]+)"[^>]*>(.*?)</h3>~s', $html, $sm, PREG_SET_ORDER );
	preg_match_all( '~\sid="([^"]+)"~', $html, $im );
	foreach ( $im[1] as $id ) {
		if ( isset( $ids[ $id ] ) ) {
			fail( "id '$id' in $slug.html and {$ids[$id]}.html" );
		}
		$ids[ $id ] = $slug;
	}
	// Images must exist.
	preg_match_all( '~src="img/([^"]+)"~', $html, $img );
	foreach ( $img[1] as $name ) {
		if ( ! is_file( "$src/img/$name" ) ) {
			fail( "pages/$slug.html: missing image img/$name" );
		}
	}
	$pages[ $slug ] = array(
		'part'     => $c['part'],
		'title'    => heading_text( $m[1] ),
		'sections' => array_map(
			fn( $s ) => array(
				'id'    => $s[1],
				'title' => heading_text( $s[2] ),
			),
			$sm
		),
		'html'     => $html,
	);
}
if ( ! is_file( "$src/pages/index.html" ) ) {
	fail( 'missing source pages/index.html' );
}
$pages['index'] = array(
	'part'     => null,
	'title'    => $texts['home'],
	'sections' => array(),
	'html'     => (string) file_get_contents( "$src/pages/index.html" ),
);

/**
 * "#id" links: same page -> kept, other chapter -> "<slug>.html#id", unknown -> build error.
 * A link whose text is only a number ("see <a href="#install">2</a>") gets the current number
 * of its target.
 *
 * @param string $html    Page HTML.
 * @param string $page    Slug of the page.
 * @param array  $ids     Id => slug of every chapter.
 * @param array  $numbers Id => chapter or section number.
 */
function resolve_links( string $html, string $page, array $ids, array $numbers ): string {
	$html = (string) preg_replace_callback(
		'~(<a href="#([^"]+)"[^>]*>)\d+(?:\.\d+)?(</a>)~',
		fn( array $m ) => isset( $numbers[ $m[2] ] ) ? $m[1] . $numbers[ $m[2] ] . $m[3] : $m[0],
		$html
	);

	return (string) preg_replace_callback(
		'~href="#([^"]*)"~',
		function ( array $m ) use ( $page, $ids ) {
			$id = $m[1];
			if ( ! isset( $ids[ $id ] ) ) {
				fail( "pages/$page.html: link to #$id - no such id in any chapter" );
			}
			$target = $ids[ $id ];
			if ( $target === $page ) {
				return $m[0];
			}
			return 'href="' . $target . '.html' . ( $id === $target ? '' : '#' . $id ) . '"';
		},
		$html
	);
}

/**
 * Shift headings one level up: <h2> -> <h1>, <h3> -> <h2>, <h4> -> <h3>.
 *
 * @param string $html Page HTML.
 */
function shift_headings( string $html ): string {
	return (string) preg_replace_callback( '~<(/?)h([2-5])\b~', fn( $m ) => '<' . $m[1] . 'h' . ( (int) $m[2] - 1 ), $html );
}

/**
 * Render one page.
 *
 * @param string $slug     Page slug.
 * @param array  $pages    All pages.
 * @param array  $order    Chapter order.
 * @param array  $chapters Part => slugs.
 * @param array  $t        Frame texts.
 * @param string $date     Build date.
 * @param string $version  Framework version.
 */
function render_page( string $slug, array $pages, array $order, array $chapters, array $t, string $date, string $version ): string {
	$page     = $pages[ $slug ];
	$is_index = 'index' === $slug;

	// Menu: parts, chapters, the sections of the current chapter.
	$nav  = '<nav class="toc" id="toc" aria-label="' . e( $t['contents'] ) . '">' . "\n";
	$nav .= '  <p class="toc-home"><a href="index.html"' . ( $is_index ? ' class="is-current" aria-current="page"' : '' ) . '>' . e( $t['home'] ) . "</a></p>\n";
	foreach ( $chapters as $part => $slugs ) {
		if ( ! $slugs ) {
			continue;
		}
		$nav .= '  <p class="toc-part">' . e( $t['parts'][ $part ] ) . "</p>\n  <ul class=\"toc-chapters\">\n";
		foreach ( $slugs as $s ) {
			$p       = $pages[ $s ];
			$current = $s === $slug;
			$nav    .= '    <li' . ( $current ? ' class="is-current"' : '' ) . '><a href="' . $s . '.html"' . ( $current ? ' aria-current="page"' : '' ) . '>' . e( $p['title'] ) . '</a>';
			if ( $current && $p['sections'] ) {
				$nav .= "\n      <ul class=\"toc-sections\">\n";
				foreach ( $p['sections'] as $sec ) {
					$nav .= '        <li><a href="#' . e( $sec['id'] ) . '">' . e( $sec['title'] ) . "</a></li>\n";
				}
				$nav .= '      </ul>' . "\n    ";
			}
			$nav .= "</li>\n";
		}
		$nav .= "  </ul>\n";
	}
	$nav .= "</nav>\n";

	// Breadcrumb and previous / next.
	$crumb = '';
	if ( ! $is_index ) {
		$crumb = '<nav class="breadcrumb" aria-label="' . e( $t['breadcrumb'] ) . '"><a href="index.html">' . e( $t['home'] ) . '</a> <span aria-hidden="true">›</span> '
			. e( $t['parts'][ $page['part'] ] ) . ' <span aria-hidden="true">›</span> <span aria-current="page">' . e( $page['title'] ) . "</span></nav>\n";
		$slugs = array_column( $order, 'slug' );
		$i     = array_search( $slug, $slugs, true );
		$prev  = $i > 0 ? $slugs[ $i - 1 ] : 'index';
		$next  = $slugs[ $i + 1 ] ?? null;
		$pager = '<nav class="pager" aria-label="' . e( $t['pager'] ) . '">'
			. '<a class="pager-prev" rel="prev" href="' . $prev . '.html"><span>' . e( $t['prev'] ) . '</span>' . e( $pages[ $prev ]['title'] ) . '</a>'
			. ( $next ? '<a class="pager-next" rel="next" href="' . $next . '.html"><span>' . e( $t['next'] ) . '</span>' . e( $pages[ $next ]['title'] ) . '</a>' : '' )
			. "</nav>\n";
	} else {
		$first = $order[0]['slug'];
		$pager = '<nav class="pager" aria-label="' . e( $t['pager'] ) . '"><a class="pager-next" rel="next" href="' . $first . '.html"><span>'
			. e( $t['next'] ) . '</span>' . e( $pages[ $first ]['title'] ) . "</a></nav>\n";
	}

	// Content.
	$html = $page['html'];
	if ( $is_index ) {
		$list = '';
		foreach ( $chapters as $part => $slugs ) {
			if ( ! $slugs ) {
				continue;
			}
			$list .= '<h2>' . e( $t['parts'][ $part ] ) . "</h2>\n<ul class=\"chapter-list\">\n";
			foreach ( $slugs as $s ) {
				$p     = $pages[ $s ];
				$subs  = array_map( fn( $sec ) => e( preg_replace( '/^\d+\.\d+\s+/', '', $sec['title'] ) ), $p['sections'] );
				$list .= '  <li><a href="' . $s . '.html">' . e( $p['title'] ) . '</a>' . ( $subs ? '<span>' . implode( ' · ', $subs ) . '</span>' : '' ) . "</li>\n";
			}
			$list .= "</ul>\n";
		}
		$html = str_replace( array( '<!--chapters-->', '<!--version-->' ), array( $list, e( $version ) ), $html );
	} else {
		$html = shift_headings( resolve_links( $html, $slug, $GLOBALS['ids'], $GLOBALS['numbers'] ) );
	}

	$title = $is_index ? $t['title'] : $page['title'] . ' – ' . $t['title'];

	return '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title>' . e( $title ) . '</title>
<link rel="stylesheet" href="assets/doku.css">
<script src="assets/jquery-4.0.0.min.js" defer></script>
<script src="assets/doku.js" defer></script>
</head>
<body>
<a class="skip-link" href="#content">' . e( $t['skip'] ) . '</a>
<div class="layout">

<header class="page-header">
  <p class="doc-title"><a href="index.html">' . e( $t['title'] ) . '</a></p>
  <p class="header-links"><span class="version">' . e( sprintf( $t['version'], $version ) ) . '</span> <a href="' . e( $t['repo'] ) . '">GitHub</a></p>
  <button type="button" class="toc-toggle" aria-controls="toc" aria-expanded="false" hidden>' . e( $t['menu'] ) . '</button>
</header>

' . $nav . '
<main id="content">
' . $crumb . $html . "\n" . $pager . '<p class="page-footer">' . e( sprintf( $t['footer'], $version, $date ) ) . '</p>
</main>
</div>
</body>
</html>
';
}

/**
 * Copy a folder's files (flat), remove target files that are not in the source.
 *
 * @param string $from    Source folder.
 * @param string $to      Target folder.
 * @param string $pattern Glob pattern (GLOB_BRACE).
 */
function sync_files( string $from, string $to, string $pattern ): int {
	if ( ! is_dir( $to ) && ! mkdir( $to, 0755, true ) ) {
		fail( "cannot create $to" );
	}
	$names = array();
	foreach ( glob( "$from/$pattern", GLOB_BRACE ) ?: array() as $file ) {
		$names[] = basename( $file );
		$target  = "$to/" . basename( $file );
		if ( ! is_file( $target ) || filesize( $target ) !== filesize( $file ) || md5_file( $target ) !== md5_file( $file ) ) {
			if ( ! copy( $file, $target ) ) {
				fail( "cannot copy $file" );
			}
		}
	}
	foreach ( glob( "$to/$pattern", GLOB_BRACE ) ?: array() as $old ) {
		if ( ! in_array( basename( $old ), $names, true ) ) {
			unlink( $old );
		}
	}
	return count( $names );
}

// Write.
sync_files( "$src/assets", "$out/assets", '*.{css,js}' );
$names = array();
foreach ( array_merge( array( 'index' ), array_column( $order, 'slug' ) ) as $slug ) {
	if ( false === file_put_contents( "$out/$slug.html", render_page( $slug, $pages, $order, $chapters, $texts, $date, $version ) ) ) {
		fail( "cannot write $out/$slug.html" );
	}
	$names[] = "$slug.html";
}
foreach ( glob( "$out/*.html" ) ?: array() as $old ) {
	if ( ! in_array( basename( $old ), $names, true ) ) {
		unlink( $old );
	}
}
$images = sync_files( "$src/img", "$out/img", '*.{jpg,png,webp,svg}' );
echo "$out: " . count( $names ) . " pages, $images images\n";
