<?php
/**
 * Dashboard: today, last seven days, low stock, recent sales.
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

$today = gmdate( 'Y-m-d' );
$t     = $pdo->prepare( 'SELECT COUNT(*) AS orders, COALESCE(SUM(total),0) AS revenue FROM sales WHERE date( created_at ) = ?' );
$t->execute( array( $today ) );
$t      = $t->fetch();
$units  = $pdo->prepare( 'SELECT COALESCE(SUM(i.qty),0) FROM sale_items i JOIN sales s ON s.id = i.sale_id WHERE date( s.created_at ) = ?' );
$units->execute( array( $today ) );
$units  = (int) $units->fetchColumn();
$days   = $pdo->query( "SELECT date( created_at ) AS d, SUM( total ) AS revenue FROM sales WHERE date( created_at ) >= date( 'now', '-6 days' ) GROUP BY d ORDER BY d" )->fetchAll();
$max    = 1.0;
foreach ( $days as $d ) {
	$max = max( $max, (float) $d['revenue'] );
}
$low    = $pdo->query( 'SELECT * FROM products WHERE qty <= reorder ORDER BY ( reorder - qty ) DESC, name LIMIT 6' )->fetchAll();
$recent = $pdo->query( 'SELECT * FROM sales ORDER BY created_at DESC, id DESC LIMIT 6' )->fetchAll();

view_head( 'Dashboard', $user, 'dashboard' );
?>
<div class="page-head">
	<div><h1>Dashboard</h1><p class="muted">Today and the last seven days at a glance.</p></div>
	<div class="actions"><a class="btn" href="index.php?r=pos">Open register</a></div>
</div>
<div class="cards">
	<div class="card"><span>Sales today</span><b><?php echo e( money( (float) $t['revenue'] ) ); ?></b></div>
	<div class="card"><span>Orders today</span><b><?php echo (int) $t['orders']; ?></b></div>
	<div class="card"><span>Average order</span><b><?php echo e( money( (int) $t['orders'] > 0 ? (float) $t['revenue'] / (int) $t['orders'] : 0.0 ) ); ?></b></div>
	<div class="card"><span>Units sold today</span><b><?php echo $units; ?></b></div>
</div>

<section class="block">
	<h2>Last 7 days</h2>
	<div class="bars">
		<?php foreach ( $days as $d ) : ?>
		<div class="bar"><i style="height:<?php echo (int) round( 100 * (float) $d['revenue'] / $max ); ?>px"></i><b><?php echo e( money( (float) $d['revenue'] ) ); ?></b><span><?php echo e( substr( $d['d'], 5 ) ); ?></span></div>
		<?php endforeach; ?>
		<?php if ( ! $days ) : ?><p class="muted">No sales yet.</p><?php endif; ?>
	</div>
</section>

<section class="block">
	<h2>Low stock</h2>
	<?php if ( ! $low ) : ?><p class="muted">Nothing is below its reorder level.</p><?php else : ?>
	<table>
		<thead><tr><th>SKU</th><th>Product</th><th>In stock</th><th>Reorder level</th><th></th></tr></thead>
		<tbody>
		<?php foreach ( $low as $p ) : ?>
			<tr>
				<td class="mono"><?php echo e( $p['sku'] ); ?></td>
				<td><?php echo e( $p['name'] ); ?></td>
				<td class="num <?php echo (int) $p['qty'] <= 0 ? 'zero' : 'warn'; ?>"><?php echo (int) $p['qty']; ?></td>
				<td class="num"><?php echo (int) $p['reorder']; ?></td>
				<td><a href="index.php?r=movement&amp;product=<?php echo (int) $p['id']; ?>">Receive stock</a></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</section>

<section class="block">
	<h2>Recent sales</h2>
	<table>
		<thead><tr><th>Receipt</th><th>Date</th><th>Payment</th><th>Total</th><th></th></tr></thead>
		<tbody>
		<?php foreach ( $recent as $r ) : ?>
			<tr>
				<td class="mono"><?php echo e( $r['receipt_no'] ); ?></td>
				<td class="mono"><?php echo e( substr( $r['created_at'], 0, 16 ) ); ?></td>
				<td><?php echo 'card' === $r['method'] ? 'Card' : 'Cash'; ?></td>
				<td class="num"><?php echo e( money( (float) $r['total'] ) ); ?></td>
				<td><a href="index.php?r=receipt&amp;id=<?php echo (int) $r['id']; ?>">View</a></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</section>
<?php
view_foot();
