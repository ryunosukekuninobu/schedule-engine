<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>スケジュール作成 - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50">
    <div class="min-h-screen">
        <!-- Header -->
        <header class="bg-gradient-to-r from-green-600 via-emerald-600 to-teal-600 shadow-lg">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-3xl font-bold text-white">📌 単発スケジュール作成</h1>
                        <p class="mt-1 text-sm text-white">1回限りのスケジュールを作成します</p>
                    </div>
                    <div>
                        <a href="{{ route('schedules.calendar') }}" class="text-sm bg-white text-green-700 hover:bg-green-50 px-4 py-2 rounded-lg font-bold transition-all duration-200 shadow-md hover:shadow-lg">
                            ← カレンダーに戻る
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <main>
            <div class="max-w-4xl mx-auto py-6 sm:px-6 lg:px-8">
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

                <form action="{{ route('schedules.instances.store.web') }}" method="POST">
                    @csrf

                    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                        <div class="bg-gradient-to-r from-green-600 to-emerald-600 px-6 py-4">
                            <h2 class="text-xl font-bold text-white">スケジュール情報</h2>
                        </div>

                        <div class="p-6 space-y-6">
                            <!-- Date and Time -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="scheduled_date" class="block text-sm font-bold text-gray-700 mb-2">
                                        日付 <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date" name="scheduled_date" id="scheduled_date" value="{{ old('scheduled_date', request('date', date('Y-m-d'))) }}" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                </div>

                                <div>
                                    <label for="scheduled_time" class="block text-sm font-bold text-gray-700 mb-2">
                                        開始時刻 <span class="text-red-500">*</span>
                                    </label>
                                    <input type="time" name="scheduled_time" id="scheduled_time" value="{{ old('scheduled_time', '09:00') }}" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                </div>
                            </div>

                            <!-- Duration -->
                            <div>
                                <label for="duration_minutes" class="block text-sm font-bold text-gray-700 mb-2">
                                    時間（分） <span class="text-red-500">*</span>
                                </label>
                                <input type="number" name="duration_minutes" id="duration_minutes" value="{{ old('duration_minutes', 60) }}" required min="1"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                            </div>

                            <!-- Location -->
                            <div>
                                <label for="location" class="block text-sm font-bold text-gray-700 mb-2">
                                    場所
                                </label>
                                <input type="text" name="location" id="location" value="{{ old('location') }}"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                    placeholder="例: グラウンドA、教室101">
                            </div>

                            <!-- Max Participants -->
                            <div>
                                <label for="max_participants" class="block text-sm font-bold text-gray-700 mb-2">
                                    定員
                                </label>
                                <input type="number" name="max_participants" id="max_participants" value="{{ old('max_participants') }}" min="1"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                    placeholder="空欄の場合は無制限">
                            </div>

                            <!-- Hidden fields for schedulable (generic schedule) -->
                            <!-- Single schedules don't need schedulable relationship -->
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="mt-6 flex justify-end space-x-4">
                        <a href="{{ route('schedules.calendar') }}"
                            class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg font-bold hover:bg-gray-300 transition-all">
                            キャンセル
                        </a>
                        <button type="submit"
                            class="px-6 py-3 bg-gradient-to-r from-green-600 to-emerald-600 text-white rounded-lg font-bold hover:shadow-lg transition-all">
                            💾 作成
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
