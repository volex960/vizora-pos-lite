<?php
/**
 * Printable receipt.
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

$stmt = $pdo->prepare( 'SELECT s.*, u.name AS cashier FROM sales s LEFT JOIN users u ON u.id = s.user_id WHERE s.id = ?' );
$stmt->execute( array( input_int( 'id' ) ) );
$sale = $stmt->fetch();
if ( ! $sale ) {
	flash( 'Receipt not found.', 'err' );
	redirect( 'index.php?r=sales' );
}
$items = $pdo->prepare( 'SELECT * FROM sale_items WHERE sale_id = ? ORDER BY id' );
$items->execute( array( $sale['id'] ) );
$items = $items->fetchAll();

view_head( 'Receipt ' . $sale['receipt_no'], $user, 'sales' );
?>
<div class="page-head">
	<div><h1>Receipt <?php echo e( $sale['receipt_no'] ); ?></h1><p class="muted">Sale recorded and stock updated.</p></div>
	<div class="actions">
		<a class="btn" href="index.php?r=pos">New sale</a>
		<a class="btn ghost" href="index.php?r=sales">All sales</a>
		<button class="btn ghost" type="button" onclick="window.print()">Print</button>
	</div>
</div>
<div class="receipt">
	<h3><?php echo e( VIZORA_STORE_NAME ); ?></h3>
	<p class="muted center"><?php echo e( $sale['receipt_no'] ); ?> &middot; <?php echo e( substr( $sale['created_at'], 0, 16 ) ); ?> UTC<br>Cashier: <?php echo e( $sale['cashier'] ); ?></p>
	<table>
		<?php foreach ( $items as $i ) : ?>
		<tr><td><?php echo e( $i['name'] ); ?><br><span class="muted"><?php echo (int) $i['qty']; ?> x <?php echo e( money( (float) $i['price'] ) ); ?></span></td><td class="num"><?php echo e( money( (float) $i['price'] * (int) $i['qty'] ) ); ?></td></tr>
		<?php endforeach; ?>
	</table>
	<dl class="sum">
		<dt>Subtotal</dt><dd><?php echo e( money( (float) $sale['subtotal'] ) ); ?></dd>
		<?php if ( (float) $sale['discount'] > 0 ) : ?><dt>Discount</dt><dd>-<?php echo e( money( (float) $sale['discount'] ) ); ?></dd><?php endif; ?>
		<dt>Tax</dt><dd><?php echo e( money( (float) $sale['tax'] ) ); ?></dd>
		<dt class="big">Total</dt><dd class="big"><?php echo e( money( (float) $sale['total'] ) ); ?></dd>
		<dt><?php echo 'card' === $sale['method'] ? 'Paid by card' : 'Cash received'; ?></dt><dd><?php echo e( money( (float) $sale['tendered'] ) ); ?></dd>
		<?php if ( (float) $sale['change_due'] > 0 ) : ?><dt>Change</dt><dd><?php echo e( money( (float) $sale['change_due'] ) ); ?></dd><?php endif; ?>
	</dl>
	<p class="muted center">Thank you for shopping with us.</p>
</div>
<?php
view_foot();
