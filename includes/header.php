<?php require_once __DIR__.'/bootstrap.php'; ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($CFG['app']['name'])?></title><link rel="stylesheet" href="/CampusMarket/css/style.css"></head><body>
<div class="prospect"><?=e($CFG['app']['name'])?></div><header><a class="brand" href="/CampusMarket/">CampusMarket</a><nav>
<a href="/CampusMarket/">Home</a>
<?php if(empty($_SESSION['user_id'])): ?><a href="/CampusMarket/register.php">Register</a><a href="/CampusMarket/login.php">Log-in</a>
<?php else: ?><a href="/CampusMarket/user/dashboard.php">Dashboard</a><a href="/CampusMarket/logout.php">Log-out</a><?php endif; ?>
</nav></header><main>
