<div class="header">
    
    <div class="header_name">
        <h1>Localização@UBI</h1>
    </div>

    <div class="header_nav">

        <div class="header_nav_item">
            <a href="dashboard.php"><span>Dashboard</span></a>
        </div>
        <div class="header_nav_item">
            <a href="administration.php"><span>Administração</span></a>
        </div>

        <div class="header_user">
            <span>
                <?php $time = getdate()["hours"];

                if ($time >= 6 && $time <= 12) {
                    echo "Bom dia, ";
                } else if ($time > 12 && $time < 18) {
                    echo "Boa tarde, ";
                } else {
                    echo "Boa noite, ";
                }

                echo $_SESSION["username"] ?>
            </span>
            <a href="logout.php">
                <img src="./res/logout.png" alt="Logout">
            </a>
        </div>

    </div>
</div>