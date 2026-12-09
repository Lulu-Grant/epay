# P5 官方支付宝收银页首屏二维码

## 生效范围

官方 `alipay` 插件返回 `type=qrcode` 并进入 `alipay_qrcode` 页面时，PHP 尝试对已有付款链接编码。链接须为至多 96 字节的可打印 ASCII HTTPS 地址。支持 `qr.alipay.com` 的付款路径，以及官方插件为当前平台单号生成的本站 `submitwap`、`jspay`、`apppay`、`jsapipay`、`preauth` 路径。链接带有用户信息、片段、非标准端口或不安全字符时走回退。

使用原始链接的完整字节生成 230 × 230 的 SVG，纠错级别 M，四模块静区。SVG 随订单 HTML 返回，响应声明 `Cache-Control: private, no-store, max-age=0`。移动端按钮仍使用原始链接，状态轮询仍走原接口。MAPI 返回值、上游预下单耗时、PC 官方 iframe 和商户通知不在此次改动范围。

## 自动回退与整版回退

- 链接过长、来自其他域名或不符合上述条件，继续使用原页面的 jQuery 二维码逻辑。已有图片继续按图片显示。
- 编码器抛错或输出不完整，订单页沿用已经取得的链接，仅加载一次前端二维码库。服务端仅记 `[alipay-inline-qr] render_failed`，不记付款链接。此回退依赖浏览器成功加载原有脚本。
- 若上线后出现扫码内容不符、订单串码、收银页错误或订单 HTML 被共享缓存，立即把 P5 当前版本指针切回发布前记录的目录，重载 PHP 8.4 FPM，并复测收银与登录入口。此次发布没有数据库迁移。

## 验收

1. 在 PHP 8.4 下运行以下命令。要求正常链接和 96 字节链接首份 HTML 各含一个 SVG，97 字节、图片、scheme、第三方和编码器缺失均走回退。50 条不同的 96 字节链接，热态编码 P95 ≤ 80 ms，单个 SVG gzip ≤ 4096 字节。
2. 浏览器测试需要本机回环 MariaDB 测试实例、仓库既有的防御测试夹具，以及 Node 模块 `playwright`、`pngjs`、`jsqr`。可用 `EPAY_TEST_CHROME` 指向已安装的 Chrome。要求通过真实 submit 和 MAPI 入口创建不同的本地待支付订单。桌面和手机尺寸屏蔽外部脚本后，截图必须解码成各自原始链接，包括 `&` 和百分号编码。长链接须在启用脚本时解码成功。每次打开测试二维码页，上游调用增量须恰好为 1。
3. 上线后通过已启用的 P5 测试支付入口自然路由一笔支付宝待支付单，核对金额和订单状态。若进入适用页面，验证首份响应、缓存头、二维码解码和原链接完全一致；若实际走其他通道，记录实际分支，保留本地适用路径的验收结果。全程无需付款。

```sh
php scripts/alipay-inline-qr-regression.php
php scripts/alipay-inline-qr-regression.php --missing-encoder
node scripts/payer-ip-http-regression.cjs --inline-qr
node scripts/payer-ip-http-regression.cjs --origin-auth
node scripts/merchant-defense-browser.spec.cjs
```
