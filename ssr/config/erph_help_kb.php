<?php

return [
    'rph' => [
        'title' => 'Weekly RPH Writing Copilot',
        'items' => [
            [
                'module' => 'RPH Studio',
                'q' => '如何一键将同一科目的教案复制到平行班（如 5A → 5B）？',
                'a' => '展开当前教案卡片，点击右下角「⧉ Copy Class」输入目标班级即可。系统会自动继承内容标准（SK）、学习标准（SP）、目标与活动，并自动清空教学反思（Refleksi）以防穿帮。',
            ],
            [
                'module' => 'RPH Studio',
                'q' => '为什么这节课自动显示英文/中文/马来文？如何手动切换四语？',
                'a' => '系统会根据学校源流（SJKC/SJKT/SK）与科目名称自动切换四语标签（BM / EN / 中文 / தமிழ்）。如需临时切换（例如 DLP 英文教数理），点击每节卡片右上角的语言下拉胶囊即可。',
            ],
            [
                'module' => 'RPH Studio',
                'q' => '如何自动选 DSKP（主题 → SK → SP）并打开电子课本？',
                'a' => '展开教案卡片后，顶部的 DSKP / KP2027 Adaptive Picker 会按科目与年级自动拉取课程标准；依次选择主题、SK、SP 即可自动填入，右上角可直接点开 DELIMa 官方电子课本。',
            ],
            [
                'module' => 'RPH Studio',
                'q' => '没写完的草稿会自动保存吗？什么时候点 Batch Submit？',
                'a' => '输入停顿 2 秒会自动保存草稿到本地缓存，断网也不丢。写完本周所有教案后，点击右上角「Batch Submit Week」即可一键批量提交审核。',
            ],
        ],
    ],
    'weekly' => [
        'title' => 'Weekly Overview & PDF Export',
        'items' => [
            [
                'module' => 'Weekly RPH',
                'q' => '导出的 PDF 是否包含学校正式抬头与校长签名栏？',
                'a' => '是的！点击「Print Weekly Packet」会自动按周一至周五拼接教案，首页自带学校名称、教师信息汇总表与「Disediakan oleh / Disemak oleh Guru Besar」签核栏。',
            ],
            [
                'module' => 'Weekly RPH',
                'q' => '如何复用上周的课表结构或教案框架？',
                'a' => '点击「Clone Previous Week」会自动复制上周所有教案并顺延 7 天，同时清空反思与出勤人数；或点击「Generate from Timetable」按固定课表一键生成。',
            ],
        ],
    ],
    'timetable' => [
        'title' => 'Timetable OCR & Schedule',
        'items' => [
            [
                'module' => 'Timetable OCR',
                'q' => '不用 AI 也能自动识别和导入课表吗？',
                'a' => '可以！支持手机拍照上传（离线 Tesseract OCR）或直接上传零 AI 的 CSV / TXT 课表文件。原图会自动私有归档（SHA-256），确认应用后立即同步到整周 RPH。',
            ],
            [
                'module' => 'Timetable OCR',
                'q' => '学期中途换课表，会影响已经提交的历史 RPH 吗？',
                'a' => '不会。更新并应用新课表只会影响未来新生成的 RPH 草稿，所有已提交或已批准的历史 RPH 都会完整保留。',
            ],
        ],
    ],
    'rpt' => [
        'title' => '2027 Annual Plan (RPT)',
        'items' => [
            [
                'module' => 'RPT 2027',
                'q' => '年度教学计划（RPT 2027）会自动避开学校假期吗？',
                'a' => '会！系统内置 2027 KPM 学年假期表（支持 Kumpulan A 与 Kumpulan B），自动高亮插入农历新年、Cuti Penggal 与年中假期，并自动套用本校校徽、校名与校长签核栏。',
            ],
        ],
    ],
    'management' => [
        'title' => 'School Management & Review',
        'items' => [
            [
                'module' => 'Management',
                'q' => '校长或副校长自己也教课，如何同时写教案和审全校 RPH？',
                'a' => '左侧栏已自动分为「我的教学」和「校务管理」双区块，无需退出或切换账号即可一键直达。',
            ],
            [
                'module' => 'Management',
                'q' => '如何批量导入 DELIMa（@moe-dl.edu.my）教师电邮？',
                'a' => '在首次配置向导或管理后台直接粘贴全校名单（支持带姓名与中文逗号），系统会自动正则提取并去重所有合法电邮。',
            ],
        ],
    ],
    'demo' => [
        'title' => 'eRPH Pro Guided Tour & Demo',
        'items' => [
            [
                'module' => 'Demo Sandbox',
                'q' => 'Demo 模式下写教案或改课表，别人看得到吗？',
                'a' => '看不到！Ghost Demo 沙盒会把你的所有修改仅保存在当前浏览器的本地缓存（localStorage）中，绝不影响服务器数据，随时可点顶部「Reset Demo」还原。',
            ],
            [
                'module' => 'Demo Sandbox',
                'q' => '如何在 Demo 里体验切换「教师 / 校长 / 管理员」视角？',
                'a' => '直接点击页面最顶部深色沙盒条右侧的 Teacher / Principal / School Admin 按钮，即可零门槛切换角色视角。',
            ],
            [
                'module' => 'Data Ownership',
                'q' => '老师调校或离职后，自己写的教案能带走吗？',
                'a' => '可以。eRPH Pro 严格区分个人资产与学校档案：教师保留个人账号与可导出教案模板，学校则永久保留任职期间的官方审核归档。',
            ],
        ],
    ],
];
