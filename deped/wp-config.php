<?php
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
define( 'DB_NAME', 'deped_db' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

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
define( 'AUTH_KEY',          'xMLilcj>&_VqL)^a^?7js%-JpHdV,@AAEY4LE~J@ 3+5d%y6h#ax^Q2hg)+RxYR;' );
define( 'SECURE_AUTH_KEY',   '?n=T^<N38aD4*,[d`~X!~aR<IDj1}(sTvKZ&07689IU3*3_`aO(uz;^5=Nl53->^' );
define( 'LOGGED_IN_KEY',     'Gc&#9k!+$1m}~QEy3>q?>aFt1OiZfJO8_Og_(B(n[a6j^  4{N>Ti+yX/@zDgAtl' );
define( 'NONCE_KEY',         '&Vme)83],?Ya%=&`ma>DY1^~[`x9PChbcd!_6X;3#-lwe@h@<NRFo@(d.eyDYYN7' );
define( 'AUTH_SALT',         '=B=MWtgn<CCV_x ..*s*0inN7j=kGfe(]MA]?8HVKS`&?p(ESzTvA:58 Cu<;j7+' );
define( 'SECURE_AUTH_SALT',  'Sg(a*g`a,Y[MZsM:fdjcs9CCf|&(|*;>&E=7B/`!v72K!|0#cQM(T7]<Uqh92[Vk' );
define( 'LOGGED_IN_SALT',    ';7|sp?+7h7s``Ea#m-pYj>f+sHl2*/JpQ]=a!MwX$mXS+i_,P~gU:Q^~Vb}1AF89' );
define( 'NONCE_SALT',        'oDU;;6`,wfhwO_|Dq0{UU{]DuS]t(C6ZnRW9}f8gtYrx~f,6w<Nr%`kP5|%`o^<L' );
define( 'WP_CACHE_KEY_SALT', '5*e2sYd.YtMH;ToL)#4=ig146z2p1bEvF| @Z-OGg0[dxDiD7|GRZg|7=Z=i@5]H' );


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';


/* Add any custom values between this line and the "stop editing" line. */

define('WP_HOME', 'http://192.168.1.50/deped');
define('WP_SITEURL', 'http://192.168.1.50/deped');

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

define( 'WP_ENVIRONMENT_TYPE', 'local' );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
