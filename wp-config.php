<?php
define( 'WP_CACHE', true );


/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'mljay1_wp103' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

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
define( 'AUTH_KEY',         '*W/ ZTI8F0qAI=g_yEftk]-axFLLLC7+~PYs{v#`i_KN2#aKa.l)<$( IctE8@i&' );
define( 'SECURE_AUTH_KEY',  'Yi=VQ-DK$$oYbUc)dKL:DN^yMlT@?ht 2iH /^HP!|H1~bf_[+Y5X_|m.lj^n4fr' );
define( 'LOGGED_IN_KEY',    'V!6Zw1|`>`?@,69^<cfmOMABZA@p*~>.?V)-(7ExXc dLu{C3;E|AiEl,32Wk}*,' );
define( 'NONCE_KEY',        '/yR5$JpQuOH4q0e??px:?&geU.IH+.d+zcFeCEyZ0Fg%J20DICWW15~M:_vW;JFr' );
define( 'AUTH_SALT',        '06G9}<zz)1 7z-#_ZY;0/G[N7#[U&k3g$@c@H`B|DWR2b<IX7xe4e34cwG4ALLEl' );
define( 'SECURE_AUTH_SALT', '[1)EwB3e{0;raQ9x3d.a)zp{*fgIO<Oi0fH0lOtcue:T6GU#xVt&S#6jYg1i-M~a' );
define( 'LOGGED_IN_SALT',   'GjAWKO:U=,|^zp@Q<yp>ugVOWm]HFnmsQ1Y6a `5QJ:o;M4:W~Mqq2JR1.T@Q*c/' );
define( 'NONCE_SALT',       '}tlm)FL9J=3*r+wG/`r]q6rIUbo~fp&uw{b=twj$Nkd$Ukfez&8:N*,-/.dXd&K#' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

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
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
