<?php
// 微信扫码支付页面

if(!defined('IN_PLUGIN'))exit();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="initial-scale=1, maximum-scale=1, user-scalable=no, width=device-width">
<meta name="renderer" content="webkit">
<meta name="robots" content="noindex">
<title>订单支付</title>
<link href="/assets/css/checkout.css?v=1" rel="stylesheet">
</head>
<body>
<main class="pay-page">
  <div class="pay-card">
    <section class="pay-section">
      <p class="pay-label">应付金额</p>
      <p class="pay-amount"><small>¥</small><?php echo $order['realmoney']?></p>
    </section>

    <section class="pay-section">
      <p class="pay-method"><img src="/assets/pay/icon/wxpay.svg" alt="">微信支付</p>
      <div class="pay-qr">
        <div class="pay-qr-box"><div id="qrcode"></div></div>
      </div>
      <p class="pay-hint">请使用微信“扫一扫”扫描二维码完成付款</p>
      <!-- 手机打开本页时扫不了自己屏幕上的码，改为复制链接 -->
      <div class="pay-mobile" hidden>
        <ol class="pay-steps">
          <li>点击“复制付款链接”</li>
          <li>打开微信，粘贴到任一聊天（如“文件传输助手”）并发送</li>
          <li>点击发出的链接完成付款</li>
        </ol>
        <div class="pay-actions">
          <button type="button" class="pay-btn pay-btn-primary" id="copy-btn">复制付款链接</button>
        </div>
        <input type="text" class="pay-link-input" id="code-url" readonly hidden>
      </div>
      <p class="pay-status">等待付款，付款成功后页面自动跳转</p>
    </section>

    <section class="pay-section">
      <dl class="pay-info">
        <div><dt>商品名称</dt><dd><?php echo $order['name']?></dd></div>
        <div><dt>订单号</dt><dd><?php echo htmlspecialchars($order['out_trade_no'])?></dd></div>
      </dl>
    </section>
  </div>
</main>
<script src="<?php echo $cdnpublic?>jquery/1.12.4/jquery.min.js"></script>
<script src="<?php echo $cdnpublic?>layer/3.1.1/layer.js"></script>
<script src="<?php echo $cdnpublic?>jquery.qrcode/1.0/jquery.qrcode.min.js"></script>
<script src="<?php echo $cdnpublic?>clipboard.js/1.7.1/clipboard.min.js"></script>
<script>
    // code_url 来自上游接口，按 JSON 输出，避免引号等字符破坏脚本
    var code_url = <?php echo json_encode($code_url, JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE)?>;
    var trade_no = <?php echo json_encode($order['trade_no'])?>;
    if(code_url.indexOf('data:image/') === 0){
        $('#qrcode').append($('<img alt="">').attr('src', code_url));
    }else{
        $('#qrcode').qrcode({
            text: code_url,
            width: 400,
            height: 400,
            foreground: "#000000",
            background: "#ffffff",
            typeNumber: -1
        });
        // 微信内置浏览器只能长按识别图片，不能识别 canvas
        if(navigator.userAgent.indexOf('MicroMessenger/') > -1){
            var canvas = $('#qrcode canvas')[0];
            $('#qrcode').empty().append($('<img alt="">').attr('src', canvas.toDataURL('image/png')));
        }
    }
    var clipboard = new Clipboard('#copy-btn', {text: function(){ return code_url; }});
    clipboard.on('success', function(){
        layer.msg('已复制，请在微信中粘贴并发送');
    });
    clipboard.on('error', function(){
        $('#code-url').val(code_url).prop('hidden', false).select();
        layer.msg('复制失败，请手动复制下方链接');
    });
    function loadmsg() {
        $.ajax({
            type: "GET",
            dataType: "json",
            url: "/getshop.php",
            data: {type: "wxpay", trade_no: trade_no},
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
    var isMobile = function (){
        var ua = navigator.userAgent;
        var ipad = ua.match(/(iPad).*OS\s([\d_]+)/),
        isIphone = !ipad && ua.match(/(iPhone\sOS)\s([\d_]+)/),
        isAndroid = ua.match(/(Android)\s+([\d.]+)/);
        return isIphone || isAndroid;
    }
    window.onload = function(){
        if(isMobile()){
            $('.pay-mobile').prop('hidden', false);
        }
        setTimeout(loadmsg, 2000);
    }
</script>
</body>
</html>
