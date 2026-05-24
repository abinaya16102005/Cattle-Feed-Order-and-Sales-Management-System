<!DOCTYPE html>
<html>
<head>
<title>Lorry Tracking</title>
<style>
#road{width:100%;height:200px;background:#444;position:relative;}
#truck{width:80px;position:absolute;top:80px;left:0;}
</style>
</head>
<body>

<h3>🚚 Live Delivery Tracking</h3>
<div id="road">
<img src="truck.png" id="truck">
</div>

<script>
let pos=0;
setInterval(()=>{
pos+=5;
document.getElementById("truck").style.left=pos+"px";
},100);
</script>

</body>
</html>
