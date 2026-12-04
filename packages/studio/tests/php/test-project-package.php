<?php
/** Project archive regression tests. Run on disposable WordPress only. */
// phpcs:disable -- test tooling.

use TFV\Studio\Project\Package;
use TFV\Studio\Project\Staging;

T::ok( Package::path( 'pages/de/home.html' ), 'portable path' );
foreach ( array( '../home.html', 'pages/../home.html', '/home.html', 'C:/home.html', 'pages\\home.html', 'assets/test.php.jpg', 'assets/.htaccess', 'assets/nul.png', 'assets/name./x.png' ) as $bad ) {
	T::ok( ! Package::path( $bad ), 'reject path ' . $bad );
}
T::ok( Staging::source_allowed( 'https://files.oaiusercontent.com/project.zip?sig=example' ), 'existing file handoff host' );
foreach ( array( 'http://files.oaiusercontent.com/a.zip', 'https://oaiusercontent.com.evil.example/a.zip', 'https://files.oaiusercontent.com:444/a.zip', 'https://127.0.0.1/a.zip', 'https://user@files.oaiusercontent.com/a.zip', 'https://files.oaiusercontent.com/a.zip#fragment' ) as $bad ) {
	T::ok( ! Staging::source_allowed( $bad ), 'reject source ' . $bad );
}
if ( ! class_exists( '\ZipArchive' ) ) {
	T::ok( ! \TFV\Studio\Modules::active( 'project-deployment' ), 'missing ZIP keeps module off' );
	return;
}
$body = '<!-- wp:paragraph --><p>Editable page</p><!-- /wp:paragraph -->';
$path = 'pages/de/home.html';
$manifest = array(
	'schema_version' => 1,
	'project_id' => 'sample',
	'version' => '1.0.0',
	'design_priority' => 'design-first',
	'content' => array( array( 'id' => 'home', 'locale' => 'de', 'type' => 'page', 'title' => 'Startseite', 'slug' => 'startseite', 'path' => $path ) ),
	'assets' => array(),
	'files' => array( $path => hash( 'sha256', $body ) ),
);
$create = static function ( array $m, array $extras = array() ) use ( $path, $body ) {
	$file = tempnam( sys_get_temp_dir(), 'tfv-project-test-' );
	$zip = new \ZipArchive();
	if ( true !== $zip->open( $file, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) ) {
		throw new \RuntimeException( 'Cannot create test archive' );
	}
	$zip->addFromString( 'manifest.json', wp_json_encode( $m ) );
	$zip->addFromString( $path, $body );
	foreach ( $extras as $name => $bytes ) {
		$zip->addFromString( $name, $bytes );
	}
	$zip->close();
	return $file;
};
$file = $create( $manifest );
try {
	$result = Package::inspect( $file, hash_file( 'sha256', $file ) );
	T::ok( ! is_wp_error( $result ), 'valid archive' );
	if ( ! is_wp_error( $result ) ) {
		T::same( 1, $result['content_count'], 'one native content file' );
	}
	T::code( 'tfv_project_checksum', Package::inspect( $file, str_repeat( '0', 64 ) ), 'reject wrong archive digest' );
} finally {
	unlink( $file );
}
$wrong = $manifest;
$wrong['files'][ $path ] = str_repeat( '0', 64 );
$duplicate = $manifest;
$duplicate['content'][] = $duplicate['content'][0];
foreach ( array(
	array( $wrong, array(), 'tfv_project_file_digest' ),
	array( $duplicate, array(), 'tfv_project_content_identity' ),
	array( $manifest, array( '../outside.html' => 'bad' ), 'tfv_project_unsafe_entry' ),
	array( $manifest, array( 'assets/malware.php' => 'bad' ), 'tfv_project_unsafe_entry' ),
	array( $manifest, array( 'styles/main.css' => 'p{}' ), 'tfv_project_file_inventory' ),
) as $case ) {
	$file = $create( $case[0], $case[1] );
	try {
		T::code( $case[2], Package::inspect( $file, hash_file( 'sha256', $file ) ), $case[2] );
	} finally {
		unlink( $file );
	}
}
T::user( 'editor' );
T::ok( ! Staging::permitted(), 'editor cannot stage project packages' );
T::code( 'tfv_project_permission', Staging::validate( array( 'stage_id' => str_repeat( 'a', 32 ) ) ), 'no direct callback bypass' );
