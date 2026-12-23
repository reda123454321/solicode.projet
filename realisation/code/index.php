
<?php
$json = file_get_contents("data.json");
$products = json_decode($json, true);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PYRAMIX</title>
    <link rel="stylesheet" href="index.css">
</head>

<body>

    <div class="search">

        <button id="menu">☰</button>

        <img src="../images/logo.png" alt="PYRAMIX">

        <input type="search" placeholder="Search">

        <nav class="nav">
            <a href="">Sign in</a>
            <a href="">About</a>
            <a href="">Admins</a>
        </nav>

    </div>

    <header class="header">
    </header>

    <main class="main">

        <?php
        require_once "function.php";
        $products= get_products();
         foreach ($products as $product) { ?>

            <section class="card">

                <h3>
                    <?= htmlspecialchars($product["category"] . " " . $product["name"]) ?>
                </h3>

                <img
                    src="<?= htmlspecialchars($product["image"]) ?>"
                    alt="<?= htmlspecialchars($product["name"]) ?>"
                >

                <p>COLOR :</p>

                <button class="red">RED</button>
                <button class="blue">BLUE</button>
                <button class="black">BLACK</button>
                <button class="gray">GRAY</button>
                <button class="purple">PURPLE</button>

                <label>QUANTITY :</label>

                <button class="buttonplus">+</button>
                <button class="buttonmoins">-</button>

                <p class="message"></p>

                <a href="" class="shopnow">SHOP NOW</a>

                <br><br>

                <a href="">COPY INVITATION LINK</a>

            </section>

        <?php } ?>

    </main>

    <script src="index.js"></script>

</body>

</html>
