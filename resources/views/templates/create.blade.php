<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>スケジュールテンプレート作成 - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50">
    <div class="min-h-screen">
        <!-- Header -->
        <header class="bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 shadow-lg">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-3xl font-bold text-white">📅 繰り返しスケジュール作成</h1>
                        <p class="mt-1 text-sm text-white">定期的なスケジュールを設定します</p>
                    </div>
                    <div>
                        <a href="{{ route('schedules.calendar') }}" class="text-sm bg-white text-blue-700 hover:bg-blue-50 px-4 py-2 rounded-lg font-bold transition-all duration-200 shadow-md hover:shadow-lg">
                            ← カレンダーに戻る
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <main>
            <div class="max-w-4xl mx-auto py-6 sm:px-6 lg:px-8">
                <!-- Info Card -->
                <div class="bg-blue-50 border-l-4 border-blue-600 p-6 mb-6 rounded-lg">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-bold text-blue-800">繰り返しスケジュールについて</h3>
                            <div class="mt-2 text-sm text-blue-700">
                                <p>「毎週木曜日16:00」のように定期的に繰り返すスケジュールを作成できます。</p>
                                <p class="mt-1">作成後、自動的にカレンダーにスケジュールが生成されます。</p>
                            </div>
                        </div>
                    </div>
                </div>

                @if($errors->any())
                    <div class="mb-6 rounded-md bg-red-50 p-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-red-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <ul class="list-disc list-inside text-sm text-red-800">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endif

                <form action="{{ route('schedules.templates.store.web') }}" method="POST">
                    @csrf

                    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4">
                            <h2 class="text-xl font-bold text-white">基本情報</h2>
                        </div>

                        <div class="p-6 space-y-6">
                            <!-- Name -->
                            <div>
                                <label for="name" class="block text-sm font-bold text-gray-700 mb-2">
                                    スケジュール名 <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="name" id="name" value="{{ old('name') }}" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                    placeholder="例: サッカー U-12 レッスン">
                                @error('name')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Description -->
                            <div>
                                <label for="description" class="block text-sm font-bold text-gray-700 mb-2">
                                    説明
                                </label>
                                <textarea name="description" id="description" rows="3"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                    placeholder="スケジュールの詳細説明">{{ old('description') }}</textarea>
                            </div>

                            <!-- Recurrence Pattern -->
                            <div>
                                <label for="recurrence_pattern" class="block text-sm font-bold text-gray-700 mb-2">
                                    繰り返しパターン <span class="text-red-500">*</span>
                                </label>
                                <select name="recurrence_pattern" id="recurrence_pattern" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="weekly" {{ old('recurrence_pattern') === 'weekly' ? 'selected' : '' }}>毎週</option>
                                    <option value="biweekly" {{ old('recurrence_pattern') === 'biweekly' ? 'selected' : '' }}>隔週</option>
                                    <option value="monthly" {{ old('recurrence_pattern') === 'monthly' ? 'selected' : '' }}>毎月</option>
                                    <option value="daily" {{ old('recurrence_pattern') === 'daily' ? 'selected' : '' }}>毎日</option>
                                </select>
                            </div>

                            <!-- Day of Week (for weekly/biweekly) -->
                            <div id="dayOfWeekField">
                                <label for="day_of_week" class="block text-sm font-bold text-gray-700 mb-2">
                                    曜日 <span class="text-red-500">*</span>
                                </label>
                                <select name="day_of_week" id="day_of_week"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="0" {{ old('day_of_week') == '0' ? 'selected' : '' }}>日曜日</option>
                                    <option value="1" {{ old('day_of_week') == '1' ? 'selected' : '' }}>月曜日</option>
                                    <option value="2" {{ old('day_of_week') == '2' ? 'selected' : '' }}>火曜日</option>
                                    <option value="3" {{ old('day_of_week') == '3' ? 'selected' : '' }}>水曜日</option>
                                    <option value="4" {{ old('day_of_week') == '4' ? 'selected' : '' }}>木曜日</option>
                                    <option value="5" {{ old('day_of_week') == '5' ? 'selected' : '' }}>金曜日</option>
                                    <option value="6" {{ old('day_of_week') == '6' ? 'selected' : '' }}>土曜日</option>
                                </select>
                            </div>

                            <!-- Time -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="time" class="block text-sm font-bold text-gray-700 mb-2">
                                        開始時刻 <span class="text-red-500">*</span>
                                    </label>
                                    <input type="time" name="time" id="time" value="{{ old('time', '09:00') }}" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>

                                <div>
                                    <label for="duration_minutes" class="block text-sm font-bold text-gray-700 mb-2">
                                        時間（分） <span class="text-red-500">*</span>
                                    </label>
                                    <input type="number" name="duration_minutes" id="duration_minutes" value="{{ old('duration_minutes', 60) }}" required min="1"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                            </div>

                            <!-- Date Range -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="start_date" class="block text-sm font-bold text-gray-700 mb-2">
                                        開始日 <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date" name="start_date" id="start_date" value="{{ old('start_date', date('Y-m-d')) }}" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>

                                <div>
                                    <label for="end_date" class="block text-sm font-bold text-gray-700 mb-2">
                                        終了日
                                    </label>
                                    <input type="date" name="end_date" id="end_date" value="{{ old('end_date') }}"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <p class="text-xs text-gray-500 mt-1">空欄の場合は無期限</p>
                                </div>
                            </div>

                            <!-- Location -->
                            <div>
                                <label for="location" class="block text-sm font-bold text-gray-700 mb-2">
                                    場所
                                </label>
                                <input type="text" name="location" id="location" value="{{ old('location') }}"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                    placeholder="例: グラウンドA、教室101">
                            </div>

                            <!-- Max Participants -->
                            <div>
                                <label for="max_participants" class="block text-sm font-bold text-gray-700 mb-2">
                                    定員
                                </label>
                                <input type="number" name="max_participants" id="max_participants" value="{{ old('max_participants') }}" min="1"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                    placeholder="空欄の場合は無制限">
                            </div>

                            <!-- Hidden fields for schedulable (generic schedule) -->
                            <input type="hidden" name="schedulable_type" value="schedule">
                            <input type="hidden" name="schedulable_id" value="0">

                            <!-- Auto Generate -->
                            <div class="border-t border-gray-200 pt-6">
                                <div class="flex items-center">
                                    <input id="auto_generate" name="auto_generate" type="checkbox" value="1" checked
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                    <label for="auto_generate" class="ml-2 text-sm text-gray-700">
                                        作成後、すぐにスケジュールを生成する（次の3ヶ月分）
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="mt-6 flex justify-end space-x-4">
                        <a href="{{ route('schedules.calendar') }}"
                            class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg font-bold hover:bg-gray-300 transition-all">
                            キャンセル
                        </a>
                        <button type="submit"
                            class="px-6 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-lg font-bold hover:shadow-lg transition-all">
                            💾 作成
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        // Show/hide day of week field based on pattern
        document.getElementById('recurrence_pattern').addEventListener('change', function() {
            const dayOfWeekField = document.getElementById('dayOfWeekField');
            const pattern = this.value;

            if (pattern === 'weekly' || pattern === 'biweekly') {
                dayOfWeekField.style.display = 'block';
                document.getElementById('day_of_week').required = true;
            } else {
                dayOfWeekField.style.display = 'none';
                document.getElementById('day_of_week').required = false;
            }
        });

        // Trigger on page load
        document.getElementById('recurrence_pattern').dispatchEvent(new Event('change'));
    </script>
</body>
</html>
