<?php

namespace App\Support\Templates;

use App\Support\OfficialCatalog;

/**
 * 官网形态模板：企业介绍、栏目、新闻、案例、联系。
 */
final class OfficialTemplates
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function definitions(): array
    {
        return array_map(
            static fn (array $row): array => OfficialTemplateProducts::attach($row),
            [
                self::corp(),
                self::tech(),
                self::studio(),
                self::edu(),
                self::clinic(),
                self::law(),
                self::ngo(),
                self::brand(),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function corp(): array
    {
        return [
            'slug' => 'official-corp',
            'kinds' => ['official'],
            'industry' => '企业官网',
            'style' => '化工制造',
            'title' => '制造企业官网',
            'summary' => '白顶栏居中标志、圆角主视觉、金色数据条与分类产品卡，适合氨基酸与精细化工企业官网。',
            'tags' => ['官网', '制造', '化工'],
            'layout' => 'official',
            'tone' => 'corp',
            'preview_view' => 'front.templates.previews.official-corp',
            'preview' => [
                'brand' => '东华金龙',
                'visual' => 'corp',
                'nav' => ['首页', '关于我们', '产品中心', '可持续发展', '新闻中心', '联系我们'],
                'kicker' => '始于 1979 · 甘氨酸研发生产',
                'headline' => '根植于技术创新',
                'lead' => '致力于环境保护',
                'section_title' => '产品中心',
                'section_lead' => '甘氨酸、医药中间体、微量元素螯合物、衍生物与配套产品分开列出。',
                'product_categories' => [
                    ['title' => '甘氨酸', 'text' => '工业用氨基乙酸、食品添加剂、医药领域、饲料添加剂'],
                    ['title' => '医药中间体', 'text' => '海因、甘氨酸钠碳酸盐、5-亚苄基海因'],
                    ['title' => '甘氨酸微量元素螯合物', 'text' => '甘氨酸镁、锌、亚铁、钙、铜、锰'],
                    ['title' => '甘氨酸衍生物', 'text' => '甘氨酸钠、甘氨酸硼'],
                    ['title' => '其他产品', 'text' => '氯化铵、盐酸甜菜碱'],
                ],
                'blocks' => [
                    ['title' => '食品添加剂', 'text' => '食品级甘氨酸面向加工客户，规格与资料可按用途沟通。'],
                    ['title' => '精细化工', 'text' => '中间体与衍生物按目录维护，详情页可查看应用说明。'],
                    ['title' => '质量与标准', 'text' => '公开标准、认证与批次追溯口径，证书以当期文本为准。'],
                ],
                'about_title' => '关于东华金龙',
                'about_kicker' => '—— 始于1979年',
                'about_claim' => '专业的甘氨酸研发生产地',
                'about_text' => '食品添加剂与精细化工生产企业，产品覆盖甘氨酸、微量元素螯合物、医药中间体、化妆品原料和饲料添加剂。',
                'explore' => '探索更多',
                'sustain_slogan' => '为人类更健康 为生活更美好而不懈努力',
                'news_title' => '新闻中心',
                'news' => [
                    ['title' => '建设项目环境影响评价公示', 'text' => '公示期与查阅方式见新闻正文。', 'date' => '2026 / 10 / 26'],
                    ['title' => '安全生产月活动安排', 'text' => '隐患排查、应急演练与岗位培训。', 'date' => '2026 / 06 / 03'],
                    ['title' => '接待客户参观与技术交流', 'text' => '来访团队参观公开区域并交换意见。', 'date' => '2026 / 05 / 12'],
                ],
                'cases_title' => '可持续发展',
                'cases' => [
                    ['title' => '环保升级', 'text' => '改造排放环节，公开进展并接受问询。'],
                    ['title' => '智能制造', 'text' => '关键工序接入采集与批次追溯。'],
                    ['title' => '清洁能源', 'text' => '评估并推进清洁能源使用。'],
                ],
                'contact_title' => '联系我们',
                'contact_claim' => '专业的甘氨酸研发生产地',
                'contact_text' => '演示园区科创路18号。电话 400-000-1979，邮箱 donghua@example.com。',
                'stats' => [
                    ['value' => '1979', 'label' => '年创立'],
                    ['value' => '38', 'label' => '项专利'],
                    ['value' => '700+', 'label' => '人'],
                    ['value' => '11 万吨', 'label' => '年产量'],
                    ['value' => '2 万吨', 'label' => '精制品'],
                ],
                'cta_band' => '需要规格、索样或来访安排，请通过联系页留言',
                'cta_primary' => '联系我们',
                'cta_secondary' => '关于我们',
            ],
            'content' => self::corpContentZh(),
            'locales' => self::corpLocales(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function tech(): array
    {
        return [
            'slug' => 'official-tech',
            'kinds' => ['official'],
            'industry' => '科技公司',
            'style' => '产品官网',
            'title' => '科技公司官网',
            'summary' => '公司介绍、产品栏目、新闻与客户案例，不是试用投放页。',
            'tags' => ['官网', '科技', '案例'],
            'layout' => 'official',
            'tone' => 'dark',
            'preview' => [
                'brand' => '澄观科技',
                'visual' => 'aurora',
                'nav' => ['公司', '新闻', '案例', '联系'],
                'kicker' => '科技公司 · 官方网站',
                'headline' => '用官网说明我们做什么、服务谁',
                'lead' => '介绍产品线、公开技术动态，并用案例说明交付结果。商务沟通走联系栏目，而不是试用表单。',
                'section_title' => '业务板块',
                'section_lead' => '平台、实施与支持分开讲，避免把官网写成功能清单。',
                'blocks' => [
                    ['title' => '行业平台', 'text' => '面向制造与流通企业的业务系统，按模块签约。'],
                    ['title' => '实施服务', 'text' => '调研、配置、培训与上线陪跑，范围写进合同。'],
                    ['title' => '持续支持', 'text' => '版本说明与值班窗口公开，问题可追踪。'],
                ],
                'about_title' => '关于澄观',
                'about_text' => '我们为实体企业提供可运营的业务系统。官网负责讲清公司、进展与合作方式。',
                'news_title' => '公司新闻',
                'news' => [
                    ['title' => '发布年度产品路线', 'text' => '公开下一年将交付的模块与兼容说明。'],
                    ['title' => '设立华东实施中心', 'text' => '本地团队负责调研与上线支持。'],
                    ['title' => '安全白皮书更新', 'text' => '补充权限、审计与备份实践。'],
                ],
                'cases_title' => '客户案例',
                'cases' => [
                    ['title' => '区域流通企业上线', 'text' => '订单、库存与对账收到同一套后台。'],
                    ['title' => '工厂质检流程数字化', 'text' => '检验记录可检索，异常单可追踪。'],
                    ['title' => '集团多组织权限梳理', 'text' => '按公司与角色拆分可见范围。'],
                ],
                'contact_title' => '商务联系',
                'contact_text' => '合作、媒体与招聘请走联系页。我们会在工作日回复。',
                'stats' => [
                    ['value' => '120+', 'label' => '在服客户'],
                    ['value' => 'SLA', 'label' => '支持约定'],
                    ['value' => '公开路线', 'label' => '产品节奏'],
                ],
                'cta_band' => '想了解合作方式，请通过官网联系页沟通',
                'cta_primary' => '联系商务',
                'cta_secondary' => '公司介绍',
            ],
            'content' => self::techContentZh(),
            'locales' => self::techLocales(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function studio(): array
    {
        return [
            'slug' => 'official-studio',
            'kinds' => ['official'],
            'industry' => '设计咨询',
            'style' => '工作室',
            'title' => '设计咨询官网',
            'summary' => '工作室介绍、观点文章、项目案例与约谈入口。',
            'tags' => ['官网', '工作室', '案例'],
            'layout' => 'official',
            'tone' => 'warm',
            'preview' => [
                'brand' => '南枝工作室',
                'visual' => 'studio',
                'nav' => ['关于', '文章', '案例', '联系'],
                'kicker' => '设计 / 咨询工作室',
                'headline' => '用作品和文章说明我们如何工作',
                'lead' => '关于页讲团队与方法，文章栏分享判断，案例页展示过程与结果。合作从联系页开始。',
                'section_title' => '服务范围',
                'blocks' => [
                    ['title' => '品牌与识别', 'text' => '命名、视觉与基本应用规范，交付可执行文件。'],
                    ['title' => '空间与展览', 'text' => '从概念到落地清单，配合施工与现场校对。'],
                    ['title' => '内容策略', 'text' => '把业务讲成访客能读懂的栏目结构。'],
                ],
                'about_title' => '关于南枝',
                'about_text' => '小型工作室，项目制合作。官网用来展示方法、近况与已完成项目。',
                'news_title' => '观点与动态',
                'news' => [
                    ['title' => '年度项目手记出版', 'text' => '整理六个项目的取舍与复盘。'],
                    ['title' => '开放工作室日', 'text' => '接待预约来访，介绍工作方法。'],
                    ['title' => '新同事加入内容组', 'text' => '加强访谈与案例写作。'],
                ],
                'cases_title' => '精选项目',
                'cases' => [
                    ['title' => '社区书店识别系统', 'text' => '从招牌到购物袋的完整应用。'],
                    ['title' => '城市展览主视觉', 'text' => '统一导视、画册与现场物料。'],
                    ['title' => '制造企业官网改版', 'text' => '重排栏目，让采购能找到能力说明。'],
                ],
                'contact_title' => '约谈合作',
                'contact_text' => '请简述项目类型、时间与预算区间，我们会回复是否合适。',
                'stats' => [
                    ['value' => '项目制', 'label' => '合作方式'],
                    ['value' => '书面范围', 'label' => '启动前'],
                    ['value' => '案例可访', 'label' => '作品说明'],
                ],
                'cta_band' => '有合适的项目，请通过联系页约一次沟通',
                'cta_primary' => '联系工作室',
                'cta_secondary' => '看案例',
            ],
            'content' => self::studioContentZh(),
            'locales' => self::studioLocales(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function edu(): array
    {
        return [
            'slug' => 'official-edu',
            'kinds' => ['official'],
            'industry' => '教育机构',
            'style' => '院校官网',
            'title' => '教育机构官网',
            'summary' => '机构介绍、通知公告、教学案例与来访联系，不是课程投放报名页。',
            'tags' => ['官网', '教育', '公告'],
            'layout' => 'official',
            'tone' => 'light',
            'preview' => [
                'brand' => '明川学院',
                'visual' => 'cards',
                'nav' => ['学院', '公告', '成果', '联系'],
                'kicker' => '教育机构 · 官方网站',
                'headline' => '公开办学信息，方便学生与家长查阅',
                'lead' => '介绍院系与师资，公告栏发布开学与活动通知，成果页展示教学项目。咨询走联系栏目。',
                'section_title' => '办学栏目',
                'blocks' => [
                    ['title' => '院系介绍', 'text' => '专业方向、培养目标与学习年限写清楚。'],
                    ['title' => '通知公告', 'text' => '开学、考试与活动安排按时间发布。'],
                    ['title' => '教学成果', 'text' => '课程项目与社会合作案例可公开查阅。'],
                ],
                'about_title' => '学院概况',
                'about_text' => '我们提供可公开核验的办学信息。官网服务在读学生、家长与合作单位。',
                'news_title' => '通知公告',
                'news' => [
                    ['title' => '春季学期注册安排', 'text' => '请按院系通知完成注册与选课。'],
                    ['title' => '图书馆开放时间调整', 'text' => '考试周延长晚间开放。'],
                    ['title' => '校企合作说明会', 'text' => '面向合作单位介绍实习安排。'],
                ],
                'cases_title' => '教学成果',
                'cases' => [
                    ['title' => '社区调研课程', 'text' => '学生完成访谈并提交公开摘要。'],
                    ['title' => '实验室开放项目', 'text' => '面向中学师生的科学体验日。'],
                    ['title' => '毕业设计展', 'text' => '展出作品与指导教师评语。'],
                ],
                'contact_title' => '来访与咨询',
                'contact_text' => '招生咨询、合作来访请通过联系页留言，工作日回复。',
                'stats' => [
                    ['value' => '公开章程', 'label' => '办学信息'],
                    ['value' => '工作日', 'label' => '咨询回复'],
                    ['value' => '预约来访', 'label' => '校园参观'],
                ],
                'cta_band' => '查阅公告或预约来访，请从联系页开始',
                'cta_primary' => '联系学院',
                'cta_secondary' => '学院概况',
            ],
            'content' => self::eduContentZh(),
            'locales' => self::eduLocales(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function clinic(): array
    {
        return [
            'slug' => 'official-clinic',
            'kinds' => ['official'],
            'industry' => '医疗机构',
            'style' => '机构官网',
            'title' => '医疗机构官网',
            'summary' => '机构介绍、健康资讯、服务项目与就诊联系，避免投放式预约页。',
            'tags' => ['官网', '医疗', '资讯'],
            'layout' => 'official',
            'tone' => 'calm',
            'preview' => [
                'brand' => '安和门诊部',
                'visual' => 'calm',
                'nav' => ['机构', '资讯', '服务', '联系'],
                'kicker' => '医疗机构 · 信息官网',
                'headline' => '公开机构信息，方便就诊前了解',
                'lead' => '介绍科室与出诊安排，资讯栏发布须知，服务页说明范围。预约与咨询走联系页，不做疗效承诺。',
                'section_title' => '机构栏目',
                'blocks' => [
                    ['title' => '科室介绍', 'text' => '服务范围与出诊信息保持更新。'],
                    ['title' => '就诊须知', 'text' => '携带材料、时段建议与注意事项。'],
                    ['title' => '交通指引', 'text' => '公交、地铁与无障碍入口说明。'],
                ],
                'about_title' => '机构简介',
                'about_text' => '我们提供公开、克制的机构信息。官网不替代诊疗，也不做夸大宣传。',
                'news_title' => '健康资讯',
                'news' => [
                    ['title' => '季节门诊安排', 'text' => '高峰时段建议提前了解出诊表。'],
                    ['title' => '检验报告领取说明', 'text' => '工作日窗口与线上查询方式。'],
                    ['title' => '无障碍通道维护完成', 'text' => '东门坡道已恢复使用。'],
                ],
                'cases_title' => '服务项目',
                'cases' => [
                    ['title' => '全科门诊', 'text' => '常见病咨询与转诊建议。'],
                    ['title' => '慢病随访', 'text' => '按医嘱安排复诊提醒。'],
                    ['title' => '健康宣教', 'text' => '公开讲座与资料下载说明。'],
                ],
                'contact_title' => '联系门诊',
                'contact_text' => '咨询出诊与交通请留言。紧急情况请直接前往就近医疗机构。',
                'stats' => [
                    ['value' => '工作日', 'label' => '常规门诊'],
                    ['value' => '信息透明', 'label' => '内容原则'],
                    ['value' => '无夸大', 'label' => '宣传口径'],
                ],
                'cta_band' => '了解出诊与来访安排，请查看联系页',
                'cta_primary' => '联系门诊',
                'cta_secondary' => '机构简介',
            ],
            'content' => self::clinicContentZh(),
            'locales' => self::clinicLocales(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function law(): array
    {
        return [
            'slug' => 'official-law',
            'kinds' => ['official'],
            'industry' => '专业服务',
            'style' => '律所官网',
            'title' => '律师事务所官网',
            'summary' => '律所介绍、专业资讯、代表业绩与咨询联系，语气正式克制。',
            'tags' => ['官网', '法律', '专业'],
            'layout' => 'official',
            'tone' => 'ink',
            'preview' => [
                'brand' => '衡正律师事务所',
                'visual' => 'formal',
                'nav' => ['本所', '资讯', '业绩', '联系'],
                'kicker' => '律师事务所 · 官方网站',
                'headline' => '公开专业领域与委托方式',
                'lead' => '介绍团队与业务范围，资讯栏发布法规观察，业绩页说明代表事项。咨询先预约，不做结果保证。',
                'section_title' => '专业领域',
                'blocks' => [
                    ['title' => '公司与合规', 'text' => '治理、合同与日常合规辅导。'],
                    ['title' => '争议解决', 'text' => '协商、仲裁与诉讼路径评估。'],
                    ['title' => '劳动人事', 'text' => '制度文本与争议处理支持。'],
                ],
                'about_title' => '本所简介',
                'about_text' => '我们以书面范围开展委托。官网说明专业领域、资讯与联系方式。',
                'news_title' => '专业资讯',
                'news' => [
                    ['title' => '合同审查清单更新', 'text' => '补充数据条款与验收节点。'],
                    ['title' => '劳动制度公开课纪要', 'text' => '整理常见提问与答复边界。'],
                    ['title' => '本所值班安排', 'text' => '节假日咨询请提前留言。'],
                ],
                'cases_title' => '代表业绩',
                'cases' => [
                    ['title' => '制造业并购尽调', 'text' => '梳理股权、合同与劳动风险。'],
                    ['title' => '供应链合同争议', 'text' => '协助固定证据并评估和解方案。'],
                    ['title' => '数据合规整改', 'text' => '按业务场景修订制度与告知文本。'],
                ],
                'contact_title' => '预约咨询',
                'contact_text' => '请简述事项类型。我们会回复是否适合进一步沟通。',
                'stats' => [
                    ['value' => '书面委托', 'label' => '合作前提'],
                    ['value' => '利益冲突', 'label' => '事先核查'],
                    ['value' => '阶段汇报', 'label' => '进度可见'],
                ],
                'cta_band' => '需要初步沟通，请通过联系页预约',
                'cta_primary' => '联系本所',
                'cta_secondary' => '本所简介',
            ],
            'content' => self::lawContentZh(),
            'locales' => self::lawLocales(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function ngo(): array
    {
        return [
            'slug' => 'official-ngo',
            'kinds' => ['official'],
            'industry' => '公益组织',
            'style' => '机构官网',
            'title' => '公益组织官网',
            'summary' => '使命介绍、进展公开、项目案例与参与联系。',
            'tags' => ['官网', '公益', '透明'],
            'layout' => 'official',
            'tone' => 'calm',
            'preview' => [
                'brand' => '同行公益',
                'visual' => 'hope',
                'nav' => ['关于', '进展', '项目', '联系'],
                'kicker' => '公益组织 · 信息公开',
                'headline' => '把在做的事和进展公开写清楚',
                'lead' => '关于页说明使命与治理，进展栏发布阶段报告，项目页介绍在地协作。参与方式见联系页。',
                'section_title' => '公开栏目',
                'blocks' => [
                    ['title' => '使命与治理', 'text' => '说明服务对象、决策方式与合作边界。'],
                    ['title' => '阶段进展', 'text' => '定期公开项目摘要，接受监督。'],
                    ['title' => '参与路径', 'text' => '志愿、捐赠与技能支持分开说明。'],
                ],
                'about_title' => '关于我们',
                'about_text' => '我们与社区长期协作。官网用于信息公开，而不是一次性劝募页。',
                'news_title' => '进展公开',
                'news' => [
                    ['title' => '秋季项目简报', 'text' => '公布服务人次与合作伙伴名单。'],
                    ['title' => '年度报告摘要', 'text' => '财务与项目完成情况可查阅。'],
                    ['title' => '志愿者培训安排', 'text' => '新一期培训时间与报名方式。'],
                ],
                'cases_title' => '在地项目',
                'cases' => [
                    ['title' => '社区阅读角', 'text' => '与街道共建开放书架与值班表。'],
                    ['title' => '老年数字辅导', 'text' => '每周固定时段一对一协助。'],
                    ['title' => '乡村教师支持', 'text' => '提供教具与教研陪伴。'],
                ],
                'contact_title' => '联系与参与',
                'contact_text' => '合作、采访与志愿意向请留言，我们会说明当前可参与的方式。',
                'stats' => [
                    ['value' => '公开报告', 'label' => '年度'],
                    ['value' => '在地协作', 'label' => '工作方式'],
                    ['value' => '可监督', 'label' => '信息原则'],
                ],
                'cta_band' => '想了解项目或参与方式，请通过联系页沟通',
                'cta_primary' => '联系我们',
                'cta_secondary' => '关于我们',
            ],
            'content' => self::ngoContentZh(),
            'locales' => self::ngoLocales(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function brand(): array
    {
        return [
            'slug' => 'official-brand',
            'kinds' => ['official'],
            'industry' => '品牌企业',
            'style' => '品牌官网',
            'title' => '品牌企业官网',
            'summary' => '品牌故事、新闻、系列案例与门店联系，不是单品投放页。',
            'tags' => ['官网', '品牌', '故事'],
            'layout' => 'official',
            'tone' => 'soft',
            'preview' => [
                'brand' => '山野造物',
                'visual' => 'brand',
                'nav' => ['品牌', '新闻', '系列', '联系'],
                'kicker' => '品牌企业 · 官方网站',
                'headline' => '用品牌故事和系列说明我们是谁',
                'lead' => '关于页讲起源与工艺，新闻栏发布季节动态，系列页展示代表产品。购买可外链，官网负责把品牌讲完整。',
                'section_title' => '品牌栏目',
                'blocks' => [
                    ['title' => '品牌故事', 'text' => '起源、材料与制作节奏，避免口号堆砌。'],
                    ['title' => '季节动态', 'text' => '上新、展览与门店活动按时间发布。'],
                    ['title' => '系列说明', 'text' => '每个系列的用途、保养与适合人群。'],
                ],
                'about_title' => '关于山野',
                'about_text' => '我们做日常器物。官网介绍品牌、公开动态，并提供门店与合作联系。',
                'news_title' => '品牌新闻',
                'news' => [
                    ['title' => '春季系列到店', 'text' => '本季织物与木作已在直营店上架。'],
                    ['title' => '工艺开放日', 'text' => '预约参观染色与组装工序。'],
                    ['title' => '包装减塑说明', 'text' => '出货改用可回收纸材。'],
                ],
                'cases_title' => '代表系列',
                'cases' => [
                    ['title' => '日常织物系列', 'text' => '适合居家与通勤的基础款。'],
                    ['title' => '季节限定木作', 'text' => '按批次制作，数量有限。'],
                    ['title' => '礼盒组合', 'text' => '节日场景打包，含保养说明。'],
                ],
                'contact_title' => '门店与合作',
                'contact_text' => '零售、批发与媒体合作请留言，我们会按事项回复。',
                'stats' => [
                    ['value' => '直营店', 'label' => '可到访'],
                    ['value' => '工艺说明', 'label' => '公开'],
                    ['value' => '合作来信', 'label' => '工作日回'],
                ],
                'cta_band' => '了解门店或合作，请通过联系页沟通',
                'cta_primary' => '联系品牌',
                'cta_secondary' => '品牌故事',
            ],
            'content' => self::brandContentZh(),
            'locales' => self::brandLocales(),
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private static function officialContent(
        string $homeTitle,
        string $homeExcerpt,
        string $homeBody,
        string $aboutTitle,
        string $aboutExcerpt,
        string $aboutBody,
        string $servicesTitle,
        string $servicesExcerpt,
        string $servicesBody,
        string $aboutLead,
        string $address,
        string $hours,
        array $channelTitles,
        array $articles,
        array $cases,
    ): array {
        return [
            'profile' => [
                'about_lead' => $aboutLead,
                'address' => $address,
                'hours' => $hours,
            ],
            'channels' => $channelTitles + ['products' => $channelTitles['products'] ?? '产品'],
            'pages' => [
                'home' => [
                    'title' => $homeTitle,
                    'excerpt' => $homeExcerpt,
                    'body' => '<p>'.$homeBody.'</p>',
                    'seo_title' => $homeTitle,
                    'seo_description' => $homeExcerpt,
                ],
                'about' => [
                    'title' => $aboutTitle,
                    'excerpt' => $aboutExcerpt,
                    'body' => '<p>'.$aboutBody.'</p>',
                    'seo_title' => $aboutTitle,
                    'seo_description' => $aboutExcerpt,
                ],
                'services' => [
                    'title' => $servicesTitle,
                    'excerpt' => $servicesExcerpt,
                    'body' => '<p>'.$servicesBody.'</p>',
                    'seo_title' => $servicesTitle,
                    'seo_description' => $servicesExcerpt,
                ],
            ],
            'articles' => $articles,
            'cases' => $cases,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function article(string $title, string $category, string $excerpt): array
    {
        return [
            'title' => $title,
            'category' => $category,
            'excerpt' => $excerpt,
            'body' => '<p>'.$excerpt.'</p>',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function caseItem(string $title, string $client, string $excerpt): array
    {
        return [
            'title' => $title,
            'client' => $client,
            'excerpt' => $excerpt,
            'body' => '<p>'.$excerpt.'</p>',
        ];
    }

    /** @return array<string, mixed> */
    private static function corpContentZh(): array
    {
        $pages = [];
        foreach (OfficialCatalog::pages() as $page) {
            $pages[$page['slug']] = [
                'title' => $page['title'],
                'excerpt' => $page['excerpt'],
                'body' => $page['body'],
                'seo_title' => $page['seo_title'],
                'seo_description' => $page['seo_description'],
            ];
        }

        $articles = [];
        foreach (OfficialCatalog::articles() as $article) {
            $articles[$article['slug']] = self::article($article['title'], $article['category'], $article['excerpt']);
        }

        $channels = [];
        foreach (OfficialCatalog::channels() as $channel) {
            if (! ($channel['is_visible'] ?? true)) {
                continue;
            }
            $channels[$channel['slug']] = $channel['title'];
        }

        return [
            'site' => OfficialCatalog::site(),
            'profile' => OfficialCatalog::profile(),
            'channels' => $channels,
            'pages' => $pages,
            'articles' => $articles,
            'cases' => [
                'cafe-brand' => self::caseItem('食品添加剂客户验厂接待', '食品客户', '按约定路线参观公开区域，并核对规格资料。'),
                'studio-folio' => self::caseItem('饲料原料供货说明', '饲料客户', '把包装、批次与索样流程写成可更新的说明。'),
                'edu-site' => self::caseItem('医药中间体资料对接', '医药客户', '按用途提供目录与沟通窗口，不做夸大承诺。'),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function techContentZh(): array
    {
        return self::officialContent(
            '用官网说明我们做什么、服务谁',
            '介绍产品线、公开技术动态，并用案例说明交付结果。',
            '澄观科技官网面向客户、合作方与求职者。商务沟通走联系栏目，后台可继续改稿。',
            '关于澄观科技',
            '为实体企业提供可运营的业务系统与实施服务。',
            '平台、实施与支持分开签约。官网负责讲清公司与合作边界。',
            '实施与支持',
            '调研、配置、培训与上线陪跑的服务说明。',
            '范围、里程碑与验收写进合同。版本说明与值班窗口对外公开。',
            '我们用官网说明产品线、交付案例与商务联系，而不是投放试用。',
            '上海市徐汇区示例路 88 号',
            '周一至周五 9:00–18:00',
            ['home' => '首页', 'about' => '公司', 'products' => '产品', 'news' => '新闻', 'cases' => '案例', 'contact' => '联系'],
            [
                'open-day' => self::article('发布年度产品路线', '产品', '公开下一年将交付的模块与兼容说明。'),
                'channels-live' => self::article('设立华东实施中心', '公司动态', '本地团队负责调研与上线支持。'),
                'cases-open' => self::article('安全白皮书更新', '安全', '补充权限、审计与备份实践。'),
            ],
            [
                'cafe-brand' => self::caseItem('区域流通企业上线', '通达商贸', '订单、库存与对账收到同一套后台。'),
                'studio-folio' => self::caseItem('工厂质检流程数字化', '衡川实业', '检验记录可检索，异常单可追踪。'),
                'edu-site' => self::caseItem('集团多组织权限梳理', '远航集团', '按公司与角色拆分可见范围。'),
            ],
        );
    }

    /** @return array<string, mixed> */
    private static function studioContentZh(): array
    {
        return self::officialContent(
            '用作品和文章说明我们如何工作',
            '工作室介绍、观点文章与项目案例，合作从联系页开始。',
            '南枝工作室官网展示方法、近况与已完成项目。后台可继续更新案例与文章。',
            '关于南枝工作室',
            '小型设计咨询团队，项目制合作。',
            '我们把业务讲成访客能读懂的栏目。启动前书面确认范围。',
            '服务说明',
            '品牌识别、空间展览与内容策略。',
            '每个项目先对齐目标与交付清单，再进入设计与校对。',
            '工作室官网用来展示方法、近况与项目，而不是活动报名页。',
            '杭州市西湖区示例巷 6 号',
            '周二至周六 10:00–18:00',
            ['home' => '首页', 'about' => '关于', 'products' => '服务', 'news' => '文章', 'cases' => '案例', 'contact' => '联系'],
            [
                'open-day' => self::article('年度项目手记出版', '手记', '整理六个项目的取舍与复盘。'),
                'channels-live' => self::article('开放工作室日', '活动', '接待预约来访，介绍工作方法。'),
                'cases-open' => self::article('新同事加入内容组', '团队', '加强访谈与案例写作。'),
            ],
            [
                'cafe-brand' => self::caseItem('社区书店识别系统', '邻里书店', '从招牌到购物袋的完整应用。'),
                'studio-folio' => self::caseItem('城市展览主视觉', '城市文化节', '统一导视、画册与现场物料。'),
                'edu-site' => self::caseItem('制造企业官网改版', '衡川实业', '重排栏目，让采购能找到能力说明。'),
            ],
        );
    }

    /** @return array<string, mixed> */
    private static function eduContentZh(): array
    {
        return self::officialContent(
            '公开办学信息，方便学生与家长查阅',
            '介绍院系与师资，公告栏发布通知，成果页展示教学项目。',
            '明川学院官网服务在读学生、家长与合作单位。通知与成果可在后台维护。',
            '学院概况',
            '公开章程、院系方向与学习年限。',
            '办学信息可核验。咨询与来访请走联系栏目，不在首页做投放报名。',
            '教学安排',
            '学期节奏、选课与实践教学说明。',
            '开学、考试与活动安排以公告栏为准。来访请提前预约。',
            '我们把办学信息、通知和教学成果放进可维护的学院官网。',
            '南京市鼓楼区示例大道 21 号',
            '周一至周五 8:00–17:00',
            ['home' => '首页', 'about' => '学院', 'products' => '专业', 'news' => '公告', 'cases' => '成果', 'contact' => '联系'],
            [
                'open-day' => self::article('春季学期注册安排', '教务', '请按院系通知完成注册与选课。'),
                'channels-live' => self::article('图书馆开放时间调整', '校园', '考试周延长晚间开放。'),
                'cases-open' => self::article('校企合作说明会', '合作', '面向合作单位介绍实习安排。'),
            ],
            [
                'cafe-brand' => self::caseItem('社区调研课程', '社会实践', '学生完成访谈并提交公开摘要。'),
                'studio-folio' => self::caseItem('实验室开放项目', '科学教育', '面向中学师生的科学体验日。'),
                'edu-site' => self::caseItem('毕业设计展', '教学成果', '展出作品与指导教师评语。'),
            ],
        );
    }

    /** @return array<string, mixed> */
    private static function clinicContentZh(): array
    {
        return self::officialContent(
            '公开机构信息，方便就诊前了解',
            '介绍科室与出诊安排，资讯栏发布须知，不做疗效承诺。',
            '安和门诊部官网提供公开、克制的机构信息。出诊与须知可在后台更新。',
            '机构简介',
            '科室、出诊与交通信息保持可查。',
            '官网不替代诊疗。紧急情况请前往就近医疗机构。',
            '就诊指引',
            '携带材料、时段建议与报告领取说明。',
            '请先阅读须知，再通过联系页咨询出诊安排。',
            '我们用官网公开机构信息与就诊须知，方便来访前查阅。',
            '成都市武侯区示例街 9 号',
            '周一至周六 8:00–17:30',
            ['home' => '首页', 'about' => '机构', 'products' => '服务', 'news' => '资讯', 'cases' => '服务项目', 'contact' => '联系'],
            [
                'open-day' => self::article('季节门诊安排', '出诊', '高峰时段建议提前了解出诊表。'),
                'channels-live' => self::article('检验报告领取说明', '须知', '工作日窗口与线上查询方式。'),
                'cases-open' => self::article('无障碍通道维护完成', '院务', '东门坡道已恢复使用。'),
            ],
            [
                'cafe-brand' => self::caseItem('全科门诊', '门诊服务', '常见病咨询与转诊建议。'),
                'studio-folio' => self::caseItem('慢病随访', '随访服务', '按医嘱安排复诊提醒。'),
                'edu-site' => self::caseItem('健康宣教', '公共教育', '公开讲座与资料下载说明。'),
            ],
        );
    }

    /** @return array<string, mixed> */
    private static function lawContentZh(): array
    {
        return self::officialContent(
            '公开专业领域与委托方式',
            '介绍团队与业务范围，资讯栏发布观察，咨询先预约。',
            '衡正律师事务所官网说明专业领域、资讯与联系方式。内容可在后台维护。',
            '本所简介',
            '以书面范围开展委托，事先核查利益冲突。',
            '官网不做结果保证。初步沟通请通过联系页预约。',
            '委托须知',
            '初咨、利益冲突核查与书面委托的流程。',
            '请简述事项类型。我们会回复是否适合进一步沟通。',
            '律所官网用于公开专业领域、资讯与委托方式。',
            '北京市朝阳区示例路 3 号',
            '周一至周五 9:00–18:00',
            ['home' => '首页', 'about' => '本所', 'products' => '领域', 'news' => '资讯', 'cases' => '业绩', 'contact' => '联系'],
            [
                'open-day' => self::article('合同审查清单更新', '专业观察', '补充数据条款与验收节点。'),
                'channels-live' => self::article('劳动制度公开课纪要', '公开课', '整理常见提问与答复边界。'),
                'cases-open' => self::article('本所值班安排', '所务', '节假日咨询请提前留言。'),
            ],
            [
                'cafe-brand' => self::caseItem('制造业并购尽调', '实业客户', '梳理股权、合同与劳动风险。'),
                'studio-folio' => self::caseItem('供应链合同争议', '贸易客户', '协助固定证据并评估和解方案。'),
                'edu-site' => self::caseItem('数据合规整改', '科技客户', '按业务场景修订制度与告知文本。'),
            ],
        );
    }

    /** @return array<string, mixed> */
    private static function ngoContentZh(): array
    {
        return self::officialContent(
            '把在做的事和进展公开写清楚',
            '使命、阶段报告与在地项目可公开查阅。',
            '同行公益官网用于信息公开。项目进展与参与方式可在后台更新。',
            '关于我们',
            '与社区长期协作，定期公开阶段报告。',
            '官网说明服务对象、治理方式与参与路径，而不是一次性劝募页。',
            '如何参与',
            '志愿、捐赠与技能支持的说明。',
            '请通过联系页留下意向，我们会说明当前可参与的方式。',
            '我们把使命、进展和项目收进可维护的公益官网。',
            '广州市越秀区示例里 12 号',
            '周一至周五 9:30–17:30',
            ['home' => '首页', 'about' => '关于', 'products' => '项目', 'news' => '进展', 'cases' => '项目', 'contact' => '联系'],
            [
                'open-day' => self::article('秋季项目简报', '进展', '公布服务人次与合作伙伴名单。'),
                'channels-live' => self::article('年度报告摘要', '透明', '财务与项目完成情况可查阅。'),
                'cases-open' => self::article('志愿者培训安排', '志愿', '新一期培训时间与报名方式。'),
            ],
            [
                'cafe-brand' => self::caseItem('社区阅读角', '越秀街道', '与街道共建开放书架与值班表。'),
                'studio-folio' => self::caseItem('老年数字辅导', '社区伙伴', '每周固定时段一对一协助。'),
                'edu-site' => self::caseItem('乡村教师支持', '县域学校', '提供教具与教研陪伴。'),
            ],
        );
    }

    /** @return array<string, mixed> */
    private static function brandContentZh(): array
    {
        return self::officialContent(
            '用品牌故事和系列说明我们是谁',
            '介绍起源与工艺，新闻栏发布季节动态，系列页展示代表产品。',
            '山野造物官网负责把品牌讲完整。门店与合作联系可在后台维护。',
            '关于山野造物',
            '日常器物品牌，公开工艺与系列说明。',
            '购买可外链到店铺。官网介绍品牌、动态与联系方式。',
            '系列与保养',
            '各系列用途、保养与适合场景。',
            '季节上新以新闻栏为准。批发与媒体合作请走联系页。',
            '品牌官网用来讲故事、发动态并接待合作，而不是单品投放页。',
            '杭州市余杭区示例路 27 号',
            '周二至周日 10:00–19:00',
            ['home' => '首页', 'about' => '品牌', 'products' => '产品', 'news' => '新闻', 'cases' => '系列', 'contact' => '联系'],
            [
                'open-day' => self::article('春季系列到店', '上新', '本季织物与木作已在直营店上架。'),
                'channels-live' => self::article('工艺开放日', '活动', '预约参观染色与组装工序。'),
                'cases-open' => self::article('包装减塑说明', '品牌', '出货改用可回收纸材。'),
            ],
            [
                'cafe-brand' => self::caseItem('日常织物系列', '山野造物', '适合居家与通勤的基础款。'),
                'studio-folio' => self::caseItem('季节限定木作', '山野造物', '按批次制作，数量有限。'),
                'edu-site' => self::caseItem('礼盒组合', '山野造物', '节日场景打包，含保养说明。'),
            ],
        );
    }

    // locales continue in same class via includes below
    /** @return array<string, array<string, mixed>> */
    private static function corpLocales(): array
    {
        return OfficialTemplateCorpLocales::all();
    }

    /** @return array<string, array<string, mixed>> */
    private static function techLocales(): array
    {
        return OfficialTemplateLocales::tech();
    }

    /** @return array<string, array<string, mixed>> */
    private static function studioLocales(): array
    {
        return OfficialTemplateLocales::studio();
    }

    /** @return array<string, array<string, mixed>> */
    private static function eduLocales(): array
    {
        return OfficialTemplateLocales::edu();
    }

    /** @return array<string, array<string, mixed>> */
    private static function clinicLocales(): array
    {
        return OfficialTemplateLocales::clinic();
    }

    /** @return array<string, array<string, mixed>> */
    private static function lawLocales(): array
    {
        return OfficialTemplateLocales::law();
    }

    /** @return array<string, array<string, mixed>> */
    private static function ngoLocales(): array
    {
        return OfficialTemplateLocales::ngo();
    }

    /** @return array<string, array<string, mixed>> */
    private static function brandLocales(): array
    {
        return OfficialTemplateLocales::brand();
    }
}
