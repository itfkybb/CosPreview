<?php
/**
 * CosPreview - MediaWiki 扩展：嵌入腾讯云 COS 文档预览
 *
 * @file
 * @ingroup Extensions
 * @license Apache-2.0
 */

namespace MediaWiki\Extension\CosPreview;

use MediaWiki\Hook\ParserFirstCallInitHook;
use Parser;
use PPFrame;

class CosPreview implements ParserFirstCallInitHook {

	/**
	 * 标签处理器注册
	 */
	public function onParserFirstCallInit( $parser ) {
		$parser->setHook( 'cospreview', [ $this, 'render' ] );
		return true;
	}

	/**
	 * 渲染 <cospreview> 标签
	 *
	 * @param string|null $input
	 * @param array $args
	 * @param Parser $parser
	 * @param PPFrame $frame
	 * @return string HTML 片段
	 */
	public function render( $input, array $args, Parser $parser, PPFrame $frame ) {
		$id = trim( $args['id'] ?? '' );
		$path = trim( $args['path'] ?? '' );
		$region = trim( $args['region'] ?? '' );
		$width = $this->sanitizeSize( $args['width'] ?? '100%' );
		$height = $this->sanitizeSize( $args['height'] ?? '600px' );

		// 支持 LocalSettings.php 中的全局默认值
		$id = $id !== '' ? $id : ( $GLOBALS['wgCosPreviewDefaultId'] ?? '' );
		$region = $region !== '' ? $region : ( $GLOBALS['wgCosPreviewDefaultRegion'] ?? '' );

		if ( $id === '' || $path === '' || $region === '' ) {
			return $this->error( 'cospreview-missing-params' );
		}

		// 白名单校验 id / region，防止 URL / 属性注入
		if ( !preg_match( '/^[A-Za-z0-9-]+$/', $id ) ||
			!preg_match( '/^[a-z0-9-]+$/', $region ) ) {
			return $this->error( 'cospreview-invalid-params' );
		}

		// 路径逐段编码，保留目录分隔符 '/'
		$segments = array_map( 'rawurlencode', explode( '/', $path ) );
		$encodedPath = implode( '/', $segments );

		$url = sprintf(
			'https://%s.cos.%s.myqcloud.com/%s?ci-process=doc-preview&dstType=html',
			$id, $region, $encodedPath
		);
		$safeUrl = htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' );

		// 加入追踪分类，便于 wiki 维护
		$parser->addTrackingCategory( 'cospreview-tracking-category' );

		// 只返回片段，不输出 <html>/<body>
		return sprintf(
			'<iframe src="%s" width="%s" height="%s" frameborder="0" loading="lazy" '
			. 'allowfullscreen sandbox="allow-scripts allow-same-origin allow-popups" '
			. 'style="width:%s;height:%s;border:none;max-width:100%%;"></iframe>',
			$safeUrl,
			htmlspecialchars( $width, ENT_QUOTES ),
			htmlspecialchars( $height, ENT_QUOTES ),
			htmlspecialchars( $width, ENT_QUOTES ),
			htmlspecialchars( $height, ENT_QUOTES )
		);
	}

	/**
	 * 校验宽高值，仅允许安全的 CSS 尺寸
	 */
	private function sanitizeSize( $value ) {
		$value = trim( (string)$value );
		if ( preg_match( '/^(\d+(px|%|vh|vw|em|rem)|auto)$/i', $value ) ) {
			return $value;
		}
		return '100%';
	}

	/**
	 * 输出本地化错误信息
	 */
	private function error( $msgKey ) {
		return '<p class="error">' . htmlspecialchars( $msgKey, ENT_QUOTES ) . '</p>';
	}
}
