# that-sky-outfit-code-parser

《光·遇》**造型码解析器**：读取造型二维码，还原角色外观（服饰名）与身高，并维护身高排行榜。

纯本地运行，图片不经过服务器。

## 功能

- **二维码本地解码**：jsQR + zxing 双引擎在浏览器内解码，截图不出网；仅把解析出的链接文本 POST 后端
- **服饰名还原**：物品 ID = FNV-1a32(资源名)，映射表由国服 APK 资源预计算，含精确值与已知变换
- **身高计算**：`当前身高 = 7.6 − 8.3 × scale − 3 × height_raw`
- **身高排行榜**：SQLite 存储，scale 为唯一键防刷去重，身高值升序（值越小越高）

## 快速开始

```bat
start.bat
```

浏览器打开 http://127.0.0.1:8080 （需 PHP 8.2+）

或手动：

```bash
cd web
php -S 127.0.0.1:8080 -t .
```

## 目录结构

```
web/                    网站
  index.php             页面（jsQR/zxing 客户端解码）
  api.php               解析 API（造型码解析 + 身高 + 排行榜）
  js/jsQR.js            客户端解码库
  js/zxing.js           备用解码库
  data/outfit_names_cn.json   服饰 ID → 名称映射（7048 条）
  data/leaderboard.db   排行榜数据库（运行时生成）
build_names_cn.py      重建服饰映射表
start.bat               启动脚本
test/                   浏览器端到端测试（真实浏览器）
```

## 造型码格式（逆向结论）

链接形如 `https://sky.thatg.co/o=<base64>`：

- `o=` 是 URL-safe Base64（`-`/`_` 替换 `+`/`/`），解码后是「JSON 文本 + 二进制 varint」混合流
- 序列化器（`libBootloader.so` `sub_25D8A28`）输出完整 JSON，槽位键被压缩为
  `b`(body) `w`(wing) `h`(hair) `ms`(mask) `n`(neck) `f`(feet)
  `hn`(horn) `fc`(face) `p`(prop) `ht`(hat)，数值字段
  `s`(scale) `h`(height) `v`(voice) `a`(attitude) `e`(seed) `r`(refreshversion)
- 解码后锚点定位 `ImJvZHki`（`{"body`）提取各槽位服饰 ID 与 height/scale/seed

### ID 变换

物品 ID 为资源名的 FNV-1a32。二维码中的 ID 与资源表 FNV 存在**已知变换**——
去掉十进制的首位或末位（变换发生在资源加载层；序列化器本身原样搬运）。

映射表 `outfit_names_cn.json` 同时收录三种形式（键前缀隔离避免覆盖）：
- 精确值：直接命中
- `t10:`：FNV // 10（去末位），如 `CharSkyKid_Prop_AP11Star_01`
- `d1:` / `d2:`：FNV 去首位/前两位，如 `CharSkyKid_Horn_None` / `CharSkyKid_Neck_AP12Scales_01`

### 身高公式（社区验证）

```
当前身高 = 7.6 − 8.3 × scale − 3 × height_raw
同体型范围 = 7.6 − 8.3 × scale − 3 × (−2.0 ~ +2.0)
```

scale / height 可为负数（正常）。

## 更新服饰表

```bash
# 从国服 APK 解包 OutfitDefs.json / OutfitDefs_Netease.json 到 apk_extract/
python build_names_cn.py   # 生成 web/data/outfit_names_cn.json
```

## 测试

```bash
cd test
npm install
node e2e.js     # 端到端（需 Edge/Chrome）
node qrcode.js  # 二维码解码（小码/偏移码/无效码）
node style.js   # 样式合规
```

## 已知限制

- 少数槽位 ID（去前三位等更深变换）当前无法还原，显示「未知」
- 身高为游戏内单位（社区换算），非现实厘米