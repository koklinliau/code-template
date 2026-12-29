<?php

namespace app\notice\business;

use app\common\business\BaseBusiness;
use app\common\lib\Page;
use app\model\mysql\Notice\Notice;

class NoticeService extends BaseBusiness
{
    private int $shopId;

    /**
     * 操作人 id：公告模块暂无落库字段，保留构造参数与属性以对齐模块统一签名。
     */
    private int $operatorId;

    public function __construct(int $shopId, int $operatorId = 0)
    {
        $this->shopId = $shopId;
        $this->operatorId = $operatorId;
    }

    /**
     * 列表：按 shop_id 隔离、排除已软删，支持 status 与标题关键词筛选。
     */
    public function list(array $data): array
    {
        $page = isset($data['page']) && $data['page'] !== '' ? (int)$data['page'] : 1;
        $defaultPageSize = (int)config('notice.manipulate.list.page_size', 20);
        $pageSize = isset($data['page_size']) && $data['page_size'] !== '' ? (int)$data['page_size'] : $defaultPageSize;
        $pageData = Page::pageData($page, $pageSize);

        $query = (new Notice())
            ->where('shop_id', $this->shopId)
            ->whereNull('remove_time');

        if (isset($data['status']) && $data['status'] !== '' && $data['status'] !== null) {
            $query->where('status', (int)$data['status']);
        }

        $keyword = is_string($data['keyword'] ?? null) ? trim($data['keyword']) : '';
        if ($keyword !== '') {
            $query->whereLike('title', '%' . $keyword . '%');
        }

        $total = (int)(clone $query)->count();

        $rows = $query
            ->order('sort', 'desc')
            ->order('id', 'desc')
            ->limit($pageData['offset'], $pageData['page_size'])
            ->select();

        $list = [];
        foreach ($rows as $row) {
            $list[] = $this->formatRow($row);
        }

        return ['list' => $list, 'total' => $total];
    }

    /**
     * 详情：查不到抛「公告不存在」。
     */
    public function detail(int $id): array
    {
        return $this->formatRow($this->findOne($id));
    }

    /**
     * 新增：忽略多余字段（含传入的 status/id/remove_time），状态固定默认上架、cover 默认 []。
     */
    public function create(array $data): int
    {
        $now = date('Y-m-d H:i:s');

        $payload = [
            'shop_id'     => $this->shopId,
            'title'       => (string)($data['title'] ?? ''),
            'content'     => (string)($data['content'] ?? ''),
            'status'      => 1,
            'sort'        => (int)($data['sort'] ?? 0),
            'cover'       => '[]',
            'create_time' => $now,
            'update_time' => $now,
            'remove_time' => null,
        ];

        $model = new Notice();
        $model->save($payload);

        return (int)$model->getData('id');
    }

    /**
     * 编辑：只更新传入的 title/content/status/sort，先确认公告存在。
     */
    public function update(int $id, array $data): void
    {
        $row = $this->findOne($id);

        $payload = [];
        foreach (['title', 'content', 'status', 'sort'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null && $data[$field] !== '') {
                $payload[$field] = $data[$field];
            }
        }

        if (empty($payload)) {
            return;
        }

        $payload['update_time'] = date('Y-m-d H:i:s');
        $row->save($payload);
    }

    /**
     * 软删：写 remove_time 与 update_time。
     */
    public function delete(int $id): void
    {
        $row = $this->findOne($id);
        $now = date('Y-m-d H:i:s');
        $row->save(['remove_time' => $now, 'update_time' => $now]);
    }

    /**
     * 上传封面图：按 config('notice.manipulate.cover.*') 校验大小/扩展名/数量，
     * 移动文件到 public/uploads/notice/ 并把文件名追加到 cover。
     */
    public function uploadCover(array $file): array
    {
        $id = (int)($file['id'] ?? 0);
        $row = $this->findOne($id);

        $maxSize = (int)config('notice.manipulate.cover.max_size');
        $maxCount = (int)config('notice.manipulate.cover.max_count');
        $allowExt = (array)config('notice.manipulate.cover.allow_ext', []);

        $size = (int)($file['size'] ?? 0);
        if ($size > $maxSize) {
            throwExceptionMsg('封面图大小不能超过 ' . $maxSize . ' 字节', config('status.error'));
        }

        $name = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($ext === '' || !in_array($ext, $allowExt, true)) {
            throwExceptionMsg('封面图格式不支持', config('status.error'));
        }

        $covers = $row->cover;
        if (count($covers) >= $maxCount) {
            throwExceptionMsg('封面图最多 ' . $maxCount . ' 张', config('status.error'));
        }

        $filename = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $tmpName = (string)($file['tmp_name'] ?? '');

        if ($tmpName !== '' && is_file($tmpName)) {
            $dir = public_path('uploads/notice');
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
            $dest = $dir . DIRECTORY_SEPARATOR . $filename;
            $moved = is_uploaded_file($tmpName) && move_uploaded_file($tmpName, $dest);
            if (!$moved && !@rename($tmpName, $dest) && !@copy($tmpName, $dest)) {
                throwExceptionMsg('封面图上传失败', config('status.error'));
            }
        }

        $covers[] = $filename;
        $row->save(['cover' => $covers, 'update_time' => date('Y-m-d H:i:s')]);

        return ['cover' => $covers];
    }

    /**
     * 按 id + shop_id 查未删除公告，不存在直接抛错。
     */
    private function findOne(int $id): Notice
    {
        $row = (new Notice())
            ->where('id', $id)
            ->where('shop_id', $this->shopId)
            ->whereNull('remove_time')
            ->find();

        if (!$row) {
            throwExceptionMsg('公告不存在', config('status.error'));
        }

        return $row;
    }

    /**
     * 统一输出形状：status 可读词、cover 数组。
     */
    private function formatRow(Notice $row): array
    {
        $item = $row->toArray();
        $item['status'] = $row->status;
        $item['cover'] = $row->cover;

        return $item;
    }
}
