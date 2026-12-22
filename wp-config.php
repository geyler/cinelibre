<?php
define( 'WP_CACHE', false );



/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'cinelibre' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', '127.0.0.1' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',          'J84*(px`{OB+8Um<If^s{H,4u]!_~4#-9,_#wkBN~12<`*ojqi!IcK:_?^dPCR::' );
define( 'SECURE_AUTH_KEY',   '_M~0aj50@_GSgLUd{52Ie ?!=yt0*Q7@,@JD{w5b^H:;AZrkHa k%J*C;!aJ}F:6' );
define( 'LOGGED_IN_KEY',     '9SScp#/%Ma/#F,g6yGea2@b[!T$?4Hl16zJWGo 1{Cy0}!xo>Hl+=P`,_WBI2s3l' );
define( 'NONCE_KEY',         'i}o+BH!WJ)N[e2<N5;N(=<I=KX/N^7HgyY*a>(A,1F?6&tM*g]w3D|]mwO`hu0+c' );
define( 'AUTH_SALT',         '<+&O4Xw9p/>?dQLdfzFs[;{DQ2Sx5D{ l)im.HHO3VtQS# lphx%<3#@pvG68QE3' );
define( 'SECURE_AUTH_SALT',  'Iq/oA :@8)OBPbn*;J)ato^7pep}l{G7{P!Zv<1)~aT1H[G-TA_nk15k(6*4.Lmk' );
define( 'LOGGED_IN_SALT',    'q}:F_HulUWG9Mx;4>0tQAm7@Gv92A3X5#vqnRO?UL%Xg/7]DSO=De/~N]F[8U@+e' );
define( 'NONCE_SALT',        '|=fU(>F~z7E_l0ya!`uJUa5A{9~`|v !?@tf<kcnID(fu1}C0io>`]rO sn#-8<Q' );
define( 'WP_CACHE_KEY_SALT', 'XICt)eZN{Y1l/2EQC*2<(zO]MXm`Ja#fp^gY(N1]6shK)XTTmJF3zvmnx@oB{2%%' );


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';


/* Add any custom values between this line and the "stop editing" line. */



/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}

define( 'FS_METHOD', 'direct' );
define( 'COOKIEHASH', '7f550a263cdc69ad807aace8bdbf55c7' );
define( 'WP_AUTO_UPDATE_CORE', 'minor' );

// Portable SQLite Database Location (single Git-trackable file, works on local & Hostinger)
define( 'DB_ENGINE', 'sqlite' );
define( 'DB_DIR', __DIR__ . '/wp-content/database/' );
define( 'DB_FILE', '.ht.sqlite' );
define( 'FQDB', __DIR__ . '/wp-content/database/.ht.sqlite' );

// Dynamic Domain & Subdirectory Detection (works on localhost/cinelibre, Hostinger root, or any staging URL)
if ( ! empty( $_SERVER['HTTP_HOST'] ) ) {
	$cl_https = (
		( ! empty( $_SERVER['HTTPS'] ) && 'off' !== $_SERVER['HTTPS'] ) ||
		( ! empty( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === strtolower( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ) ||
		( ! empty( $_SERVER['SERVER_PORT'] ) && 443 === (int) $_SERVER['SERVER_PORT'] )
	);
	$cl_scheme   = $cl_https ? 'https' : 'http';
	$cl_doc_root = ! empty( $_SERVER['DOCUMENT_ROOT'] ) ? rtrim( str_replace( '\\', '/', realpath( $_SERVER['DOCUMENT_ROOT'] ) ?: $_SERVER['DOCUMENT_ROOT'] ), '/' ) : '';
	$cl_app_dir  = rtrim( str_replace( '\\', '/', realpath( __DIR__ ) ?: __DIR__ ), '/' );
	$cl_subpath  = ( '' !== $cl_doc_root && 0 === strpos( $cl_app_dir, $cl_doc_root ) )
		? substr( $cl_app_dir, strlen( $cl_doc_root ) )
		: '';
	$cl_base_url = $cl_scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim( $cl_subpath, '/' );

	define( 'WP_HOME', $cl_base_url );
	define( 'WP_SITEURL', $cl_base_url );
	if ( $cl_https ) {
		$_SERVER['HTTPS'] = 'on';
	}
}

/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
