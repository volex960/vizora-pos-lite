<?php
/**
 * Record a stock movement (in or out).
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

$errs = array();
$pid  = input_int( 'product' );

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	if ( ! csrf_ok( input( 'csrf' ) ) ) {
		$errs[] = 'The form expired. Please try again.';
	} else {
		$pid    = input_int( 'product' );
		$kind   = input( 'kind', 'in' );
		$qty    = input_int( 'qty' );
		$reason = input( 'reason' );
		if ( ! in_array( $kind, array( 'in', 'out' ), true ) ) {
			$errs[] = 'Unknown movement type.';
		}
		if ( $qty <= 0 ) {
			$errs[] = 'Quantity must be more than zero.';
		}
		$stmt = $pdo->prepare( 'SELECT * FROM products WHERE id = ?' );
		$stmt->execute( array( $pid ) );
		$product = $stmt->fetch();
		if ( ! $product ) {
			$errs[] = 'Choose an existing product.';
		} elseif ( 'out' === $kind && $qty > (int) $product['qty'] ) {
			$errs[] = 'Quantity is more than the stock on hand (' . (int) $product['qty'] . ').';
		}
		if ( ! $errs ) {
			$pdo->beginTransaction();
			$pdo->prepare( 'UPDATE products SET qty = qty + ? WHERE id = ?' )->execute( array( 'in' === $kind ? $qty : -$qty, $pid ) );
			$pdo->prepare( 'INSERT INTO movements ( product_id, kind, qty, reason, note, user_id, created_at ) VALUES ( ?, ?, ?, ?, ?, ?, ? )' )
				->execute( array( $pid, $kind, $qty, $reason, input( 'note' ), (int) $user['id'], gmdate( 'Y-m-d H:i:s' ) ) );
			$pdo->commit();
			flash( 'Movement saved and stock updated.' );
			redirect( 'index.php?r=movements' );
		}
	}
}

$products = $pdo->query( 'SELECT id, sku, name, qty FROM products ORDER BY name ASC' )->fetchAll();

view_head( 'Stock move', $user, 'movements' );
?>
<div class="page-head">
	<div>
		<h1>Stock move</h1>
		<p class="muted">A delivery adds stock, a write-off removes it. Sales are recorded automatically by the register.</p>
	</div>
	<a class="btn ghost" href="index.php?r=movements">Movement log</a>
</div>
<?php foreach ( $errs as $err ) : ?>
	<p class="flash err"><?php echo e( $err ); ?></p>
<?php endforeach; ?>
<form class="form" method="post" action="index.php?r=movement">
	<input type="hidden" name="csrf" value="<?php echo e( csrf_token() ); ?>">
	<div class="frow full"><label>Product</label>
		<select name="product" required>
			<option value="">Choose a product</option>
			<?php foreach ( $products as $p ) : ?>
			<option value="<?php echo (int) $p['id']; ?>" <?php echo $pid === (int) $p['id'] ? 'selected' : ''; ?>><?php echo e( $p['name'] ); ?> (<?php echo e( $p['sku'] ); ?>), in stock: <?php echo (int) $p['qty']; ?></option>
			<?php endforeach; ?>
		</select>
	</div>
	<div class="frow"><label>Type</label>
		<select name="kind"><option value="in">Delivery (adds stock)</option><option value="out">Write-off (removes stock)</option></select>
	</div>
	<div class="frow"><label>Quantity</label><input name="qty" type="number" min="1" value="1" required></div>
	<div class="frow"><label>Reason</label><input name="reason" placeholder="Delivery, damaged, count" value="Delivery"></div>
	<div class="frow"><label>Note</label><input name="note" placeholder="Supplier invoice number (optional)"></div>
	<div class="frow full"><button class="btn" type="submit">Save</button></div>
</form>
<?php
view_foot();
