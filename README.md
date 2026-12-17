# Optical store · Checkout and membership

The point of sale handles both paid orders and deposits. A cashier can apply a promotion, collect a partial payment, and record the items leaving inventory.

## Follow a sale

The [checkout scenarios](tests/Feature/PosTransactionTest.php) cover items, payment records, stock deductions, and percentage discounts. They also describe what happens if the cart is empty, there is too little stock, or a deposit has no amount.

See [catalog management](tests/Feature/CatalogCrudTest.php) for product maintenance and [the member portal](tests/Feature/MemberPortalTest.php) for the customer view.

Built with [Laravel](https://laravel.com/). The [framework](https://github.com/laravel/framework) is MIT-licensed.
