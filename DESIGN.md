# Schedule Engine Module - Design Document

## 概要

スケジュール管理モジュール。定期的なスケジュール（繰り返しパターン）の管理とAPI連携に対応。

## 主要機能

### 1. スケジュールテンプレート
- クラスや予約の繰り返しパターンを定義
- 例: 「毎週木曜日 16:00-17:00」「隔週土曜日 10:00-12:00」

### 2. スケジュールインスタンス
- テンプレートから生成された実際のスケジュール
- カレンダー上に表示される個別のエントリ
- 個別に編集・キャンセル可能

### 3. 繰り返しルール
- 繰り返しのパターン定義
- 曜日、時間、期間、頻度
- 例外日の設定（祝日、休校日など）

### 4. API連携
- 他モジュール（class-management等）からRESTful API経由で操作
- 認証・認可対応
- バルク操作のサポート

## データベース設計

### schedule_templates テーブル
```
- id
- tenant_id
- schedulable_type (class, event, reservation等)
- schedulable_id
- name
- description
- recurrence_pattern (weekly, biweekly, monthly, custom)
- recurrence_data (JSON: 曜日、時間等)
- start_date
- end_date
- duration_minutes
- location
- instructor_id (nullable)
- max_participants (nullable)
- is_active
- metadata (JSON)
- created_at
- updated_at
```

### schedule_instances テーブル
```
- id
- template_id (nullable)
- tenant_id
- schedulable_type
- schedulable_id
- scheduled_at (datetime)
- duration_minutes
- location
- instructor_id (nullable)
- max_participants (nullable)
- current_participants (default: 0)
- status (scheduled, cancelled, completed, in_progress)
- is_exception (boolean) - テンプレートから変更された場合
- cancellation_reason (nullable)
- metadata (JSON)
- created_at
- updated_at
- deleted_at
```

### recurrence_rules テーブル
```
- id
- template_id
- frequency (daily, weekly, monthly)
- interval (1=毎週, 2=隔週)
- by_day (JSON: [1,4] = 月曜・木曜)
- by_month_day (JSON: [1,15] = 1日・15日)
- exceptions (JSON: 例外日のリスト)
- created_at
- updated_at
```

## API エンドポイント

### スケジュールテンプレート
```
POST   /api/schedules/templates           - テンプレート作成
GET    /api/schedules/templates           - テンプレート一覧
GET    /api/schedules/templates/{id}      - テンプレート詳細
PUT    /api/schedules/templates/{id}      - テンプレート更新
DELETE /api/schedules/templates/{id}      - テンプレート削除
POST   /api/schedules/templates/{id}/generate - インスタンス生成
```

### スケジュールインスタンス
```
POST   /api/schedules/instances           - インスタンス作成
GET    /api/schedules/instances           - インスタンス一覧
GET    /api/schedules/instances/{id}      - インスタンス詳細
PUT    /api/schedules/instances/{id}      - インスタンス更新
DELETE /api/schedules/instances/{id}      - インスタンスキャンセル
GET    /api/schedules/calendar            - カレンダービュー
```

### パラメータ例

#### テンプレート作成
```json
{
  "schedulable_type": "class",
  "schedulable_id": 1,
  "name": "サッカー U-12",
  "recurrence_pattern": "weekly",
  "recurrence_data": {
    "day_of_week": 4,
    "time": "16:00",
    "duration_minutes": 60
  },
  "start_date": "2025-02-01",
  "end_date": "2025-12-31",
  "location": "グラウンドA",
  "max_participants": 20
}
```

#### カレンダー取得
```
GET /api/schedules/calendar?start=2025-02-01&end=2025-02-28&type=class
```

## モジュール構造

```
schedule-engine/
├── composer.json
├── module.yaml
├── DESIGN.md
├── src/
│   ├── ScheduleEngineServiceProvider.php
│   ├── Models/
│   │   ├── ScheduleTemplate.php
│   │   ├── ScheduleInstance.php
│   │   └── RecurrenceRule.php
│   ├── Services/
│   │   ├── ScheduleService.php
│   │   └── RecurrenceService.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── ScheduleTemplateController.php
│   │   │   ├── ScheduleInstanceController.php
│   │   │   └── CalendarController.php
│   │   └── Requests/
│   │       ├── CreateTemplateRequest.php
│   │       └── CreateInstanceRequest.php
│   └── Database/
│       └── Migrations/
│           ├── 2025_01_22_000020_create_schedule_templates_table.php
│           ├── 2025_01_22_000021_create_schedule_instances_table.php
│           └── 2025_01_22_000022_create_recurrence_rules_table.php
├── routes/
│   ├── api.php
│   └── web.php
├── resources/
│   └── views/
│       ├── calendar/
│       │   └── index.blade.php
│       └── schedules/
│           └── index.blade.php
└── config/
    └── schedule-engine.php
```

## 使用例

### Class Managementからの連携

```php
// クラス作成時に毎週のスケジュールを自動生成
$response = Http::post('/api/schedules/templates', [
    'schedulable_type' => 'class',
    'schedulable_id' => $class->id,
    'recurrence_pattern' => 'weekly',
    'recurrence_data' => [
        'day_of_week' => 4, // 木曜日
        'time' => '16:00',
        'duration_minutes' => 60
    ],
    'start_date' => '2025-02-01',
    'end_date' => '2025-12-31',
]);

// 特定の週だけキャンセル
$response = Http::delete('/api/schedules/instances/123', [
    'reason' => '講師都合により休講'
]);
```

## 依存関係

- multi-tenancy: テナント分離
- calema-design-system: UI コンポーネント
- class-management: クラススケジュール連携（オプション）

## Phase 1 実装範囲

1. ✅ データベース設計とマイグレーション
2. ✅ モデル実装
3. ✅ スケジュールサービス（繰り返しロジック）
4. ✅ API コントローラー
5. ✅ 基本的なカレンダービュー
6. ✅ MCP登録

## Phase 2 拡張機能（将来）

- [ ] iCalendar形式でのエクスポート
- [ ] Google Calendar連携
- [ ] リマインダー通知
- [ ] 参加者管理（予約システムとの統合）
- [ ] リソース管理（部屋、設備の予約）
