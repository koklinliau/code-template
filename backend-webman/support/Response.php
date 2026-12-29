<?php
/**
 * This file is part of webman.
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the MIT-LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @author    walkor<walkor@workerman.net>
 * @copyright walkor<walkor@workerman.net>
 * @link      http://www.workerman.net/
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace support;

/**
 * Class Response
 * @package support
 */
class Response extends \Webman\Http\Response
{
    /**
     * 兼容访问器：部分 webman 版本/测试按 getBody() 读取响应体，
     * Workerman v5 的 Response 提供的是 rawBody()。
     */
    public function getBody(): string
    {
        return $this->rawBody();
    }
}