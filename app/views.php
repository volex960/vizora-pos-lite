<?php
/**
 * Page renderers. Plain PHP, no template engine.
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

/**
 * Open the HTML document and print the top bar and tabs.
 *
 * @param string     $title  Page title.
 * @param array|null $user   Signed-in user.
 * @param string     $active Active nav key.
 */
function view_head( string $title, ?array $user, string $active = '' ): void {
	$nav = array(
		'pos'       => array( 'Register', 'r=pos' ),
		'dashboard' => array( 'Dashboard', 'r=dashboard' ),
		'sales'     => array( 'Sales', 'r=sales' ),
		'products'  => array( 'Products', 'r=products' ),
		'movements' => array( 'Stock moves', 'r=movements' ),
		'reports'   => array( 'Reports', 'r=reports' ),
	);
	?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo e( $title ); ?> - <?php echo e( VIZORA_APP_NAME ); ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
	<div class="wrap">
		<a class="brand" href="index.php?r=pos"><?php echo e( VIZORA_APP_NAME ); ?><span><?php echo e( VIZORA_STORE_NAME ); ?></span></a>
		<?php if ( $user ) : ?>
		<div class="who">
			<span><?php echo e( $user['name'] ); ?></span>
			<a class="out" href="index.php?r=logout">Sign out</a>
		</div>
		<?php endif; ?>
	</div>
</header>
<?php if ( $user ) : ?>
<nav class="tabs"><div class="wrap">
	<?php foreach ( $nav as $key => $item ) : ?>
	<a class="<?php echo $key === $active ? 'on' : ''; ?>" href="index.php?<?php echo e( $item[1] ); ?>"><?php echo e( $item[0] ); ?></a>
	<?php endforeach; ?>
</div></nav>
<?php endif; ?>
<main class="wrap main">
<?php
	$f = flash();
	if ( $f ) {
		printf( '<p class="flash %s">%s</p>', 'err' === $f[1] ? 'err' : 'ok', e( $f[0] ) );
	}
}

/**
 * Close the document.
 */
function view_foot(): void {
	?>
</main>
<footer class="foot"><div class="wrap">
	<span><?php echo e( VIZORA_APP_NAME ); ?> - point of sale and inventory in plain PHP.</span>
	<span>Data lives in one SQLite file.</span>
</div></footer>
</body>
</html>
<?php
}

/**
 * Login screen.
 *
 * @param string $error Error message.
 */
function view_login( string $error = '' ): void {
	?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in - <?php echo e( VIZORA_APP_NAME ); ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-body">
<form class="login" method="post" action="index.php?r=login">
	<h1><?php echo e( VIZORA_APP_NAME ); ?></h1>
	<p class="sub">Register, receipts, stock and daily reports for a small shop or cafe.</p>
	<?php if ( $error ) : ?>
	<p class="flash err"><?php echo e( $error ); ?></p>
	<?php endif; ?>
	<label>Email
		<input type="email" name="email" value="admin@demo.com" required>
	</label>
	<label>Password
		<input type="password" name="password" value="" required>
	</label>
	<input type="hidden" name="csrf" value="<?php echo e( csrf_token() ); ?>">
	<button type="submit">Sign in</button>
	<p class="hint">Demo login: <b>admin@demo.com</b> / <b>demo1234</b></p>
</form>
</body>
</html>
<?php
}

/**
 * First-run screen: create the admin account.
 *
 * @param string[] $errors Validation errors.
 */
function view_setup( array $errors = array() ): void {
	?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create your account - <?php echo e( VIZORA_APP_NAME ); ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-body">
<form class="login" method="post" action="index.php?r=setup">
	<h1>Create your account</h1>
	<p class="sub">This is the first run, so there are no accounts yet. Create the owner account now and you can start selling.</p>
	<?php foreach ( $errors as $err ) : ?>
	<p class="flash err"><?php echo e( $err ); ?></p>
	<?php endforeach; ?>
	<label>Your name
		<input name="name" value="<?php echo e( input( 'name' ) ); ?>" required>
	</label>
	<label>Email (used to sign in)
		<input type="email" name="email" value="<?php echo e( input( 'email' ) ); ?>" required>
	</label>
	<label>Password (8 characters or more)
		<input type="password" name="password" required minlength="8">
	</label>
	<label>Repeat password
		<input type="password" name="password2" required minlength="8">
	</label>
	<input type="hidden" name="csrf" value="<?php echo e( csrf_token() ); ?>">
	<button type="submit">Create account and open the register</button>
</form>
</body>
</html>
<?php
}
