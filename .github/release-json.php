<?php
/**
 * Build the sitewide-sales.json file that sites use to check for updates.
 *
 * Usage: php release-json.php <plugin directory> <release tag> > sitewide-sales.json
 */

list( , $dir, $tag ) = $argv;

$plugin = file_get_contents( $dir . '/sitewide-sales.php' );
$readme = str_replace( "\r", '', file_get_contents( $dir . '/readme.txt' ) );

/**
 * Get the value of a "Name: value" line, or stop the build if it's missing.
 */
function header_value( $name, $text ) {
	if ( ! preg_match( '/^[ \t*]*' . preg_quote( $name, '/' ) . ':[ \t]*(\S.*)$/m', $text, $match ) ) {
		fwrite( STDERR, "Missing header: $name\n" );
		exit( 1 );
	}
	return trim( $match[1] );
}

/**
 * Convert inline readme formatting to HTML.
 */
function inline_html( $text ) {
	$text = htmlspecialchars( $text, ENT_QUOTES );
	$text = preg_replace( '/\[([^\]]+)\]\((https?:[^)\s]+)\)/', '<a href="$2">$1</a>', $text );
	return preg_replace( '/`([^`]+)`/', '<code>$1</code>', $text );
}

$version = header_value( 'Version', $plugin );
foreach ( array( 'release tag' => $tag, 'readme stable tag' => header_value( 'Stable tag', $readme ) ) as $label => $value ) {
	if ( $value !== $version ) {
		fwrite( STDERR, "The $label ($value) does not match the plugin version ($version).\n" );
		exit( 1 );
	}
}

// Split the readme into its "== Section ==" parts.
$parts    = preg_split( '/^== (.+?) ==$/m', $readme, -1, PREG_SPLIT_DELIM_CAPTURE );
$sections = array();
for ( $i = 1; $i < count( $parts ); $i += 2 ) {
	$sections[ $parts[ $i ] ] = trim( $parts[ $i + 1 ] );
}

$description = '';
foreach ( preg_split( '/\n\s*\n/', $sections['Description'] ) as $paragraph ) {
	$description .= '<p>' . inline_html( trim( $paragraph ) ) . '</p>';
}

// Include the five latest versions.
$releases  = preg_split( '/^= (.+?) =$/m', $sections['Changelog'], -1, PREG_SPLIT_DELIM_CAPTURE );
$changelog = '';
for ( $i = 1; $i < count( $releases ) && $i < 10; $i += 2 ) {
	$changelog .= '<h4>' . inline_html( $releases[ $i ] ) . '</h4><ul>';
	foreach ( explode( "\n", trim( $releases[ $i + 1 ] ) ) as $line ) {
		$changelog .= '<li>' . inline_html( ltrim( $line, '* ' ) ) . '</li>';
	}
	$changelog .= '</ul>';
}

echo json_encode(
	array(
		'name'         => 'Sitewide Sales',
		'slug'         => 'sitewide-sales',
		'version'      => $version,
		'requires'     => header_value( 'Requires at least', $readme ),
		'requires_php' => header_value( 'Requires PHP', $readme ),
		'tested'       => header_value( 'Tested up to', $readme ),
		'last_updated' => gmdate( 'Y-m-d H:i:s' ),
		'download_url' => "https://github.com/strangerstudios/sitewide-sales/releases/download/$tag/sitewide-sales.zip",
		'sections'     => array(
			'description' => $description,
			'changelog'   => $changelog,
		),
	),
	JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
) . "\n";
