<?php

namespace app\common\lib;

class Page
{
    /**
     * 归一化分页参数：页码最小 1，每页条数限制在 1~100，返回 limit 偏移量。
     */
    public static function pageData(int $page, int $pageSize): array
    {
        $page = max(1, $page);
        $pageSize = min(max(1, $pageSize), 100);

        return [
            'page' => $page,
            'page_size' => $pageSize,
            'offset' => ($page - 1) * $pageSize,
        ];
    }
}
