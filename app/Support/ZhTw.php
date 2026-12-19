<?php

namespace App\Support;

/**
 * 简体源文案转台湾繁体（字形 + 常用词），避免 zh_TW 直接回退简体。
 */
final class ZhTw
{
    /** @var array<string, string> */
    private const PHRASES = [
        '软件' => '軟體',
        '信息' => '資訊',
        '默认' => '預設',
        '登录' => '登入',
        '网络' => '網路',
        '视频' => '影片',
        '质量' => '品質',
        '支持' => '支援',
        '设置' => '設定',
        '数据' => '資料',
        '服务器' => '伺服器',
        '数据库' => '資料庫',
        '内存' => '記憶體',
        '程序' => '程式',
        '代码' => '程式碼',
        '短信' => '簡訊',
        '博客' => '部落格',
        '打印' => '列印',
        '屏幕' => '螢幕',
        '鼠标' => '滑鼠',
        'U盘' => '隨身碟',
        '光盘' => '光碟',
        '字节' => '位元組',
        '接口' => '介面',
        '模块' => '模組',
        '组件' => '元件',
        '缓存' => '快取',
        '进程' => '行程',
        '线程' => '執行緒',
        '操作系统' => '作業系統',
        '人工智能' => '人工智慧',
        '用户' => '使用者',
        '账号' => '帳號',
        '账户' => '帳戶',
        '邮箱' => '電子郵件',
        '通过' => '透過',
        '后台' => '後台',
        '前台' => '前台',
        '站点' => '站點',
        '内容管理' => '內容管理',
        '模板' => '範本',
        '落地页' => '到達頁',
        '友情链接' => '友情連結',
        '渠道' => '管道',
        '文档' => '文件',
        '字段' => '欄位',
        '回复' => '回覆',
        '启动' => '啟動',
        '启停' => '啟停',
        '当前' => '目前',
        '内置' => '內建',
        '粘贴' => '貼上',
        '项目' => '專案',
        '运行' => '執行',
        '质量' => '品質',
        '默认' => '預設',
        '组件库' => '元件庫',
        '组件' => '元件',
        '产品' => '產品',
        '产品分类' => '產品分類',
        '搜索' => '搜尋',
        '规格' => '規格',
        '咨询' => '諮詢',
        '分类' => '分類',
        '精选' => '精選',
    ];

    public static function convert(mixed $value): mixed
    {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $key => $item) {
                $out[$key] = self::convert($item);
            }

            return $out;
        }

        if (! is_string($value) || $value === '') {
            return $value;
        }

        $text = $value;
        foreach (self::PHRASES as $from => $to) {
            $text = str_replace($from, $to, $text);
        }

        $transliterator = \Transliterator::create('Hans-Hant');
        if ($transliterator !== null) {
            $converted = $transliterator->transliterate($text);
            if (is_string($converted) && $converted !== '') {
                $text = $converted;
            }
        }

        return $text;
    }
}
