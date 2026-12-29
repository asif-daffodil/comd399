<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="./style.css">
</head>
<body>
    <?php
        $msg = function () {
            return "<h1>Hello World!</h1>";
        };
        echo $msg();

        echo "<br>";

        $cities = ["Dhaka", "Rajshahi", "Khulna", "Rongpur"];
        echo $cities[0];

        echo "<br>";

        if (5 > 6) {
            echo "ha ha ha";
        }else {
            echo "ho ho ho";
        }

        echo "<br>";

        $n = 0;
        while($n < 10) {
            echo $n++;
        }

        echo "<br>";

        for ($i=0; $i < 10; $i++) { 
            echo $i;
        }
    ?>
    <hr>
    <button id="btn1">Read more</button>
    <script src="./script.js"></script>
</body>
</html>