<?php
/**
 * Register: product grid, cart kept in the session, checkout.
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

$cart = isset( $_SESSION['cart'] ) && is_array( $_SESSION['cart'] ) ? $_SESSION['cart'] : array();
$q    = input( 'q' );
$cat  = input( 'cat' );
$back = 'index.php?r=pos' . ( '' !== $q ? '&q=' . rawurlencode( $q ) : '' ) . ( '' !== $cat ? '&cat=' . rawurlencode( $cat ) : '' );

/**
 * Load a product by id.
 *
 * @param PDO $pdo Connection.
 * @param int $id  Product id.
 * @return array|null
 */
function pos_product( PDO $pdo, int $id ): ?array {
	$s = $pdo->prepare( 'SELECT * FROM products WHERE id = ?' );
	$s->execute( array( $id ) );
	$r = $s->fetch();
	return $r ?: null;
}

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	if ( ! csrf_ok( input( 'csrf' ) ) ) {
		flash( 'The form expired. Please try again.', 'err' );
		redirect( $back );
	}
	$do  = input( 'do' );
	$pid = input_int( 'pid' );
	if ( in_array( $do, array( 'add', 'inc', 'dec', 'remove' ), true ) ) {
		$p = pos_product( $pdo, $pid );
		if ( $p ) {
			$have = (int) ( $cart[ $pid ] ?? 0 );
			if ( 'add' === $do || 'inc' === $do ) {
				if ( $have + 1 > (int) $p['qty'] ) {
					flash( 'Only ' . (int) $p['qty'] . ' of ' . $p['name'] . ' in stock.', 'err' );
				} else {
					$cart[ $pid ] = $have + 1;
				}
			} elseif ( 'dec' === $do ) {
				$cart[ $pid ] = $have - 1;
			} else {
				$cart[ $pid ] = 0;
			}
			if ( ( $cart[ $pid ] ?? 0 ) <= 0 ) {
				unset( $cart[ $pid ] );
			}
		}
		$_SESSION['cart'] = $cart;
		redirect( $back );
	}
	if ( 'clear' === $do ) {
		$_SESSION['cart'] = array();
		redirect( $back );
	}
	if ( 'checkout' === $do ) {
		$lines    = array();
		$subtotal = 0.0;
		$bad      = '';
		foreach ( $cart as $id => $n ) {
			$p = pos_product( $pdo, (int) $id );
			if ( ! $p ) {
				continue;
			}
			if ( $n > (int) $p['qty'] ) {
				$bad = 'Not enough stock for ' . $p['name'] . ' (' . (int) $p['qty'] . ' left).';
				break;
			}
			$lines[]   = array( $p, (int) $n );
			$subtotal += (float) $p['price'] * (int) $n;
		}
		$discount = max( 0.0, min( input_float( 'discount' ), $subtotal ) );
		$tax      = round( ( $subtotal - $discount ) * VIZORA_TAX_RATE, 2 );
		$total    = round( $subtotal - $discount + $tax, 2 );
		$method   = 'card' === input( 'method' ) ? 'card' : 'cash';
		$tendered = 'cash' === $method ? input_float( 'tendered', $total ) : $total;
		if ( ! $lines ) {
			$bad = 'The cart is empty.';
		} elseif ( '' === $bad && $tendered + 0.001 < $total ) {
			$bad = 'Cash received is less than the total (' . money( $total ) . ').';
		}
		if ( '' !== $bad ) {
			flash( $bad, 'err' );
			redirect( $back );
		}
		$sid = vizora_record_sale(
			$pdo,
			$lines,
			array(
				'subtotal'   => $subtotal,
				'discount'   => $discount,
				'tax'        => $tax,
				'total'      => $total,
				'method'     => $method,
				'tendered'   => $tendered,
				'change_due' => max( 0.0, round( $tendered - $total, 2 ) ),
			),
			(int) $user['id'],
			gmdate( 'Y-m-d H:i:s' )
		);
		$_SESSION['cart'] = array();
		redirect( 'index.php?r=receipt&id=' . $sid );
	}
	redirect( $back );
}

$sql  = 'SELECT * FROM products WHERE 1 = 1';
$args = array();
if ( '' !== $q ) {
	$sql   .= ' AND ( name LIKE ? OR sku LIKE ? )';
	$args[] = '%' . $q . '%';
	$args[] = '%' . $q . '%';
}
if ( '' !== $cat ) {
	$sql   .= ' AND category = ?';
	$args[] = $cat;
}
$stmt = $pdo->prepare( $sql . ' ORDER BY category, name' );
$stmt->execute( $args );
$grid = $stmt->fetchAll();
$cats = $pdo->query( 'SELECT DISTINCT category FROM products WHERE category <> "" ORDER BY category' )->fetchAll( PDO::FETCH_COLUMN );

$rows     = array();
$subtotal = 0.0;
foreach ( $cart as $id => $n ) {
	$p = pos_product( $pdo, (int) $id );
	if ( $p ) {
		$rows[]    = array( $p, (int) $n );
		$subtotal += (float) $p['price'] * (int) $n;
	}
}
$tax   = round( $subtotal * VIZORA_TAX_RATE, 2 );
$total = round( $subtotal + $tax, 2 );

view_head( 'Register', $user, 'pos' );
$csrf = csrf_token();
?>
<div class="pos">
	<section class="pos-products">
		<form class="filters" method="get" action="index.php">
			<input type="hidden" name="r" value="pos">
			<input type="search" name="q" value="<?php echo e( $q ); ?>" placeholder="Search by name or SKU">
			<select name="cat">
				<option value="">All categories</option>
				<?php foreach ( $cats as $c ) : ?>
				<option value="<?php echo e( $c ); ?>" <?php echo $cat === $c ? 'selected' : ''; ?>><?php echo e( $c ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit">Find</button>
			<?php if ( '' !== $q || '' !== $cat ) : ?><a class="reset" href="index.php?r=pos">Clear</a><?php endif; ?>
		</form>
		<div class="grid">
			<?php if ( ! $grid ) : ?><p class="muted">No products match.</p><?php endif; ?>
			<?php foreach ( $grid as $p ) : $out = (int) $p['qty'] <= 0; ?>
			<form method="post" action="<?php echo e( $back ); ?>" class="tile <?php echo $out ? 'off' : ''; ?>">
				<input type="hidden" name="csrf" value="<?php echo e( $csrf ); ?>">
				<input type="hidden" name="do" value="add">
				<input type="hidden" name="pid" value="<?php echo (int) $p['id']; ?>">
				<button type="submit" <?php echo $out ? 'disabled' : ''; ?>>
					<b><?php echo e( $p['name'] ); ?></b>
					<span class="price"><?php echo e( money( (float) $p['price'] ) ); ?></span>
					<span class="stock <?php echo $out ? 'zero' : ( (int) $p['qty'] <= (int) $p['reorder'] ? 'warn' : '' ); ?>"><?php echo $out ? 'Out of stock' : (int) $p['qty'] . ' in stock'; ?></span>
				</button>
			</form>
			<?php endforeach; ?>
		</div>
	</section>

	<aside class="cart">
		<h2>Current sale</h2>
		<?php if ( ! $rows ) : ?>
			<p class="muted">Tap a product to add it.</p>
		<?php else : ?>
		<table class="cart-table">
			<?php foreach ( $rows as $r ) : list( $p, $n ) = $r; ?>
			<tr>
				<td><?php echo e( $p['name'] ); ?><br><span class="muted"><?php echo e( money( (float) $p['price'] ) ); ?> each</span></td>
				<td class="qtyctl">
					<?php foreach ( array( 'dec' => '-', 'inc' => '+' ) as $act => $sym ) : ?>
					<form method="post" action="<?php echo e( $back ); ?>">
						<input type="hidden" name="csrf" value="<?php echo e( $csrf ); ?>">
						<input type="hidden" name="do" value="<?php echo e( $act ); ?>">
						<input type="hidden" name="pid" value="<?php echo (int) $p['id']; ?>">
						<button type="submit" class="mini"><?php echo e( $sym ); ?></button>
					</form>
					<?php if ( 'dec' === $act ) : ?><span class="n"><?php echo (int) $n; ?></span><?php endif; ?>
					<?php endforeach; ?>
				</td>
				<td class="num"><?php echo e( money( (float) $p['price'] * $n ) ); ?></td>
			</tr>
			<?php endforeach; ?>
		</table>
		<dl class="sum">
			<dt>Subtotal</dt><dd><?php echo e( money( $subtotal ) ); ?></dd>
			<dt>Tax (<?php echo e( rtrim( rtrim( number_format( VIZORA_TAX_RATE * 100, 2 ), '0' ), '.' ) ); ?>%)</dt><dd><?php echo e( money( $tax ) ); ?></dd>
			<dt class="big">Total</dt><dd class="big"><?php echo e( money( $total ) ); ?></dd>
		</dl>
		<form method="post" action="<?php echo e( $back ); ?>" class="pay">
			<input type="hidden" name="csrf" value="<?php echo e( $csrf ); ?>">
			<input type="hidden" name="do" value="checkout">
			<label>Discount (<?php echo e( VIZORA_CURRENCY ); ?>)<input name="discount" type="number" step="0.01" min="0" value="0"></label>
			<label>Payment
				<select name="method"><option value="cash">Cash</option><option value="card">Card</option></select>
			</label>
			<label>Cash received<input name="tendered" type="number" step="0.01" min="0" value="<?php echo e( number_format( $total, 2, '.', '' ) ); ?>"></label>
			<button class="btn charge" type="submit">Charge <?php echo e( money( $total ) ); ?></button>
		</form>
		<form method="post" action="<?php echo e( $back ); ?>">
			<input type="hidden" name="csrf" value="<?php echo e( $csrf ); ?>">
			<input type="hidden" name="do" value="clear">
			<button class="linkbtn" type="submit">Clear sale</button>
		</form>
		<?php endif; ?>
	</aside>
</div>
<?php
view_foot();
