<?php


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Memory Test</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/normalize/8.0.1/normalize.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="styles.css">
    
</head>
<?php include 'includes/header.php'; ?> 
<div class="game-container">


<iframe src="https://playsnake.org/embed/" width="800" height="600"></iframe>

</div>

<div class="item-center">
    <a href="index.php" class="btn btn-history ">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>




  <?php include 'includes/footer.php'; ?>
</body>
<style>
    .game-container {
        display: flex;
        margin-top: 80px;
        justify-content: center;
    }
    .item-center {
        margin-top: 20px;
        text-align: center;
    }
    .btn-history {
        margin-top: 10px;
    }
    @media (max-width: 600px) {
        .game-container {
            flex-direction: column;
            align-items: center;
        }
        iframe {
            width: 100%;
            height: 400px;
        }
    }

</style>
</html>

