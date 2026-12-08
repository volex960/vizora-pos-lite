<?php
/**
 * Products list with search and low-stock filter.
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

$q    = input( 'q' );
$only = input( 'low' );
$sql  = 'SELECT * FROM products WHERE 1 = 1';
$args = array();
if ( '' !== $q ) {
	$sql   .= ' AND ( name LIKE ? OR sku LIKE ? OR category LIKE ? )';
	$like   = '%' . $q . '%';
	$args[] = $like;
	$args[] = $like;
	$args[] = $like;
}
if ( '1' === $only ) {
	$sql .= ' AND qty <= reorder';
}
$stmt = $pdo->prepare( $sql . ' ORDER BY name ASC' );
$stmt->execute( $args );
$rows = $stmt->fetchAll();

view_head( 'Products', $user, 'products' );
?>
<div class="page-head">
	<div>
		<h1>Products</h1>
		<p class="muted"><?php echo count( $rows ); ?> shown of <?php echo (int) $pdo->query( 'SELECT COUNT(*) FROM products' )->fetchColumn(); ?>.</p>
	</div>
	<div class="actions">
		<a class="btn ghost" href="index.php?r=export&amp;what=products">Export CSV</a>
		<a class="btn" href="index.php?r=product">New product</a>
	</div>
</div>

<form class="filters" method="get" action="index.php">
	<input type="hidden" name="r" value="products">
	<input type="search" name="q" value="<?php echo e( $q ); ?>" placeholder="Search by name, SKU or category">
	<label class="check"><input type="checkbox" name="low" value="1" <?php echo '1' === $only ? 'checked' : ''; ?>> Low stock only</label>
	<button type="submit">Search</button>
	<?php if ( '' !== $q || '1' === $only ) : ?><a class="reset" href="index.php?r=products">Clear</a><?php endif; ?>
</form>

<table>
	<thead><tr><th>SKU</th><th>Product</th><th>Category</th><th>In stock</th><th>Cost</th><th>Price</th><th></th></tr></thead>
	<tbody>
	<?php if ( ! $rows ) : ?><tr><td colspan="7" class="muted">No products match.</td></tr><?php endif; ?>
	<?php foreach ( $rows as $p ) : ?>
		<tr>
			<td class="mono"><?php echo e( $p['sku'] ); ?></td>
			<td><?php echo e( $p['name'] ); ?></td>
			<td class="muted"><?php echo e( $p['category'] ); ?></td>
			<td class="num <?php echo (int) $p['qty'] <= 0 ? 'zero' : ( (int) $p['qty'] <= (int) $p['reorder'] ? 'warn' : '' ); ?>"><?php echo (int) $p['qty']; ?></td>
			<td class="num"><?php echo e( money( (float) $p['cost'] ) ); ?></td>
			<td class="num"><?php echo e( money( (float) $p['price'] ) ); ?></td>
			<td class="row-actions">
				<a href="index.php?r=product&amp;id=<?php echo (int) $p['id']; ?>">Edit</a>
				<a href="index.php?r=movement&amp;product=<?php echo (int) $p['id']; ?>">Stock move</a>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<?php
view_foot();
