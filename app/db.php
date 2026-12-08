<?php
/**
 * Database connection, schema and demo seed.
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

/**
 * Open the SQLite database and create the schema on first run.
 *
 * @param string $path Database file path.
 * @return PDO
 */
function vizora_db( string $path ): PDO {
	$dir = dirname( $path );
	if ( ! is_dir( $dir ) ) {
		mkdir( $dir, 0775, true );
	}
	$new = ! file_exists( $path ) || 0 === filesize( $path );
	$pdo = new PDO( 'sqlite:' . $path );
	$pdo->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
	$pdo->setAttribute( PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC );
	$pdo->exec( 'PRAGMA foreign_keys = ON' );

	if ( $new ) {
		vizora_schema( $pdo );
	}
	return $pdo;
}

/**
 * Create tables.
 *
 * @param PDO $pdo Connection.
 */
function vizora_schema( PDO $pdo ): void {
	$pdo->exec(
		'CREATE TABLE IF NOT EXISTS users (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			email TEXT NOT NULL UNIQUE,
			pass_hash TEXT NOT NULL,
			name TEXT NOT NULL,
			created_at TEXT NOT NULL
		);
		CREATE TABLE IF NOT EXISTS products (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			sku TEXT NOT NULL UNIQUE,
			name TEXT NOT NULL,
			category TEXT NOT NULL DEFAULT "",
			unit TEXT NOT NULL DEFAULT "pc",
			cost REAL NOT NULL DEFAULT 0,
			price REAL NOT NULL DEFAULT 0,
			qty INTEGER NOT NULL DEFAULT 0,
			reorder INTEGER NOT NULL DEFAULT 0,
			created_at TEXT NOT NULL
		);
		CREATE TABLE IF NOT EXISTS movements (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			product_id INTEGER NOT NULL REFERENCES products( id ) ON DELETE CASCADE,
			kind TEXT NOT NULL,
			qty INTEGER NOT NULL,
			reason TEXT NOT NULL DEFAULT "",
			note TEXT NOT NULL DEFAULT "",
			user_id INTEGER,
			created_at TEXT NOT NULL
		);
		CREATE TABLE IF NOT EXISTS sales (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			receipt_no TEXT NOT NULL DEFAULT "",
			subtotal REAL NOT NULL,
			discount REAL NOT NULL DEFAULT 0,
			tax REAL NOT NULL DEFAULT 0,
			total REAL NOT NULL,
			method TEXT NOT NULL DEFAULT "cash",
			tendered REAL NOT NULL DEFAULT 0,
			change_due REAL NOT NULL DEFAULT 0,
			user_id INTEGER,
			created_at TEXT NOT NULL
		);
		CREATE TABLE IF NOT EXISTS sale_items (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			sale_id INTEGER NOT NULL REFERENCES sales( id ) ON DELETE CASCADE,
			product_id INTEGER,
			sku TEXT NOT NULL,
			name TEXT NOT NULL,
			qty INTEGER NOT NULL,
			price REAL NOT NULL,
			cost REAL NOT NULL DEFAULT 0
		);
		CREATE INDEX IF NOT EXISTS movements_product ON movements( product_id );
		CREATE INDEX IF NOT EXISTS sale_items_sale ON sale_items( sale_id );
		CREATE INDEX IF NOT EXISTS sales_created ON sales( created_at );'
	);
}

/**
 * Record one sale: header, lines, stock decrease and stock movements, in one transaction.
 *
 * @param PDO   $pdo    Connection.
 * @param array $lines  Lines: array of array( product row, qty ).
 * @param array $totals Keys: subtotal, discount, tax, total, method, tendered, change_due.
 * @param int   $uid    Cashier user id.
 * @param string $when  Timestamp (UTC).
 * @return int Sale id.
 */
function vizora_record_sale( PDO $pdo, array $lines, array $totals, int $uid, string $when ): int {
	$pdo->beginTransaction();
	$pdo->prepare( 'INSERT INTO sales ( subtotal, discount, tax, total, method, tendered, change_due, user_id, created_at ) VALUES ( ?, ?, ?, ?, ?, ?, ?, ?, ? )' )
		->execute( array( $totals['subtotal'], $totals['discount'], $totals['tax'], $totals['total'], $totals['method'], $totals['tendered'], $totals['change_due'], $uid, $when ) );
	$sid = (int) $pdo->lastInsertId();
	$pdo->prepare( 'UPDATE sales SET receipt_no = ? WHERE id = ?' )->execute( array( 'R' . str_pad( (string) $sid, 5, '0', STR_PAD_LEFT ), $sid ) );
	$item = $pdo->prepare( 'INSERT INTO sale_items ( sale_id, product_id, sku, name, qty, price, cost ) VALUES ( ?, ?, ?, ?, ?, ?, ? )' );
	$stock = $pdo->prepare( 'UPDATE products SET qty = qty - ? WHERE id = ?' );
	$move  = $pdo->prepare( 'INSERT INTO movements ( product_id, kind, qty, reason, note, user_id, created_at ) VALUES ( ?, "out", ?, "Sale", ?, ?, ? )' );
	foreach ( $lines as $l ) {
		list( $p, $q ) = $l;
		$item->execute( array( $sid, $p['id'], $p['sku'], $p['name'], $q, $p['price'], $p['cost'] ) );
		$stock->execute( array( $q, $p['id'] ) );
		$move->execute( array( $p['id'], $q, 'Receipt R' . str_pad( (string) $sid, 5, '0', STR_PAD_LEFT ), $uid, $when ) );
	}
	$pdo->commit();
	return $sid;
}

/**
 * Insert the demo dataset once.
 *
 * @param PDO $pdo Connection.
 */
function vizora_seed( PDO $pdo ): void {
	$count = (int) $pdo->query( 'SELECT COUNT(*) FROM products' )->fetchColumn();
	if ( $count > 0 ) {
		return;
	}
	$now = gmdate( 'Y-m-d H:i:s' );
	$pdo->prepare( 'INSERT INTO users ( email, pass_hash, name, created_at ) VALUES ( ?, ?, ?, ? )' )
		->execute( array( 'admin@demo.com', password_hash( 'demo1234', PASSWORD_DEFAULT ), 'Demo Cashier', $now ) );

	$products = array(
		array( 'BEV-001', 'Espresso', 'Drinks', 'cup', 0.60, 2.50, 200, 40 ),
		array( 'BEV-002', 'Cappuccino', 'Drinks', 'cup', 0.90, 3.50, 180, 40 ),
		array( 'BEV-003', 'Iced Latte', 'Drinks', 'cup', 1.10, 4.00, 120, 30 ),
		array( 'BEV-004', 'Fresh Orange Juice', 'Drinks', 'cup', 1.20, 4.50, 60, 20 ),
		array( 'BEV-005', 'Bottled Water', 'Drinks', 'bottle', 0.20, 1.00, 300, 60 ),
		array( 'BAK-001', 'Butter Croissant', 'Bakery', 'pc', 0.70, 2.80, 45, 20 ),
		array( 'BAK-002', 'Blueberry Muffin', 'Bakery', 'pc', 0.80, 3.20, 38, 20 ),
		array( 'BAK-003', 'Cheese Sandwich', 'Bakery', 'pc', 1.60, 5.50, 24, 15 ),
		array( 'BAK-004', 'Chocolate Cake Slice', 'Bakery', 'slice', 1.30, 4.80, 8, 12 ),
		array( 'SNK-001', 'Salted Chips', 'Snacks', 'bag', 0.50, 1.80, 90, 25 ),
		array( 'SNK-002', 'Chocolate Bar', 'Snacks', 'pc', 0.60, 2.00, 110, 30 ),
		array( 'SNK-003', 'Mixed Nuts', 'Snacks', 'bag', 1.40, 3.60, 0, 15 ),
		array( 'GRO-001', 'Ground Coffee 250g', 'Grocery', 'pack', 3.20, 7.90, 26, 10 ),
		array( 'GRO-002', 'Green Tea Box', 'Grocery', 'box', 1.80, 4.90, 32, 10 ),
	);
	$ins = $pdo->prepare( 'INSERT INTO products ( sku, name, category, unit, cost, price, qty, reorder, created_at ) VALUES ( ?, ?, ?, ?, ?, ?, ?, ?, ? )' );
	foreach ( $products as $p ) {
		$ins->execute( array_merge( $p, array( $now ) ) );
	}

	// Supplier deliveries.
	$mv = $pdo->prepare( 'INSERT INTO movements ( product_id, kind, qty, reason, note, user_id, created_at ) VALUES ( ?, "in", ?, "Delivery", ?, 1, ? )' );
	$mv->execute( array( 1, 200, 'Supplier invoice 4412', gmdate( 'Y-m-d H:i:s', strtotime( '-12 days' ) ) ) );
	$mv->execute( array( 6, 60, 'Bakery order 118', gmdate( 'Y-m-d H:i:s', strtotime( '-9 days' ) ) ) );
	$mv->execute( array( 13, 30, 'Supplier invoice 4420', gmdate( 'Y-m-d H:i:s', strtotime( '-8 days' ) ) ) );

	// Eleven days of sample sales (deterministic, stock is not touched).
	mt_srand( 42 );
	$all = $pdo->query( 'SELECT * FROM products' )->fetchAll();
	for ( $d = 10; $d >= 0; $d-- ) {
		$orders = 0 === $d ? mt_rand( 5, 8 ) : mt_rand( 9, 16 );
		for ( $i = 0; $i < $orders; $i++ ) {
			$lines    = array();
			$subtotal = 0.0;
			for ( $k = 0, $n = mt_rand( 1, 4 ); $k < $n; $k++ ) {
				$p        = $all[ mt_rand( 0, count( $all ) - 1 ) ];
				$q        = mt_rand( 1, 3 );
				$lines[]  = array( $p, $q );
				$subtotal += $p['price'] * $q;
			}
			$tax    = round( $subtotal * VIZORA_TAX_RATE, 2 );
			$total  = round( $subtotal + $tax, 2 );
			$method = mt_rand( 0, 2 ) ? 'card' : 'cash';
			$when   = 0 === $d ? gmdate( 'Y-m-d H:i:s', time() - mt_rand( 120, 5 * 3600 ) ) : gmdate( 'Y-m-d H:i:s', strtotime( '-' . $d . ' days 07:00' ) + mt_rand( 0, 11 * 3600 ) );
			$pdo->beginTransaction();
			$pdo->prepare( 'INSERT INTO sales ( subtotal, discount, tax, total, method, tendered, change_due, user_id, created_at ) VALUES ( ?, 0, ?, ?, ?, ?, 0, 1, ? )' )
				->execute( array( $subtotal, $tax, $total, $method, $total, $when ) );
			$sid = (int) $pdo->lastInsertId();
			$pdo->prepare( 'UPDATE sales SET receipt_no = ? WHERE id = ?' )->execute( array( 'R' . str_pad( (string) $sid, 5, '0', STR_PAD_LEFT ), $sid ) );
			$item = $pdo->prepare( 'INSERT INTO sale_items ( sale_id, product_id, sku, name, qty, price, cost ) VALUES ( ?, ?, ?, ?, ?, ?, ? )' );
			foreach ( $lines as $l ) {
				$item->execute( array( $sid, $l[0]['id'], $l[0]['sku'], $l[0]['name'], $l[1], $l[0]['price'], $l[0]['cost'] ) );
			}
			$pdo->commit();
		}
	}
}
