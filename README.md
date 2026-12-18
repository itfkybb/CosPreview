# MediaWiki 扩展：CosPreview

CosPreview 是一个用于在 MediaWiki 页面中嵌入腾讯云 COS 文档预览的扩展。它借助 COS 的文档处理服务（`ci-process=doc-preview`），将存储在 COS 中的文件（Excel、Word、PDF 等）转换为 HTML 并以内嵌 iframe 显示。

## 主要功能

- 支持多种文档格式预览（取决于腾讯云 COS 文档处理能力）。
- 简单的标签语法，指定 COS 参数即可嵌入。
- 无需额外服务器，依赖腾讯云 COS 的 CDN 与转换服务。
- 对参数做白名单校验与转义，避免注入风险。

## 安装

### 前提条件

- MediaWiki 1.35+。
- 腾讯云 COS 账户，已创建存储桶（Bucket），并开启【文档处理】功能。
  - 开通对象存储：https://curl.qcloud.com/YnAsmg0H
  - 进入存储桶 → 开启【文档处理功能】

### 步骤

1. 将本扩展放到 `extensions/CosPreview/` 目录（Git clone 或直接上传）。
2. 在 `LocalSettings.php` 中启用：

   ```php
   wfLoadExtension( 'CosPreview' );
   ```

3. （可选）配置全局默认值，标签中省略 `id` / `region` 时使用：

   ```php
   $wgCosPreviewDefaultId = 'cdn-1253443493';
   $wgCosPreviewDefaultRegion = 'ap-beijing';
   ```

4. 保存并运行 MediaWiki 更新（命令行 `php maintenance/update.php` 或访问 `mw-config/`）。

## 使用

### 基本用法

在 wikitext 中使用 `<cospreview>` 标签：

```
<cospreview id="cdn-1253443493" path="picgo/202411201059195.xlsx" region="ap-beijing" />
```

配置了全局默认值后，可省略 `id` / `region`：

```
<cospreview path="documents/report.docx" />
```

### 属性

| 属性       | 必需 | 说明                                                         |
|------------|------|--------------------------------------------------------------|
| `id`       | 是*  | 存储桶 ID / CDN 标识，如 `cdn-1253443493`（*可用全局默认值） |
| `path`     | 是   | 文件在桶内的完整路径，如 `picgo/202411201059195.xlsx`        |
| `region`   | 是*  | 桶所在区域，如 `ap-beijing`（*可用全局默认值）               |
| `width`    | 否   | 预览宽度，默认 `100%`（支持 px/%/vh/vw/em/rem/auto）        |
| `height`   | 否   | 预览高度，默认 `600px`                                       |

### 更多示例

预览 Word（自定义高度）：

```
<cospreview id="my-bucket-id" path="documents/report.docx" region="ap-shanghai" height="800px" />
```

预览 PDF：

```
<cospreview id="cdn-123456789" path="files/manual.pdf" region="ap-guangzhou" />
```

## 注意事项

- 确保文件可公开访问或已配置预览权限，否则预览失败。
- 依赖腾讯云 COS 服务，请确保账户服务正常、余额充足。
- `id`、`region` 仅允许字母数字与连字符；`path` 会逐段 URL 编码，支持中文与空格文件名。
- 本扩展仅负责预览嵌入，文件上传与管理需在腾讯云 COS 侧完成。

## 安全

- 所有输出均经 `htmlspecialchars` 转义。
- `id` / `region` 通过白名单正则校验。
- iframe 使用 `sandbox` 限制权限（`allow-scripts allow-same-origin allow-popups`）。

## 许可

Apache-2.0

## 支持与贡献

遇到问题或想贡献代码，请到 GitHub 项目页提交 Issue 或 Pull Request。
