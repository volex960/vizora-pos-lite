<?php
/**
 * Sales history with filters.
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

$from   = input( 'from' );
$to     = input( 'to' );
$method = input( 'method' );
$sql    = 'SELECT s.*, ( SELECT SUM( qty ) FROM sale_items WHERE sale_id = s.id ) AS units FROM sales s WHERE 1 = 1';
$args   = array();
if ( '' !== $from ) {
	$sql   .= ' AND date( s.created_at ) >= date( ? )';
	$args[] = $from;
}
if ( '' !== $to ) {
	$sql   .= ' AND date( s.created_at ) <= date( ? )';
	$args[] = $to;
}
if ( in_array( $method, array( 'cash', 'card' ), true ) ) {
	$sql   .= ' AND s.method = ?';
	$args[] = $method;
}
$stmt = $pdo->prepare( $sql . ' ORDER BY s.created_at DESC, s.id DESC LIMIT 200' );
$stmt->execute( $args );
$rows = $stmt->fetchAll();
$sum  = 0.0;
foreach ( $rows as $r ) {
	$sum += (float) $r['total'];
}

view_head( 'Sales', $user, 'sales' );
?>
<div class="page-head">
	<div><h1>Sales</h1><p class="muted"><?php echo count( $rows ); ?> sales shown, <?php echo e( money( $sum ) ); ?> in total (latest 200).</p></div>
	<div class="actions">
		<a class="btn ghost" href="index.php?r=export&amp;what=sales">Export CSV</a>
		<a class="btn" href="index.php?r=pos">New sale</a>
	</div>
</div>
<form class="filters" method="get" action="index.php">
	<input type="hidden" name="r" value="sales">
	<label class="inline">From <input type="date" name="from" value="<?php echo e( $from ); ?>"></label>
	<label class="inline">To <input type="date" name="to" value="<?php echo e( $to ); ?>"></label>
	<select name="method">
		<option value="">All payments</option>
		<option value="cash" <?php echo 'cash' === $method ? 'selected' : ''; ?>>Cash</option>
		<option value="card" <?php echo 'card' === $method ? 'selected' : ''; ?>>Card</option>
	</select>
	<button type="submit">Filter</button>
	<a class="reset" href="index.php?r=sales">Clear</a>
</form>
<table>
	<thead><tr><th>Receipt</th><th>Date</th><th>Items</th><th>Payment</th><th>Total</th><th></th></tr></thead>
	<tbody>
	<?php if ( ! $rows ) : ?><tr><td colspan="6" class="muted">No sales match.</td></tr><?php endif; ?>
	<?php foreach ( $rows as $r ) : ?>
		<tr>
			<td class="mono"><?php echo e( $r['receipt_no'] ); ?></td>
			<td class="mono"><?php echo e( substr( $r['created_at'], 0, 16 ) ); ?></td>
			<td class="num"><?php echo (int) $r['units']; ?></td>
			<td><span class="tag <?php echo 'card' === $r['method'] ? 'in' : 'out'; ?>"><?php echo 'card' === $r['method'] ? 'Card' : 'Cash'; ?></span></td>
			<td class="num"><?php echo e( money( (float) $r['total'] ) ); ?></td>
			<td><a href="index.php?r=receipt&amp;id=<?php echo (int) $r['id']; ?>">View</a></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<?php
view_foot();
