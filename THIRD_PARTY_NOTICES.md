# 第三方开源组件说明

## ALTCHA JavaScript 组件

- 项目：ALTCHA — Privacy-first, self-hosted CAPTCHA widget
- 版本：3.6.0
- 官方仓库：https://github.com/altcha-org/altcha
- NPM 包：https://www.npmjs.com/package/altcha
- 官网与协议说明：https://altcha.org / https://altcha.org/docs/
- 许可：MIT License
- 版权：Copyright (c) 2023-2026 Daniel Regeci, BAU Software s.r.o.
- 本地文件：`assets/vendor/altcha/altcha.min.js`、`zh-cn.js`
- 完整许可原文：`assets/vendor/altcha/LICENSE`
- 上游元数据：`assets/vendor/altcha/package.json`

浏览器端使用官方开源组件显示验证控件、执行本地工作量证明并生成签名载荷。脚本和中文语言包均已本地打包，不从 CDN 加载；MIT 许可允许个人及商业项目使用、修改和再分发，本包保留完整版权与许可声明。

## ALTCHA PHP 官方校验库

- 项目：altcha-lib-php — ALTCHA 官方服务端挑战与校验库
- 版本：0.1.4（兼容 PHP 7.4+）
- 官方仓库：https://github.com/altcha-org/altcha-lib-php
- 包来源：https://packagist.org/packages/altcha-org/altcha
- 许可：MIT License
- 版权：Copyright (c) 2023 Daniel Regeci
- 本地目录：`lib/altcha/`
- 完整许可原文：`lib/altcha/LICENSE`

只在服务端签发挑战、校验 HMAC 签名和答案，不连接任何外部接口。项目附带轻量 PSR-4 自动加载文件，目标主机无需 Composer。

## Tabler

- 项目：Tabler — Free and open source admin dashboard UI kit
- 版本：@tabler/core 1.4.0
- 官方仓库：https://github.com/tabler/tabler
- CSS 来源：https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler.min.css
- 许可：MIT License
- 版权：Copyright (c) 2018-2026 The Tabler Authors
- 本地文件：`assets/vendor/tabler.min.css`
- 完整许可原文：`assets/vendor/tabler.LICENSE`

Tabler 用于本系统后台的基础组件样式。其 MIT 许可允许个人及商业项目使用、修改和再分发，但需保留版权及许可声明，因此本包同时附带完整许可证。Tabler CSS 已随包本地保存，运行时不访问 CDN，也不需要引入 Bootstrap JavaScript。

## GoCaptcha JavaScript 组件

- 项目：go-captcha-jslib — GoCaptcha for JavaScript（点击 / 滑动 / 拖拽 / 旋转模式）
- 版本：1.0.9
- 官方仓库：https://github.com/wenlng/go-captcha-jslib
- NPM 包：https://www.npmjs.com/package/go-captcha-jslib
- 许可：MIT License
- 版权：Copyright (c) Awen / wenlng
- 本地文件：`assets/vendor/gocaptcha/gocaptcha.global.js`、`gocaptcha.global.css`
- 完整许可原文：`assets/vendor/gocaptcha/LICENSE`
- 上游元数据：`assets/vendor/gocaptcha/package.json`

浏览器端使用官方开源组件显示滑动拼图、处理鼠标与触摸拖动，并把最终坐标提交给本地 PHP 接口。脚本和样式均已本地打包，不从 CDN 加载。

## GoCaptcha PHP 服务端库

- 项目：phgors/gocaptcha — GoCaptcha 的 PHP 服务端实现
- 版本：1.0.0
- 官方仓库：https://github.com/phgors/gocaptcha
- 包来源：https://packagist.org/packages/phgors/gocaptcha
- 固定提交：`32a4fe230857d16d7a1bfdde872a3da6eee85c23`
- 许可：Apache License 2.0
- 本地目录：`lib/gocaptcha/`（源码、背景与拼图素材、许可原文）
- 完整许可原文：`lib/gocaptcha/LICENSE`

服务端用 GD 生成主图、拼图块与随机坐标，坐标只保存在 PHP Session；项目附带轻量 PSR-4 自动加载文件，目标主机无需 Composer。未复制上游 8MB 字体目录，滑动模式仅使用随包的 PNG 背景与拼图素材。

## 本项目原创部分

后台定制布局位于 `assets/admin.css` 与 `assets/admin-theme.css`，用于保持原有 PHP 功能、离线部署和旧浏览器回退。前台 `assets/front-theme.css`、门禁布局 `assets/gate-theme.css` 为本项目独立设计，不是第三方模板。按钮的悬停、按下、键盘焦点与加载状态参考 GitHub Primer 的公开 Button 设计指南（https://primer.style/components/button），未复制其源码，也未增加新的运行时依赖。

本包已移除早期版本中自绘的 GD 拼图验证（旧 `captcha.php` 使用 320×180 自制底图），当前第三级使用上述真实 GoCaptcha 前后端组件，不再保留旧自绘素材。
