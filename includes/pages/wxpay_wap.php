<?php
// 微信手机扫码支付页面

if (!defined('IN_PLUGIN'))
    exit();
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
      <ol class="pay-steps">
        <li>点击“复制付款链接”</li>
        <li>打开微信，粘贴到任一聊天（如“文件传输助手”）并发送</li>
        <li>点击发出的链接完成付款</li>
      </ol>
      <div class="pay-actions">
        <button type="button" class="pay-btn pay-btn-primary" id="copy-btn">复制付款链接</button>
      </div>
      <input type="text" class="pay-link-input" id="code-url" readonly hidden>
      <div class="pay-actions pay-actions-2">
        <a class="pay-btn" href="weixin://">打开微信</a>
        <button type="button" class="pay-btn" id="check-btn">我已完成支付</button>
      </div>
      <details class="pay-alt">
        <summary>改用二维码付款</summary>
        <div class="pay-qr">
          <div class="pay-qr-box" data-size="sm"><div id="qrcode"></div></div>
          <button type="button" class="pay-text-btn" id="save-btn">保存二维码</button>
          <p class="pay-hint">保存后在微信“扫一扫”中从相册选取</p>
        </div>
      </details>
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
    var qr_image = code_url;
    if(code_url.indexOf('data:image/') !== 0){
        $('#qrcode').qrcode({
            text: code_url,
            width: 320,
            height: 320,
            foreground: "#000000",
            background: "#ffffff",
            typeNumber: -1
        });
        qr_image = $('#qrcode canvas')[0].toDataURL('image/png');
    }
    // 用图片展示，手机上可以长按保存
    $('#qrcode').empty().append($('<img alt="">').attr('src', qr_image));
    var clipboard = new Clipboard('#copy-btn', {text: function(){ return code_url; }});
    clipboard.on('success', function(){
        layer.msg('已复制，请在微信中粘贴并发送');
    });
    clipboard.on('error', function(){
        $('#code-url').val(code_url).prop('hidden', false).select();
        layer.msg('复制失败，请手动复制下方链接');
    });
    $('#save-btn').click(function(){
        var a = document.createElement('a');
        a.download = '付款二维码.png';
        a.href = qr_image;
        a.dispatchEvent(new MouseEvent('click'));
        layer.msg('如未保存成功，请长按二维码图片保存');
    });
    function query(onUnpaid) {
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
                    onUnpaid();
                }
            },
            error: function () {
                onUnpaid(true);
            }
        });
    }
    function loadmsg() {
        query(function(){ setTimeout(loadmsg, 2000); });
    }
    $('#check-btn').click(function(){
        query(function(failed){
            layer.msg(failed ? '查询失败，请稍后重试' : '暂未查询到付款，请完成付款后重试', {shade: 0, time: 1500});
        });
    });
    window.onload = function () {
        window.onpopstate = function (e) {
            if (e.state == 'forward' || confirm('是否取消支付并返回？')) {
                window.history.back();
            } else {
                e.preventDefault();
                window.history.pushState('forward', null, '');
            }
        };
        window.history.pushState('forward', null, '');
        setTimeout(loadmsg, 3000);
    }
</script>
</body>
</html>
