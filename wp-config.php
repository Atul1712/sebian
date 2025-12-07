<?php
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
define( 'DB_NAME', 'sebian' );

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
define( 'AUTH_KEY',         '%*TVT&h8hcw67Ij `D}],^4%Umx{8kmfR {k;^*$inUwC8;KL~)O$0LVACuns$nA' );
define( 'SECURE_AUTH_KEY',  'N+u:?`(U7f#tO>bqZ%49y66>=P-,y4Y,&5B-%_G:N&8&A2w 9p~fagQQgv /8b|U' );
define( 'LOGGED_IN_KEY',    '>q38fYN,avT-aKwi}O`8=)(IM_L~N8fMtcFiP!AMW0MI/kq4,@w-t; 7Od6}a6#O' );
define( 'NONCE_KEY',        '*@GV4Hz5c(St+! XAumCfz!Tr$bU{y KS.A^_b$@xq!U>eb[!>nD/HLY-t]F=xAa' );
define( 'AUTH_SALT',        'kv216pvelH*kf62CxE6-Mfm_H8|ZcTj``D-ksLr/uC.R?6iTg!;7~jX|%*LsAzSf' );
define( 'SECURE_AUTH_SALT', '`GmmjPvL c$-}a`Wall`+-RXiW%Vn/y|LtriTys-,{bQ,hOcR86a{+Gj#.e}B#,y' );
define( 'LOGGED_IN_SALT',   'A7,@(ABEjgHN`TXqw-)G8V^8iTVw5]3-ZkKn`@s!)chN[F&l)~WQ`b!bvfj~t,Qf' );
define( 'NONCE_SALT',       '}`8g>b86ip*6fA82#TZtuu|_[nNdgxuEfZO3c/@)W)PI (;d[HGfpLR>wTtNEF_3' );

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
