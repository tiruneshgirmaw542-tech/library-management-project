<?php
$pageTitle = 'Menu Items';
include 'header.php';
?>
                <section class="menu">
     <h2 class="menu-head">Menu Items</h2>
     <div class="menu-container">
            <div class="breakfast">
                <div class="food-image">
            <img src="images/1600px-Beyaynetu_ethiopian_food.webp" alt="breakfast image">
            <div class="breakfast-d">
                <h3>Breakfast</h3>
            <p>Burgher:<span>price=</span><b>500Birr</b></p>
           <p>yoghurt:<span>price=</span><b>150Birr</b></p>
            <p>Bread:<span>price=</span><b>200Birr</b></p>
            <div style="margin-top:8px;">
                <a href="foodOrder.php?preselect=Burgher&price=500" class="btn btn-primary">Order (Bank)</a>
                <a href="foodOrder.php?preselect=Burgher&price=500" class="btn" style="margin-left:6px;">Order (Card)</a>
            </div>
            </div>
        </div>

        </div>
        
        <div class="lunch">
            <div class="food-image">
            <img src="images/OIP (1).webp" alt="lunch">
        
        <div class="lunch-d">
            <h3>lunch</h3>
            <p>Shiro:<span>price =</span><b>150birr</b></p>
            <p>Tibs:<span>price= </span><b>500birr</b></p>
            <p>kitfo:<span>price =</span><b>700birr</b></p>
            <div style="margin-top:8px;">
                <a href="foodOrder.php?preselect=Shiro&price=150" class="btn btn-primary">Order (Bank)</a>
            </div>
        </div>
        </div>
         </div>
        
        <div class="dinner">
            <div class="food-image">
            <img src="images/OIP.webp" alt="dinner">
        
        <div class="dinner-d">

            <h3>Dinner</h3>
            <p>Shiro:<span>price=</span><b>150birr</b></p>
            <p>Doro Wott:<span>price=</span><b>1500birr</b></p>
            <p>pasta:<span>price=</span><b>200birr</b></p>
            <div style="margin-top:8px;">
                <a href="foodOrder.php?preselect=Doro%20Wott&price=1500" class="btn btn-primary">Order (Bank)</a>
            </div>
            </div>
        </div>
        </div>

        </div>

     </section>

<?php include 'footer.php'; ?>