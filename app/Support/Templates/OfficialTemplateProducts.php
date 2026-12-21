<?php

namespace App\Support\Templates;

use App\Support\OfficialCatalog;
use App\Support\OfficialCatalogI18n;

/**
 * 官网模板的产品预览与写入内容。slug 与演示种子保持一致，应用时按 slug upsert。
 */
final class OfficialTemplateProducts
{
    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function attach(array $row, string $locale = 'zh_CN'): array
    {
        $slug = (string) ($row['slug'] ?? '');
        $pack = self::pack($slug, $locale);
        if ($pack === null) {
            return $row;
        }

        $preview = is_array($row['preview'] ?? null) ? $row['preview'] : [];
        $nav = is_array($preview['nav'] ?? null) ? array_values($preview['nav']) : [];
        if (! in_array($pack['nav'], $nav, true)) {
            array_splice($nav, min(1, count($nav)), 0, [$pack['nav']]);
        }
        $preview['nav'] = $nav;
        $preview['products_title'] = $pack['products_title'];
        $preview['products'] = $pack['preview'];
        $previewCategories = [];
        foreach ($pack['categories'] as $catSlug => $cat) {
            $names = [];
            foreach ($pack['products'] as $prod) {
                if (($prod['category'] ?? '') === $catSlug) {
                    $names[] = (string) ($prod['title'] ?? '');
                }
            }
            $joiner = in_array($locale, ['zh_CN', 'zh_TW', 'ja'], true) ? '、' : ', ';
            $previewCategories[] = [
                'title' => (string) ($cat['title'] ?? ''),
                'text' => implode($joiner, array_values(array_filter(array_slice($names, 0, 6)))),
            ];
        }
        if ($previewCategories !== []) {
            $preview['product_categories'] = $previewCategories;
        }
        $row['preview'] = $preview;

        $content = is_array($row['content'] ?? null) ? $row['content'] : [];
        $channels = is_array($content['channels'] ?? null) ? $content['channels'] : [];
        $channels['products'] = $pack['nav'];
        $content['channels'] = $channels;
        $content['product_categories'] = $pack['categories'];
        $content['products'] = $pack['products'];
        $row['content'] = $content;

        if (isset($row['locales']) && is_array($row['locales'])) {
            foreach ($row['locales'] as $code => $localeRow) {
                if (is_array($localeRow)) {
                    $row['locales'][$code] = self::attach($localeRow + ['slug' => $slug], (string) $code);
                    unset($row['locales'][$code]['slug']);
                }
            }
        }

        return $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function pack(string $slug, string $locale): ?array
    {
        $all = self::catalog();
        if (! isset($all[$slug])) {
            return null;
        }

        if (isset($all[$slug][$locale])) {
            return $all[$slug][$locale];
        }
        if ($locale === 'zh_TW' || $locale === 'zh_CN') {
            return $all[$slug]['zh_CN'] ?? null;
        }

        return $all[$slug]['en'] ?? $all[$slug]['zh_CN'] ?? null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function corpCatalog(): array
    {
        $out = [];
        foreach (['zh_CN', 'en', 'es', 'fr', 'de', 'ja'] as $locale) {
            $out[$locale] = self::corpPack($locale);
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private static function corpPack(string $locale): array
    {
        $nav = match ($locale) {
            'en' => 'Products',
            'es' => 'Productos',
            'fr' => 'Produits',
            'de' => 'Produkte',
            'ja' => '製品情報',
            default => '产品中心',
        };
        $productsTitle = match ($locale) {
            'en' => 'Product catalog',
            'es' => 'Catálogo de productos',
            'fr' => 'Catalogue produits',
            'de' => 'Produktkatalog',
            'ja' => '製品目録',
            default => '产品中心',
        };

        $categoryI18n = OfficialCatalogI18n::categories();
        $productI18n = OfficialCatalogI18n::products();
        $categories = [];
        foreach (OfficialCatalog::categories() as $row) {
            $translated = $locale === 'zh_CN' ? [] : ($categoryI18n[$row['slug']][$locale] ?? []);
            $categories[$row['slug']] = [
                'title' => (string) ($translated['title'] ?? $row['title']),
                'excerpt' => (string) ($translated['excerpt'] ?? $row['excerpt']),
            ];
        }

        $products = [];
        $preview = [];
        foreach (OfficialCatalog::products() as $row) {
            $translated = $locale === 'zh_CN' ? [] : ($productI18n[$row['slug']][$locale] ?? []);
            $title = (string) ($translated['title'] ?? $row['title']);
            $excerpt = (string) ($translated['excerpt'] ?? $row['excerpt']);
            $products[$row['slug']] = [
                'title' => $title,
                'excerpt' => $excerpt,
                'body' => (string) ($translated['body'] ?? $row['body']),
                'specs' => (string) ($translated['specs'] ?? $row['specs']),
                'category' => $row['category'],
                'is_featured' => (bool) ($row['is_featured'] ?? false),
            ];
            if (count($preview) < 4 && ($row['is_featured'] ?? false)) {
                $preview[] = ['title' => $title, 'text' => $excerpt];
            }
        }

        return [
            'nav' => $nav,
            'products_title' => $productsTitle,
            'preview' => $preview,
            'categories' => $categories,
            'products' => $products,
        ];
    }

    /**
     * @return array<string, array<string, array<string, mixed>>>
     */
    private static function catalog(): array
    {
        return [
            'official-corp' => self::corpCatalog(),
            'official-tech' => self::langs(
                '产品', '产品线',
                [['澄观平台', '面向制造与流通企业的业务系统，按模块签约。'], ['实施包', '调研、配置、培训与上线陪跑。'], ['支持订阅', '版本说明与值班窗口公开。'], ['接入套件', '把现有表格与接口接到同一后台。']],
                [
                    'line-main' => ['title' => '平台产品', 'excerpt' => '可签约的业务模块。'],
                    'line-support' => ['title' => '实施支持', 'excerpt' => '上线与持续支持。'],
                ],
                [
                    'atlas-unit' => ['title' => '澄观平台', 'excerpt' => '面向制造与流通企业的业务系统，按模块签约。', 'specs' => "按模块签约\n权限可拆分\n版本说明公开", 'category' => 'line-main'],
                    'field-kit' => ['title' => '接入套件', 'excerpt' => '把现有表格与接口接到同一后台。', 'specs' => "字段对照\n导入校验\n回滚说明", 'category' => 'line-main'],
                    'care-plan' => ['title' => '支持订阅', 'excerpt' => '版本说明与值班窗口公开，问题可追踪。', 'specs' => "值班窗口\n工单追踪\n版本说明", 'category' => 'line-support'],
                    'starter-pack' => ['title' => '实施包', 'excerpt' => '调研、配置、培训与上线陪跑，范围写进合同。', 'specs' => "调研纪要\n培训清单\n上线陪跑", 'category' => 'line-support'],
                ],
                [
                    'en' => ['Products', 'Product lines', [['Chengguan platform', 'Business system for makers and distributors, sold by module.'], ['Onboarding kit', 'Map sheets and APIs into one admin.'], ['Support plan', 'Release notes and duty window are public.'], ['Rollout pack', 'Discovery, setup, training and launch pairing.']], ['Platform', 'Modules you can contract.'], ['Delivery support', 'Launch and ongoing support.'], [['Chengguan platform', 'Business system sold by module.', "Sold by module\nSplit permissions\nPublic release notes", 'line-main'], ['Onboarding kit', 'Bring sheets and APIs into one admin.', "Field map\nImport checks\nRollback notes", 'line-main'], ['Support plan', 'Duty window and tracked issues.', "Duty window\nTicket trail\nRelease notes", 'line-support'], ['Rollout pack', 'Discovery to launch pairing.', "Discovery notes\nTraining list\nLaunch pairing", 'line-support']]],
                    'es' => ['Productos', 'Líneas', [['Plataforma Chengguan', 'Sistema por módulos para industria y distribución.'], ['Kit de conexión', 'Lleva hojas y APIs a un solo admin.'], ['Soporte', 'Notas de versión y ventana de guardia.'], ['Paquete de implantación', 'Diagnóstico, formación y arranque.']], ['Plataforma', 'Módulos contratables.'], ['Soporte', 'Arranque y seguimiento.'], [['Plataforma Chengguan', 'Sistema por módulos.', "Por módulos\nPermisos\nNotas públicas", 'line-main'], ['Kit de conexión', 'Hojas y APIs.', "Campos\nValidación\nReversión", 'line-main'], ['Soporte', 'Guardia y tickets.', "Ventana\nTickets\nVersiones", 'line-support'], ['Paquete de implantación', 'Hasta el arranque.', "Acta\nFormación\nAcompañamiento", 'line-support']]],
                    'fr' => ['Produits', 'Gammes', [['Plateforme Chengguan', 'Système métier par modules.'], ['Kit de raccordement', 'Feuilles et API dans un admin.'], ['Support', 'Notes de version et astreinte.'], ['Pack de déploiement', 'Cadrage, formation et mise en ligne.']], ['Plateforme', 'Modules contractualisables.'], ['Accompagnement', 'Mise en ligne et suivi.'], [['Plateforme Chengguan', 'Système par modules.', "Par modules\nDroits\nNotes publiques", 'line-main'], ['Kit de raccordement', 'Feuilles et API.', "Champs\nContrôles\nRetour arrière", 'line-main'], ['Support', 'Astreinte et tickets.', "Fenêtre\nTickets\nVersions", 'line-support'], ['Pack de déploiement', 'Jusqu’à la mise en ligne.', "Compte-rendu\nFormation\nSuivi", 'line-support']]],
                    'de' => ['Produkte', 'Linien', [['Chengguan-Plattform', 'Geschäftssystem nach Modulen.'], ['Anbindungssatz', 'Tabellen und APIs in einem Admin.'], ['Support-Abo', 'Release-Notes und Bereitschaft.'], ['Einführungspaket', 'Analyse, Schulung und Go-live.']], ['Plattform', 'Vertragliche Module.'], ['Betreuung', 'Start und laufender Support.'], [['Chengguan-Plattform', 'Nach Modulen.', "Module\nRechte\nÖffentliche Notes", 'line-main'], ['Anbindungssatz', 'Tabellen und APIs.', "Felder\nPrüfung\nRollback", 'line-main'], ['Support-Abo', 'Bereitschaft und Tickets.', "Fenster\nTickets\nVersionen", 'line-support'], ['Einführungspaket', 'Bis zum Start.', "Protokoll\nSchulung\nBegleitung", 'line-support']]],
                    'ja' => ['製品', '製品ライン', [['澄観プラットフォーム', '製造と流通向けの業務システム。'], ['接続キット', '既存表と API を一つの管理画面へ。'], ['サポート契約', '版の説明と当番窓口を公開。'], ['導入パック', '調査、設定、研修、公開伴走。']], ['基盤製品', '契約できる業務モジュール。'], ['導入支援', '公開と継続サポート。'], [['澄観プラットフォーム', 'モジュール単位で契約。', "モジュール契約\n権限分割\n版の説明を公開", 'line-main'], ['接続キット', '表と API を接続。', "項目対応\n取込確認\n戻し方", 'line-main'], ['サポート契約', '当番と追跡。', "窓口\nチケット\n版の説明", 'line-support'], ['導入パック', '調査から公開まで。', "調査メモ\n研修一覧\n公開伴走", 'line-support']]],
                ],
            ),
            'official-studio' => self::defaultPack('服务', '服务项目', '品牌识别', '空间导视', '内容策略', '项目陪跑'),
            'official-edu' => self::defaultPack('专业', '专业与课程', '本科方向', '实践课程', '继续教育', '校园开放'),
            'official-clinic' => self::defaultPack('服务', '服务项目', '全科门诊说明', '慢病随访说明', '健康宣教', '来访指引'),
            'official-law' => self::defaultPack('领域', '专业领域', '公司与合规', '争议解决', '劳动人事', '常年顾问说明'),
            'official-ngo' => self::defaultPack('项目', '公开项目', '社区阅读', '数字辅导', '教师支持', '志愿参与说明'),
            'official-brand' => self::defaultPack('产品', '产品系列', '日常织物', '季节木作', '礼盒组合', '保养说明'),
        ];
    }

    /**
     * @param  list<array{0: string, 1: string}>  $preview
     * @param  array<string, array{title: string, excerpt: string}>  $categories
     * @param  array<string, array<string, string>>  $products
     * @param  array<string, array{0: string, 1: string, 2: list<array{0: string, 1: string}>, 3: array{0: string, 1: string}, 4: array{0: string, 1: string}, 5: list<array{0: string, 1: string, 2: string, 3: string}>}>  $locales
     * @return array<string, array<string, mixed>>
     */
    private static function langs(
        string $nav,
        string $productsTitle,
        array $preview,
        array $categories,
        array $products,
        array $locales,
    ): array {
        $zhPreview = [];
        foreach ($preview as [$title, $text]) {
            $zhPreview[] = ['title' => $title, 'text' => $text];
        }
        $zhProducts = [];
        foreach ($products as $slug => $row) {
            $zhProducts[$slug] = [
                'title' => $row['title'],
                'excerpt' => $row['excerpt'],
                'body' => '<p>'.$row['excerpt'].'</p>',
                'specs' => $row['specs'],
                'category' => $row['category'],
            ];
        }

        $out = [
            'zh_CN' => [
                'nav' => $nav,
                'products_title' => $productsTitle,
                'preview' => $zhPreview,
                'categories' => $categories,
                'products' => $zhProducts,
            ],
        ];

        foreach ($locales as $code => $pack) {
            $previewRows = [];
            foreach ($pack[2] as [$title, $text]) {
                $previewRows[] = ['title' => $title, 'text' => $text];
            }
            $productRows = [];
            $slugs = ['atlas-unit', 'field-kit', 'care-plan', 'starter-pack'];
            foreach ($slugs as $i => $productSlug) {
                [$title, $excerpt, $specs, $category] = $pack[5][$i];
                $productRows[$productSlug] = [
                    'title' => $title,
                    'excerpt' => $excerpt,
                    'body' => '<p>'.$excerpt.'</p>',
                    'specs' => $specs,
                    'category' => $category,
                ];
            }
            $out[$code] = [
                'nav' => $pack[0],
                'products_title' => $pack[1],
                'preview' => $previewRows,
                'categories' => [
                    'line-main' => ['title' => $pack[3][0], 'excerpt' => $pack[3][1]],
                    'line-support' => ['title' => $pack[4][0], 'excerpt' => $pack[4][1]],
                ],
                'products' => $productRows,
            ];
        }

        return $out;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function defaultPack(
        string $nav,
        string $title,
        string $p1,
        string $p2,
        string $p3,
        string $p4,
    ): array {
        return self::langs(
            $nav,
            $title,
            [[$p1, $p1.'的公开说明，可在后台继续改稿。'], [$p2, $p2.'的范围与适合对象。'], [$p3, $p3.'如何对外介绍。'], [$p4, $p4.'与联系方式。']],
            [
                'line-main' => ['title' => '对外项目', 'excerpt' => '访客可查阅的主要条目。'],
                'line-support' => ['title' => '配套说明', 'excerpt' => '流程、须知与参与方式。'],
            ],
            [
                'atlas-unit' => ['title' => $p1, 'excerpt' => $p1.'的公开说明，可在后台继续改稿。', 'specs' => "公开范围\n适合对象\n咨询入口", 'category' => 'line-main'],
                'field-kit' => ['title' => $p2, 'excerpt' => $p2.'的范围与适合对象。', 'specs' => "服务范围\n准备材料\n预约方式", 'category' => 'line-main'],
                'care-plan' => ['title' => $p3, 'excerpt' => $p3.'如何对外介绍。', 'specs' => "介绍口径\n更新节奏\n资料位置", 'category' => 'line-support'],
                'starter-pack' => ['title' => $p4, 'excerpt' => $p4.'与联系方式。', 'specs' => "参与方式\n回复时效\n联系页", 'category' => 'line-support'],
            ],
            [
                'en' => [self::enNav($nav), 'Offerings', [[self::localeTitle($p1, 'en'), 'Public notes, still editable in the admin.'], [self::localeTitle($p2, 'en'), 'Scope and who it is for.'], [self::localeTitle($p3, 'en'), 'How it is described in public.'], [self::localeTitle($p4, 'en'), 'How to get in touch.']], ['Public offers', 'Main items visitors can read.'], ['Support notes', 'Process, notes and how to join.'], [[self::localeTitle($p1, 'en'), 'Public notes, still editable.', "Public scope\nAudience\nContact path", 'line-main'], [self::localeTitle($p2, 'en'), 'Scope and audience.', "Scope\nWhat to bring\nHow to book", 'line-main'], [self::localeTitle($p3, 'en'), 'How it is described.', "Wording\nUpdate rhythm\nWhere files live", 'line-support'], [self::localeTitle($p4, 'en'), 'How to get in touch.', "How to join\nReply time\nContact page", 'line-support']]],
                'es' => [self::esNav($nav), 'Oferta', [[self::localeTitle($p1, 'es'), 'Notas públicas, editables en el admin.'], [self::localeTitle($p2, 'es'), 'Alcance y destinatarios.'], [self::localeTitle($p3, 'es'), 'Cómo se presenta.'], [self::localeTitle($p4, 'es'), 'Cómo contactar.']], ['Oferta pública', 'Entradas principales.'], ['Notas de apoyo', 'Proceso y participación.'], [[self::localeTitle($p1, 'es'), 'Notas públicas.', "Alcance\nPúblico\nContacto", 'line-main'], [self::localeTitle($p2, 'es'), 'Alcance.', "Alcance\nMateriales\nCita", 'line-main'], [self::localeTitle($p3, 'es'), 'Presentación.', "Tono\nRitmo\nArchivos", 'line-support'], [self::localeTitle($p4, 'es'), 'Contacto.', "Participar\nPlazo\nPágina", 'line-support']]],
                'fr' => [self::frNav($nav), 'Offre', [[self::localeTitle($p1, 'fr'), 'Notes publiques, encore éditables.'], [self::localeTitle($p2, 'fr'), 'Périmètre et public.'], [self::localeTitle($p3, 'fr'), 'Présentation publique.'], [self::localeTitle($p4, 'fr'), 'Comment nous joindre.']], ['Offre publique', 'Entrées principales.'], ['Notes d’appui', 'Processus et participation.'], [[self::localeTitle($p1, 'fr'), 'Notes publiques.', "Périmètre\nPublic\nContact", 'line-main'], [self::localeTitle($p2, 'fr'), 'Périmètre.', "Périmètre\nPièces\nRendez-vous", 'line-main'], [self::localeTitle($p3, 'fr'), 'Présentation.', "Ton\nRythme\nFichiers", 'line-support'], [self::localeTitle($p4, 'fr'), 'Contact.', "Participer\nDélai\nPage", 'line-support']]],
                'de' => [self::deNav($nav), 'Angebot', [[self::localeTitle($p1, 'de'), 'Öffentliche Hinweise, im Admin pflegbar.'], [self::localeTitle($p2, 'de'), 'Umfang und Zielgruppe.'], [self::localeTitle($p3, 'de'), 'Öffentliche Darstellung.'], [self::localeTitle($p4, 'de'), 'Kontaktweg.']], ['Öffentliches Angebot', 'Haupteinträge.'], ['Hinweise', 'Ablauf und Mitwirkung.'], [[self::localeTitle($p1, 'de'), 'Öffentliche Hinweise.', "Umfang\nZielgruppe\nKontakt", 'line-main'], [self::localeTitle($p2, 'de'), 'Umfang.', "Umfang\nUnterlagen\nTermin", 'line-main'], [self::localeTitle($p3, 'de'), 'Darstellung.', "Ton\nRhythmus\nAblage", 'line-support'], [self::localeTitle($p4, 'de'), 'Kontakt.', "Mitwirken\nAntwortzeit\nSeite", 'line-support']]],
                'ja' => [self::jaNav($nav), '提供内容', [[self::localeTitle($p1, 'ja'), '公開用の説明。管理画面で更新できます。'], [self::localeTitle($p2, 'ja'), '範囲と対象。'], [self::localeTitle($p3, 'ja'), '対外的な紹介の仕方。'], [self::localeTitle($p4, 'ja'), '連絡方法。']], ['公開項目', '訪問者が読める主な項目。'], ['補足説明', '手順と参加方法。'], [[self::localeTitle($p1, 'ja'), '公開用の説明。', "公開範囲\n対象\n問い合わせ", 'line-main'], [self::localeTitle($p2, 'ja'), '範囲と対象。', "範囲\n持ち物\n予約", 'line-main'], [self::localeTitle($p3, 'ja'), '紹介の仕方。', "口径\n更新\n資料", 'line-support'], [self::localeTitle($p4, 'ja'), '連絡方法。', "参加方法\n返信\n連絡ページ", 'line-support']]],
            ],
        );
    }

    private static function enNav(string $nav): string
    {
        return match ($nav) {
            '服务' => 'Services',
            '专业' => 'Programs',
            '领域' => 'Practices',
            '项目' => 'Projects',
            default => 'Products',
        };
    }

    private static function esNav(string $nav): string
    {
        return match ($nav) {
            '服务' => 'Servicios',
            '专业' => 'Programas',
            '领域' => 'Áreas',
            '项目' => 'Proyectos',
            default => 'Productos',
        };
    }

    private static function frNav(string $nav): string
    {
        return match ($nav) {
            '服务' => 'Services',
            '专业' => 'Filières',
            '领域' => 'Domaines',
            '项目' => 'Projets',
            default => 'Produits',
        };
    }

    private static function deNav(string $nav): string
    {
        return match ($nav) {
            '服务' => 'Leistungen',
            '专业' => 'Programme',
            '领域' => 'Bereiche',
            '项目' => 'Projekte',
            default => 'Produkte',
        };
    }

    private static function jaNav(string $nav): string
    {
        return match ($nav) {
            '服务' => 'サービス',
            '专业' => '専攻',
            '领域' => '分野',
            '项目' => 'プロジェクト',
            default => '製品',
        };
    }

    private static function localeTitle(string $title, string $locale): string
    {
        $map = [
            '日常织物' => ['en' => 'Everyday textiles', 'es' => 'Textiles cotidianos', 'fr' => 'Textiles du quotidien', 'de' => 'Alltagsstoffe', 'ja' => '日常の布'],
            '季节木作' => ['en' => 'Seasonal woodwork', 'es' => 'Madera de temporada', 'fr' => 'Bois de saison', 'de' => 'Saisonholz', 'ja' => '季節の木工'],
            '礼盒组合' => ['en' => 'Gift sets', 'es' => 'Estuches', 'fr' => 'Coffrets', 'de' => 'Geschenksets', 'ja' => 'ギフトセット'],
            '保养说明' => ['en' => 'Care notes', 'es' => 'Notas de cuidado', 'fr' => 'Notes d’entretien', 'de' => 'Pflegehinweise', 'ja' => 'お手入れ説明'],
            '品牌识别' => ['en' => 'Brand identity', 'es' => 'Identidad de marca', 'fr' => 'Identité de marque', 'de' => 'Markenidentität', 'ja' => 'ブランド識別'],
            '空间导视' => ['en' => 'Wayfinding', 'es' => 'Señalética', 'fr' => 'Signalétique', 'de' => 'Leitsystem', 'ja' => '空間サイン'],
            '内容策略' => ['en' => 'Content strategy', 'es' => 'Estrategia de contenido', 'fr' => 'Stratégie de contenu', 'de' => 'Content-Strategie', 'ja' => 'コンテンツ方針'],
            '项目陪跑' => ['en' => 'Project pairing', 'es' => 'Acompañamiento', 'fr' => 'Accompagnement', 'de' => 'Projektbegleitung', 'ja' => 'プロジェクト伴走'],
            '本科方向' => ['en' => 'Undergraduate tracks', 'es' => 'Grados', 'fr' => 'Licences', 'de' => 'Bachelor-Wege', 'ja' => '学部の方向'],
            '实践课程' => ['en' => 'Practice courses', 'es' => 'Cursos prácticos', 'fr' => 'Cours pratiques', 'de' => 'Praxiskurse', 'ja' => '実践科目'],
            '继续教育' => ['en' => 'Continuing education', 'es' => 'Formación continua', 'fr' => 'Formation continue', 'de' => 'Weiterbildung', 'ja' => '継続教育'],
            '校园开放' => ['en' => 'Campus open day', 'es' => 'Jornada de campus', 'fr' => 'Journée campus', 'de' => 'Campus-Tag', 'ja' => 'キャンパス公開'],
            '全科门诊说明' => ['en' => 'General clinic notes', 'es' => 'Consulta general', 'fr' => 'Consultation générale', 'de' => 'Allgemeinsprechstunde', 'ja' => '一般外来の案内'],
            '慢病随访说明' => ['en' => 'Chronic follow-up', 'es' => 'Seguimiento crónico', 'fr' => 'Suivi chronique', 'de' => 'Chronische Nachsorge', 'ja' => '慢性疾患フォロー'],
            '健康宣教' => ['en' => 'Health notes', 'es' => 'Educación sanitaria', 'fr' => 'Éducation santé', 'de' => 'Gesundheitsinfo', 'ja' => '健康啓発'],
            '来访指引' => ['en' => 'Visit guide', 'es' => 'Guía de visita', 'fr' => 'Guide de visite', 'de' => 'Besuchsleitfaden', 'ja' => '来院案内'],
            '公司与合规' => ['en' => 'Corporate and compliance', 'es' => 'Sociedades y cumplimiento', 'fr' => 'Sociétés et conformité', 'de' => 'Gesellschaft und Compliance', 'ja' => '会社とコンプライアンス'],
            '争议解决' => ['en' => 'Dispute resolution', 'es' => 'Resolución de disputas', 'fr' => 'Règlement des litiges', 'de' => 'Streitbeilegung', 'ja' => '紛争解決'],
            '劳动人事' => ['en' => 'Employment', 'es' => 'Laboral', 'fr' => 'Droit du travail', 'de' => 'Arbeitsrecht', 'ja' => '労働人事'],
            '常年顾问说明' => ['en' => 'Retainer notes', 'es' => 'Asesoría permanente', 'fr' => 'Conseil permanent', 'de' => 'Dauermandat', 'ja' => '顧問契約の案内'],
            '社区阅读' => ['en' => 'Community reading', 'es' => 'Lectura comunitaria', 'fr' => 'Lecture communautaire', 'de' => 'Gemeinschaftslesen', 'ja' => 'コミュニティ読書'],
            '数字辅导' => ['en' => 'Digital tutoring', 'es' => 'Tutoría digital', 'fr' => 'Tutorat numérique', 'de' => 'Digitale Hilfe', 'ja' => 'デジタル支援'],
            '教师支持' => ['en' => 'Teacher support', 'es' => 'Apoyo docente', 'fr' => 'Soutien enseignants', 'de' => 'Lehrerhilfe', 'ja' => '教員支援'],
            '志愿参与说明' => ['en' => 'Volunteer notes', 'es' => 'Voluntariado', 'fr' => 'Bénévolat', 'de' => 'Ehrenamt', 'ja' => 'ボランティア参加案内'],
        ];

        return $map[$title][$locale] ?? $map[$title]['en'] ?? $title;
    }
}
