<?php
// 支付返回页面

if(!defined('IN_PLUGIN'))exit();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="initial-scale=1, maximum-scale=1, user-scalable=no, width=device-width">
<meta name="robots" content="noindex">
<title>支付结果</title>
<link href="/assets/css/checkout.css?v=1" rel="stylesheet">
</head>
<body>
<main class="pay-page"><div class="pay-card"><div class="pay-message">
  <p class="pay-status">正在查询付款结果...</p>
  <p class="pay-desc">稍后页面将自动跳转</p>
</div></div></main>
<script src="<?php echo $cdnpublic?>jquery/1.12.4/jquery.min.js"></script>
<script src="<?php echo $cdnpublic?>layer/3.1.1/layer.js"></script>
<script>
    function loadmsg() {
        $.ajax({
            type: "GET",
            dataType: "json",
            url: "/getshop.php",
            data: {type: "wxpay", trade_no: <?php echo json_encode($order['trade_no'])?>},
            success: function (data) {
                if (data.code == 1) {
                    layer.msg('支付成功，正在跳转...', {icon: 16, shade: 0.1, time: 15000});
                    window.location.href = data.backurl;
                }else{
                    setTimeout(loadmsg, 2000);
                }
            },
            error: function () {
                setTimeout(loadmsg, 2000);
            }
        });
    }
    window.onload = loadmsg;
</script>
</body>
</html>
